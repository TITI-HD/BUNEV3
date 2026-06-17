<?php
use App\Database;

$dbSessionId = $_SESSION['db_session_id'] ?? null;
$userId      = $_SESSION['user_id'] ?? null; 

if ($userId) {
    try {
        $db = Database::getConnection();
        
        // 1. MySQL Change: Removed double quotes from "users"
        $stmtStatus = $db->prepare('UPDATE users SET statues = :s WHERE id = :id');
        $stmtStatus->execute(['s' => 'disconnected', 'id' => $userId]);

        // 2. Close Session Record
        if ($dbSessionId) {
            // MySQL supports NOW() for TIMESTAMP/DATETIME columns
            $stmtSession = $db->prepare('
                UPDATE session 
                SET stop_date_heur = NOW()  
                WHERE id = :sid AND agent_id = :aid
            ');
            $stmtSession->execute(['sid' => $dbSessionId, 'aid' => $userId]);
        }
    } catch (\Exception $e) {
        // Logs the error to the server log so you can investigate if logout fails
        error_log("Logout error: " . $e->getMessage());
    }
}

// 3. Destroy local PHP session
session_unset();
session_destroy();

header("Location: index.php?page=login");
exit;