<?php
use App\Database;
use App\Auth;

require_once __DIR__ . '/../src/Helpers.php'; 
Auth::init();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = Database::getConnection();
    $agent_id = $_SESSION['user_id'];
    $dossier_id = $_POST['dossier_id'];

    try {
        $db->beginTransaction();

        $demand_id = generate_unique_id();
        $uploadDir = __DIR__ . '/../../uploads/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

        // --- 1. HANDLE MAIN SCAN (scan_demande) ---
        $main_scan_path = null;
        if (isset($_FILES['scan_demande']) && $_FILES['scan_demande']['error'] === 0) {
            $originalName = $_FILES['scan_demande']['name'];
            $safeName = preg_replace("/[^a-zA-Z0-9.]/", "_", $originalName);
            // Concatenate Demand ID to the main scan
            $newFileName = $demand_id . "_MAIN_" . $safeName;
            $main_scan_path = '/../../uploads/' . $newFileName;
            
            move_uploaded_file($_FILES['scan_demande']['tmp_name'], __DIR__ . $main_scan_path);
        }

        // --- 2. INSERT INTO demande_naisances (Including the path) ---
        $stmt = $db->prepare('
            INSERT INTO demande_naisances (
                id, 
                dossier_id, 
                agent_id, 
                object, 
                
                nom_enfant, 
                prenom_enfant, 
                sexe, 
                lieux_naissance, 
                date_naissance, 
                type_demande, 
               
                chemin_scan
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        
        $stmt->execute([
            $demand_id, 
            $dossier_id, 
            $agent_id,
            $_POST['object'], 
            #$_POST['numero_acte'], 
            $_POST['nom_enfant'], 
            $_POST['prenom_enfant'], 
            $_POST['sexe'], 
            $_POST['lieux_naissance'], 
            $_POST['date_naissance'], 
            'Naissance', 
            #$_POST['cec'], 
            #$_POST['date_de_lacte'], 
            #$_POST['nom_pere'], 
            #$_POST['nom_mere'],
            $main_scan_path // This saves the path to the main table
        ]);

        log_actions(
            $db, 
            'demande_naisances',     // The table name
            $agent_id,               // The agent who created it
            'enregistrement_naissance',   // Action type
            $demand_id               // The unique ID of the birth request
        );

        // --- 3. HANDLE SECONDARY ATTACHMENTS (CNI, Acte, etc) ---
        if (!empty($_FILES['attachment'])) {
            foreach ($_FILES['attachment']['name'] as $type => $originalName) {
                if ($_FILES['attachment']['error'][$type] === 0) {
                    $piece_id = generate_unique_id();
                    $safeName = preg_replace("/[^a-zA-Z0-9.]/", "_", $originalName);
                    $newFileName = $piece_id . "_" . $safeName;
                    $path = '/../../uploads/' . $newFileName;
                    
                    move_uploaded_file($_FILES['attachment']['tmp_name'][$type], __DIR__ . $path);
                    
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

        $db->commit();
        header("Location: index.php?page=1_g_list_demand&dossier_id=" . $dossier_id);
        exit;

    } catch (Exception $e) {
        if ($db->inTransaction()) $db->rollBack();
        error_log($e->getMessage());
        die("Erreur SQL: " . $e->getMessage());
    }
}