<?php
use App\Database;
use App\Auth;

require_once __DIR__ . '/../src/Helpers.php'; 
Auth::init();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = Database::getConnection();
    $agent_id = $_SESSION['user_id'] ?? null;
    
    $demand_id = $_POST['demand_id'] ?? null; 
    $dossier_id = $_POST['dossier_id'] ?? null;

    if (!$demand_id) {
        die("Erreur : ID de la demande manquant.");
    }

    try {
        $db->beginTransaction();

        // 1. MISE À JOUR DES DONNÉES TEXTUELLES
        // Note : On utilise les noms exacts de vos inputs : noms_decede, prenom_decede, date_deces, etc.
        $stmt = $db->prepare('
    UPDATE demande_deces SET 
        object = ?, 
        noms_decede = ?, 
        prenom_decede = ?, 
        sexe = ?, 
        date_deces = ?, 
        lieu_deces = ?
    WHERE id = ?
');

$stmt->execute([
    $_POST['object'] ?? null, 
    $_POST['noms_decede'] ?? null, 
    $_POST['prenom_decede'] ?? null, 
    $_POST['sexe'] ?? null, 
    !empty($_POST['date_deces']) ? $_POST['date_deces'] : null, 
    $_POST['lieu_deces'] ?? null, // Ensure this comma exists in your PHP array
    $demand_id
]);

        log_actions(
            $db, 
            'demande_deces',   // Target table
            $agent_id,         // The user performing the edit
            'modification_deces',    // Action type
            $demand_id         // The specific record ID
        );

        // 2. GESTION DU SCAN PRINCIPAL (L'ACTE DE DÉCÈS)
        if (isset($_FILES['scan_acte_deces']) && $_FILES['scan_acte_deces']['error'] === 0) {
            // Récupérer l'ancien chemin pour le supprimer
            $oldPathStmt = $db->prepare('SELECT chemin_scan FROM demande_deces WHERE id = ?');
            $oldPathStmt->execute([$demand_id]);
            $oldPath = $oldPathStmt->fetchColumn();

            $fileName = $demand_id . "_DEC_ACTE_" . time() . "_" . preg_replace("/[^a-zA-Z0-9.]/", "_", $_FILES['scan_acte_deces']['name']);
            $uploadDir = __DIR__ . '/../../uploads/';
            $dbPath = '/../../uploads/' . $fileName;

            if (move_uploaded_file($_FILES['scan_acte_deces']['tmp_name'], $uploadDir . $fileName)) {
                $db->prepare('UPDATE demande_deces SET chemin_scan = ? WHERE id = ?')->execute([$dbPath, $demand_id]);
                
                // Supprimer l'ancien fichier s'il existe
                if ($oldPath && file_exists(__DIR__ . $oldPath)) {
                    unlink(__DIR__ . $oldPath);
                }
            }
        }

        // 3. GESTION DES PIÈCES JOINTES (Table: piece_jointe_deces)
        if (isset($_FILES['attachment'])) {
            foreach ($_FILES['attachment']['name'] as $type => $originalName) {
                if ($_FILES['attachment']['error'][$type] === 0) {
                    
                    // Vérifier si cette pièce existe déjà
                    $check = $db->prepare('SELECT id, chemin_scan FROM piece_jointe_deces WHERE demande_id = ? AND type_piece = ?');
                    $check->execute([$demand_id, $type]);
                    $existing = $check->fetch();

                    $safeName = preg_replace("/[^a-zA-Z0-9.]/", "_", $originalName);
                    $uploadDir = __DIR__ . '/../../uploads/';

                    if ($existing) {
                        // MISE À JOUR : On remplace le fichier
                        $newFileName = $existing['id'] . "_UPD_PJ_" . time() . "_" . $safeName;
                        $newPath = '/../../uploads/' . $newFileName;

                        if (move_uploaded_file($_FILES['attachment']['tmp_name'][$type], $uploadDir . $newFileName)) {
                            $db->prepare('UPDATE piece_jointe_deces SET chemin_scan = ?, agent_id = ? WHERE id = ?')
                               ->execute([$newPath, $agent_id, $existing['id']]);

                               log_actions(
                                $db, 
                                'piece_jointe_deces', // The table name
                                $agent_id,            // The user who uploaded the new scan
                                'mise_a_jour_piece_jointe_deces_'.$type,   // Specific action type
                                $existing['id']       // The ID of the specific attachment
                            );
                            
                            if (file_exists(__DIR__ . $existing['chemin_scan'])) {
                                unlink(__DIR__ . $existing['chemin_scan']);
                            }
                        }
                    } else {
                        // INSERTION : Nouvelle pièce jointe
                        $new_pj_id = bin2hex(random_bytes(5)); // Génère un ID unique court
                        $newFileName = $new_pj_id . "_NEW_PJ_" . time() . "_" . $safeName;
                        $newPath = '/../../uploads/' . $newFileName;

                        if (move_uploaded_file($_FILES['attachment']['tmp_name'][$type], $uploadDir . $newFileName)) {
                            $db->prepare('INSERT INTO piece_jointe_deces (id, demande_id, agent_id, type_piece, chemin_scan) VALUES (?, ?, ?, ?, ?)')
                               ->execute([$new_pj_id, $demand_id, $agent_id, $type, $newPath]);

                               log_actions(
                                $db, 
                                'piece_jointe_deces', // Target table
                                $agent_id,            // User performing the upload
                                'ajout_piece_joint_deces'.$type,        // Action type (e.g., 'creation_pj' or 'upload')
                                $new_pj_id            // The ID of the specific attachment just created
                            );
                        }
                    }
                }
            }
        }

        $db->commit();
        
        // Redirection vers la vue du dossier ou de la demande
        header("Location: index.php?page=d_voir_demand&id=" . $demand_id);
        exit;

    } catch (Exception $e) {
        if ($db->inTransaction()) $db->rollBack();
        error_log("ERREUR_MODIF_DECES : " . $e->getMessage());
        die("Erreur technique lors de la mise à jour : " . $e->getMessage());
    }
}