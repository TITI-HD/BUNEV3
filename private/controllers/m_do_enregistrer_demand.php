<?php
use App\Database;
use App\Auth;

require_once __DIR__ . '/../src/Helpers.php'; 
Auth::init();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = Database::getConnection();
    $agent_id = $_SESSION['user_id'];
    
    // Génération d'un nouvel ID pour la création
    $demand_id = generate_unique_id(); 
    $dossier_id = $_POST['dossier_id'] ?? null;

    if (!$dossier_id) {
        die("Erreur : ID du dossier parent manquant.");
    }

    try {
        $db->beginTransaction();

        $uploadDir = __DIR__ . '/../../uploads/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

        // --- 1. INSERTION DES DONNÉES (Changement de UPDATE à INSERT) ---
        $stmt = $db->prepare('
            INSERT INTO demande_mariage (
                id, dossier_id, agent_id, object, numero_acte, 
                noms_epoux, date_naiss_epoux, lieu_epoux, noms_pere_epoux, noms_mere_epoux, 
                noms_epouse, date_naiss_epouse, lieu_epouse, noms_pere_epouse, noms_mere_epouse, 
                regime, lieu_mariage, date_mariage, centre_etat
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        
        $stmt->execute([
            $demand_id,
            $dossier_id,
            $agent_id,
            $_POST['object'] ?? null, 
            $_POST['numero_acte'] ?? null, 
            // Époux
            $_POST['nom_epoux'] ?? null, 
            $_POST['date_naissance_epoux'] ?? null, 
            $_POST['lieux_naissance_epoux'] ?? null, 
            $_POST['pere_epoux'] ?? null, 
            $_POST['mere_epoux'] ?? null,
            // Épouse
            $_POST['nom_epouse'] ?? null, 
            $_POST['date_naissance_epouse'] ?? null, 
            $_POST['lieux_naissance_epouse'] ?? null, 
            $_POST['pere_epouse'] ?? null, 
            $_POST['mere_epouse'] ?? null,
            // Infos Mariage
            $_POST['regime_biens'] ?? null,
            $_POST['cec'] ?? null, // lieu_mariage
            $_POST['date_de_lacte'] ?? null, // date_mariage
            $_POST['cec'] ?? null  // centre_etat
        ]);

        log_actions(
            $db, 
            'demande_mariage',         // The table name
            $agent_id,                 // The agent creating the file
            'enregistrement_mariage',  // Action type
            $demand_id                 // The unique ID for this marriage request
        );

        // --- 2. UPLOAD DU SCAN PRINCIPAL ---
        if (isset($_FILES['scan_demande']) && $_FILES['scan_demande']['error'] === 0) {
            $originalName = $_FILES['scan_demande']['name'];
            $safeName = preg_replace("/[^a-zA-Z0-9.]/", "_", $originalName);
            $newFileName = $demand_id . "_MAR_SCAN_" . time() . "_" . $safeName;
            $main_scan_path = '/../../uploads/' . $newFileName;
            
            if (move_uploaded_file($_FILES['scan_demande']['tmp_name'], __DIR__ . $main_scan_path)) {
                $db->prepare('UPDATE demande_mariage SET chemin_scan = ? WHERE id = ?')
                   ->execute([$main_scan_path, $demand_id]);
            }
        }

        // --- 3. INSERTION DES PIÈCES JOINTES ---
        if (!empty($_FILES['attachment']['name'])) {
            foreach ($_FILES['attachment']['name'] as $type => $originalName) {
                if ($_FILES['attachment']['error'][$type] === 0) {
                    $piece_id = generate_unique_id();
                    $safeName = preg_replace("/[^a-zA-Z0-9.]/", "_", $originalName);
                    $newFileName = $piece_id . "_PJ_MAR_" . time() . "_" . $safeName;
                    $path = '/../../uploads/' . $newFileName;

                    if (move_uploaded_file($_FILES['attachment']['tmp_name'][$type], __DIR__ . $path)) {
                        $db->prepare('INSERT INTO piece_jointe_marriage (id, demande_id, agent_id, type_piece, chemin_scan) VALUES (?, ?, ?, ?, ?)')
                           ->execute([$piece_id, $demand_id, $agent_id, $type, $path]);

                           log_actions(
                            $db, 
                            'piece_jointe_marriage', // The target table
                            $agent_id,               // The agent uploading the file
                            'ajout_piece_jointe_mariage_'.$type,      // The action type
                            $piece_id                // The unique ID of the attachment
                        );
                    }


                }
            }
        }

        $db->commit();
        // Redirection vers la liste des demandes du dossier
        header("Location: index.php?page=1_g_list_demand&dossier_id=" . $dossier_id);
        exit;

    } catch (Exception $e) {
        if ($db->inTransaction()) $db->rollBack();
        error_log("ERREUR_CREATION_MARRIAGE : " . $e->getMessage());
        die("Erreur technique : " . $e->getMessage());
    }
}