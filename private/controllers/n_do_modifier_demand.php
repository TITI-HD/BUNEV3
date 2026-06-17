<?php
use App\Database;
use App\Auth;

require_once __DIR__ . '/../src/Helpers.php'; 
Auth::init();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = Database::getConnection();
    $agent_id = $_SESSION['user_id'];
    $demand_id = $_POST['demand_id']; 
    $dossier_id = $_POST['dossier_id'];

    try {
        $db->beginTransaction();

        $uploadDir = __DIR__ . '/../../uploads/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

        // --- 1. UPDATE TEXT DATA ---
        $stmt = $db->prepare('
            UPDATE demande_naisances SET 
                object = ?, 
                
                nom_enfant = ?, 
                prenom_enfant = ?, 
                sexe = ?, 
                lieux_naissance = ?, 
                date_naissance = ?
                
            WHERE id = ?
        ');
        
        $stmt->execute([
            $_POST['object'], 
            #$_POST['numero_acte'], 
            $_POST['nom_enfant'], 
            $_POST['prenom_enfant'], 
            $_POST['sexe'], 
            $_POST['lieux_naissance'], 
            $_POST['date_naissance'], 
            #$_POST['cec'], 
            #$_POST['date_de_lacte'], 
            #$_POST['nom_pere'], 
            #$_POST['nom_mere'], 
            $demand_id
        ]);

        log_actions(
            $db, 
            'demande_naisances',   // Target table
            $agent_id,             // The agent who made the changes
            'modification_naissance',   // Specific action type
            $demand_id             // The record ID being updated
        );

        // --- 2. HANDLE MAIN SCAN UPDATE & DELETE OLD FILE ---
        if (isset($_FILES['scan_demande']) && $_FILES['scan_demande']['error'] === 0) {
            // Get old path to delete later
            $oldMainStmt = $db->prepare('SELECT chemin_scan FROM demande_naisances WHERE id = ?');
            $oldMainStmt->execute([$demand_id]);
            $oldMainPath = $oldMainStmt->fetchColumn();

            $originalName = $_FILES['scan_demande']['name'];
            $safeName = preg_replace("/[^a-zA-Z0-9.]/", "_", $originalName);
            $newFileName = $demand_id . "_UPD_MAIN_" . time() . "_" . $safeName;
            $main_scan_path = '/../../uploads/' . $newFileName;
            
            if (move_uploaded_file($_FILES['scan_demande']['tmp_name'], __DIR__ . $main_scan_path)) {
                $db->prepare('UPDATE demande_naisances SET chemin_scan = ? WHERE id = ?')
                   ->execute([$main_scan_path, $demand_id]);

                // Physical deletion of old file
                if ($oldMainPath && file_exists(__DIR__ . $oldMainPath)) {
                    unlink(__DIR__ . $oldMainPath);
                }
            }
        }

        // --- 3. HANDLE SECONDARY ATTACHMENTS & DELETE OLD FILES ---
        if (!empty($_FILES['attachment'])) {
            foreach ($_FILES['attachment']['name'] as $type => $originalName) {
                if ($_FILES['attachment']['error'][$type] === 0) {
                    
                    // Check for existing record to get the old path
                    $check = $db->prepare('SELECT id, chemin_scan FROM piece_jointe_naissance WHERE demande_id = ? AND type_piece = ?');
                    $check->execute([$demand_id, $type]);
                    $existing = $check->fetch();

                    $piece_id = generate_unique_id();
                    $safeName = preg_replace("/[^a-zA-Z0-9.]/", "_", $originalName);
                    $newFileName = $piece_id . "_UPD_" . time() . "_" . $safeName;
                    $path = '/../../uploads/' . $newFileName;
                    
                    if (move_uploaded_file($_FILES['attachment']['tmp_name'][$type], __DIR__ . $path)) {
                        if ($existing) {
                            // Update DB
                            $db->prepare('UPDATE piece_jointe_naissance SET chemin_scan = ?, user_id = ? WHERE id = ?')
                               ->execute([$path, $agent_id, $existing['id']]);

                               log_actions(
                                $db, 
                                'piece_jointe_naissance', // Target table
                                $agent_id,                // The agent performing the change
                                'mise_a_jour_piece_jointe_naissance_'.$type,       // Action type
                                $existing['id']           // The ID of the attachment being modified
                            );
                            
                            // Delete the old file from disk
                            if ($existing['chemin_scan'] && file_exists(__DIR__ . $existing['chemin_scan'])) {
                                unlink(__DIR__ . $existing['chemin_scan']);
                            }
                        } else {
                            // New attachment (wasn't provided during creation)
                            $db->prepare('INSERT INTO piece_jointe_naissance (id, demande_id, user_id, type_piece, chemin_scan) VALUES (?, ?, ?, ?, ?)')
                               ->execute([$piece_id, $demand_id, $agent_id, $type, $path]);

                               log_actions(
                                $db, 
                                'piece_jointe_naissance', // Target table
                                $agent_id,                // The agent uploading the scan
                                'ajout_piece_jointe_naissance_'.$type,     // Action type
                                $piece_id                 // Unique ID of the specific attachment
                            );
                        }
                    }
                }
            }
        }

        $db->commit();
        header("Location: index.php?page=n_voir_demand&id=" . $demand_id);
        exit;

    } catch (Exception $e) {
        if ($db->inTransaction()) $db->rollBack();
        error_log($e->getMessage());
        die("Erreur : " . $e->getMessage());
    }
}