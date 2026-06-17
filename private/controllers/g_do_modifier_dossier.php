<?php
use App\Database;
use App\Auth;

// Import du helper pour generate_unique_id()
require_once __DIR__ . '/../src/Helpers.php'; 

Auth::init();

// 1. Sécurité : Vérifier l'accès
if (!Auth::check()) {
    header("Location: index.php?page=login");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 2. Récupération des données du formulaire
    $dossier_id     = $_POST['id'] ?? null; // Récupéré de l'input hidden
    $noms_demandeur = trim($_POST['noms_demandeur'] ?? '');
    $contact        = trim($_POST['contact'] ?? '');
    $address        = trim($_POST['address'] ?? '');
    $agent_id       = $_SESSION['user_id']; 

    // Validation
    if (!$dossier_id || empty($noms_demandeur)) {
        header("Location: index.php?page=modifier_dossier&id=$dossier_id&error=missing_data");
        exit;
    }

    try {
        $db = Database::getConnection();
        $db->beginTransaction();

        // 3. Mise à jour de la table 'dossier'
        $stmtUpdate = $db->prepare('
            UPDATE dossier 
            SET noms_demandeur = :noms, 
                contact = :contact, 
                address = :address 
            WHERE id = :id
        ');
        
        $stmtUpdate->execute([
            'noms'    => $noms_demandeur,
            'contact' => $contact,
            'address' => $address,
            'id'      => $dossier_id
        ]);

        log_actions(
            $db, 
            'dossier',         // The table being modified
            $agent_id,         // The agent performing the change
            'modification_dossier',    // Action type
            $dossier_id        // The specific record ID
        );

        $db->commit();

        // 5. REDIRECTION VERS list_demand (Comme demandé)
        // Notez l'utilisation de dossier_id dans l'URL pour correspondre à votre $_GET
        header("Location: index.php?page=1_g_list_demand&dossier_id=" . $dossier_id . "&success=updated");
        exit;

    } catch (\Exception $e) {
        if ($db->inTransaction()) $db->rollBack();
        error_log("Erreur de modification : " . $e->getMessage());
        header("Location: index.php?page=1_g_modifier_dossier&id=$dossier_id&error=db_error");
        exit;
    }
} else {
    header("Location: index.php?page=dashboard");
    exit;
}