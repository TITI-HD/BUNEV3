<?php
use App\Database;
use App\Auth;

require_once __DIR__ . '/../src/Helpers.php'; 

Auth::init();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $matricule = trim($_POST['matricule'] ?? '');
    $password = $_POST['password'] ?? '';

    try {
        $db = Database::getConnection();
        
        // 1. MySQL Change: Removed double quotes from "users"
        $stmt = $db->prepare('SELECT * FROM users WHERE matricule = :m LIMIT 1');
        $stmt->execute(['m' => $matricule]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            
            // 2. MySQL Change: Removed double quotes from "users"
            $updateStatus = $db->prepare('UPDATE users SET statues = :s WHERE id = :id');
            $updateStatus->execute(['s' => 'connected', 'id' => $user['id']]);

            // Set Session data
            $_SESSION['user_id']   = $user['id']; 
            $_SESSION['logged_in'] = true;
            $_SESSION['matricule'] = $user['matricule'];
            $_SESSION['type']      = $user['type']; 
            $_SESSION['theme'] = $user['theme'] ?? 'light';
            $_SESSION['language'] = $user['language'] ?? 'fr';

            // 3. Create Audit Session
            $sessionId = generate_unique_id();
            // MySQL supports NOW() for TIMESTAMP columns
            $logStmt = $db->prepare('INSERT INTO session (id, agent_id, start_date_heur) VALUES (:id, :agent, NOW())');
            $logStmt->execute(['id' => $sessionId, 'agent' => $user['id']]);
            
            $_SESSION['db_session_id'] = $sessionId;

            header("Location: index.php?page=1_g_home");
            exit;
        } else {
            header("Location: index.php?page=1_g_login&error=invalid");
            exit;
        }
    } catch (\Exception $e) {
        // This will log the error to the InfinityFree error log
        error_log($e->getMessage());
        // For debugging, you can use: die("Error: " . $e->getMessage());
        die("Connection error.");
    }
}