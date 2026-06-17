<?php
use App\Database;
use App\Auth;

require_once __DIR__ . '/../src/Helpers.php'; 

Auth::init();

if (!Auth::check()) {
    header("Location: index.php?page=login");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $noms_demandeur = trim($_POST['noms_demandeur'] ?? '');
    $contact        = trim($_POST['contact'] ?? '');
    $address        = trim($_POST['address'] ?? '');
    $agent_id       = $_SESSION['user_id']; 

    try {
        $db = Database::getConnection();
        $db->beginTransaction();

        // Generate ID using the same logic as do_login.php
        $dossier_id = generate_unique_id();

        // Create the Dossier
        $stmtDossier = $db->prepare('
            INSERT INTO dossier (id, agent_id, noms_demandeur, contact, address, etat_traitement) 
            VALUES (:id, :agent_id, :noms, :contact, :addr, :etat)
        ');
        
        $stmtDossier->execute([
            'id'       => $dossier_id,
            'agent_id' => $agent_id,
            'noms'     => $noms_demandeur,
            'contact'  => $contact,
            'addr'     => $address,
            'etat'     => 'Ouvert'
        ]);

        // Log action as 'enregistrer'
        log_actions(
            $db, 
            'dossier',      // The table name
            $agent_id,      // The agent who created it
            'enregistrement_dossier',    // Action type (e.g., 'ouverture' or 'creation')
            $dossier_id     // The unique ID of the dossier
        );

        $db->commit();

        // Redirect to list_demand for this specific dossier
        header("Location: index.php?page=1_g_list_demand&dossier_id=" . $dossier_id);
        exit;

    } catch (\Exception $e) {
        if ($db->inTransaction()) $db->rollBack();
        error_log($e->getMessage());
        header("Location: index.php?page=enregistrer_dossier&error=db_error");
        exit;
    }
}