<?php
use App\Database;
use App\Auth;

require_once __DIR__ . '/../src/Helpers.php'; 
Auth::init();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = Database::getConnection();
    $agent_id = $_SESSION['user_id'];
    
    $demand_id = $_POST['demand_id'] ?? null; 

    try {
        $db->beginTransaction();

        // 1. Fusion pour correspondre aux colonnes TEXT 'noms_epoux' et 'noms_epouse'
        
        // 2. Requête SQL sans AUCUNE mention de 'prenom_epoux' ou 'prenom_epouse'
        // J'utilise uniquement les colonnes listées dans votre structure SQL
        $stmt = $db->prepare('
            UPDATE demande_mariage SET 
                object = ?, 
                numero_acte = ?, 
                noms_epoux = ?, 
                date_naiss_epoux = ?, 
                lieu_epoux = ?, 
                noms_epouse = ?, 
                date_naiss_epouse = ?, 
                lieu_epouse = ?, 
                regime = ?, 
                date_mariage = ?, 
                centre_etat = ?
            WHERE id = ?
        ');
        
        $stmt->execute([
            $_POST['object'] ?? null, 
            $_POST['numero_acte'] ?? null, 
            $_POST['nom_epoux'] ?? null, 
            $_POST['date_naissance_epoux'] ?: null, 
            $_POST['lieux_naissance_epoux'] ?? null, 
            $_POST['nom_epouse'] ?? null, 
            $_POST['date_naissance_epouse'] ?: null, 
            $_POST['lieux_naissance_epouse'] ?? null, 
            $_POST['regime_biens'] ?? null,
            null, 
            $_POST['cec'] ?? null,
            $demand_id
        ]);

        log_actions(
            $db, 
            'demande_mariage',      // Target table
            $agent_id,              // The agent who made the changes
            'modification_mariage', // Specific action type
            $demand_id              // The record ID being updated
        );

        // --- 2. MISE À JOUR DU SCAN DE LA DEMANDE (chemin_scan) ---
        if (isset($_FILES['scan_demande']) && $_FILES['scan_demande']['error'] === 0) {
            
            // Récupérer l'ancien chemin pour suppression physique
            $oldMainStmt = $db->prepare('SELECT chemin_scan FROM demande_mariage WHERE id = ?');
            $oldMainStmt->execute([$demand_id]);
            $oldMainPath = $oldMainStmt->fetchColumn();

            $originalName = $_FILES['scan_demande']['name'];
            $safeName = preg_replace("/[^a-zA-Z0-9.]/", "_", $originalName);
            $newFileName = $demand_id . "_UPD_MAR_" . time() . "_" . $safeName;
            $main_scan_path = '/../../uploads/' . $newFileName;
            
            if (move_uploaded_file($_FILES['scan_demande']['tmp_name'], __DIR__ . $main_scan_path)) {
                $db->prepare('UPDATE demande_mariage SET chemin_scan = ? WHERE id = ?')
                   ->execute([$main_scan_path, $demand_id]);

                // Nettoyage de l'ancien fichier sur le serveur
                if ($oldMainPath && file_exists(__DIR__ . $oldMainPath)) {
                    unlink(__DIR__ . $oldMainPath);
                }
            }
        }

        // --- 3. MISE À JOUR DES PIÈCES JOINTES (piece_jointe_marriage) ---
        if (!empty($_FILES['attachment']['name'])) {
            foreach ($_FILES['attachment']['name'] as $type => $originalName) {
                if ($_FILES['attachment']['error'][$type] === 0) {
                    
                    // Vérifier si le type de pièce existe déjà pour cette demande
                    $check = $db->prepare('SELECT id, chemin_scan FROM piece_jointe_marriage WHERE demande_id = ? AND type_piece = ?');
                    $check->execute([$demand_id, $type]);
                    $existing = $check->fetch();

                    $safeName = preg_replace("/[^a-zA-Z0-9.]/", "_", $originalName);
                    
                    if ($existing) {
                        // UPDATE : On remplace le fichier
                        $newFileName = $existing['id'] . "_MOD_PJ_MAR_" . time() . "_" . $safeName;
                        $newPath = '/../../uploads/' . $newFileName;

                        if (move_uploaded_file($_FILES['attachment']['tmp_name'][$type], __DIR__ . $newPath)) {
                            $db->prepare('UPDATE piece_jointe_marriage SET chemin_scan = ?, agent_id = ? WHERE id = ?')
                               ->execute([$newPath, $agent_id, $existing['id']]);

                               log_actions(
                                $db, 
                                'piece_jointe_marriage', // Target table
                                $agent_id,               // The agent performing the change
                                'mise_a_jour_piece_jointe_marriage_'.$type,      // Action type
                                $existing['id']          // The ID of the attachment being modified
                            );
                            // Suppression de l'ancienne pièce
                            if (file_exists(__DIR__ . $existing['chemin_scan'])) {
                                unlink(__DIR__ . $existing['chemin_scan']);
                            }
                        }
                    } else {
                        // INSERT : Nouvelle pièce jointe ajoutée lors de la modif
                        $piece_id = generate_unique_id(); 
                        $newFileName = $piece_id . "_NEW_PJ_MAR_" . time() . "_" . $safeName;
                        $newPath = '/../../uploads/' . $newFileName;

                        if (move_uploaded_file($_FILES['attachment']['tmp_name'][$type], __DIR__ . $newPath)) {
                            $db->prepare('INSERT INTO piece_jointe_marriage (id, demande_id, agent_id, type_piece, chemin_scan) VALUES (?, ?, ?, ?, ?)')
                               ->execute([$piece_id, $demand_id, $agent_id, $type, $newPath]);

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
        }

        $db->commit();
        // Redirection vers la vue de la demande
        header("Location: index.php?page=m_voir_demand&id=" . $demand_id);
        exit;

    } catch (Exception $e) {
        if ($db->inTransaction()) $db->rollBack();
        error_log("ERREUR_MODIF_MARRIAGE : " . $e->getMessage());
        die("Erreur lors de la mise à jour : " . $e->getMessage());
    }
}