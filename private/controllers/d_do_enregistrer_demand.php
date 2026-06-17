<?php
use App\Database;
use App\Auth;

// Helper to generate IDs (assuming this exists in your Helpers.php as per your birth controller)
require_once __DIR__ . '/../src/Helpers.php'; 
Auth::init();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = Database::getConnection();
    $agent_id = $_SESSION['user_id'];
    $dossier_id = $_POST['dossier_id'];

    try {
        $db->beginTransaction();

        // 1. GENERATE UNIQUE ID FOR THE DEATH DEMAND
        $demand_id = generate_unique_id();
        $uploadDir = __DIR__ . '/../../uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        // 2. HANDLE MAIN SCAN (scan_acte_deces)
        $main_scan_path = null;
        if (isset($_FILES['scan_acte_deces']) && $_FILES['scan_acte_deces']['error'] === 0) {
            $originalName = $_FILES['scan_acte_deces']['name'];
            $safeName = preg_replace("/[^a-zA-Z0-9.]/", "_", $originalName);
            $newFileName = $demand_id . "_DECES_MAIN_" . $safeName;
            $main_scan_path = '/../../uploads/' . $newFileName;
            
            move_uploaded_file($_FILES['scan_acte_deces']['tmp_name'], __DIR__ . $main_scan_path);
        }
        
        // 3. INSERT INTO demande_deces
        $stmt = $db->prepare('
            INSERT INTO demande_deces (
                id, 
                dossier_id, 
                agent_id, 
                object, 
                noms_decede, 
                prenom_decede, 
                date_naiss, 
                date_deces, 
                lieu_deces, 
                lieu_naiss, 
                sexe,
                chemin_scan
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        
        $stmt->execute([
            $demand_id, 
            $dossier_id, 
            $agent_id,
            $_POST['object'] ?? "Transcription d'acte de décès", 
            $_POST['noms_decede'],
            $_POST['prenom_decede'] ?? null,
            !empty($_POST['date_naissance']) ? $_POST['date_naissance'] : null,
            $_POST['date_deces'], 
            $_POST['lieu_deces'], 
            $_POST['lieu_naiss'] ?? null,
            $_POST['sexe'] ?? 'M', 
            $main_scan_path
        ]);

        log_actions(
            $db, 
            'demande_deces',           // The table name
            $agent_id,                 // The agent performing the task
            'enregistrement_deces',  // The specific action type
            $demand_id                 // The ID of the record just created
        );

        // 4. HANDLE SECONDARY ATTACHMENTS (CNI, CERTIF_MORT, etc.)
        if (!empty($_FILES['attachment'])) {
            // Using the table: piece_jointe_deces (id, demande_id, agent_id, type_piece, chemin_scan)
            foreach ($_FILES['attachment']['name'] as $type => $originalName) {
                if ($_FILES['attachment']['error'][$type] === 0) {
                    $piece_id = generate_unique_id();
                    $safeName = preg_replace("/[^a-zA-Z0-9.]/", "_", $originalName);
                    $newFileName = $piece_id . "_PJ_" . $safeName;
                    $path = '/../../uploads/' . $newFileName;
                    
                    move_uploaded_file($_FILES['attachment']['tmp_name'][$type], __DIR__ . $path);
                    
                    $db->prepare('
                        INSERT INTO piece_jointe_deces (id, demande_id, agent_id, type_piece, chemin_scan) 
                        VALUES (?, ?, ?, ?, ?)
                    ')->execute([
                        $piece_id, 
                        $demand_id, 
                        $agent_id, 
                        $type, 
                        $path
                    ]);
                    log_actions(
                        $db, 
                        'piece_jointe_deces', // Target table
                        $agent_id,            // User performing the upload
                        'ajout_piece_jointe_deces_'.$type, // Action type
                        $piece_id             // ID of the specific attachment
                    );
                }
            }
        }

        $db->commit();
        // Redirect back to the dossier list
        header("Location: index.php?page=1_g_list_demand&dossier_id=" . $dossier_id);
        exit;

    } catch (Exception $e) {
        if ($db && $db->inTransaction()) {
            $db->rollBack();
        }
        error_log("DEATH_REGISTRATION_ERROR: " . $e->getMessage());
        die("Erreur lors de l'enregistrement : " . $e->getMessage());
    }
}