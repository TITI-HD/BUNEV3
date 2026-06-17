<?php
/**
 * CONTROLLER: g_g_matricule
 * Generates a unique matricule using a while loop checking the users table.
 * URL Target: index.php?page=g_g_matricule
 */

header('Content-Type: application/json');

if (empty($_SESSION['type']) || $_SESSION['type'] !== 'super_agent') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized access']);
    exit;
}

use App\Database;

try {
    $db = Database::getConnection();
    $isUnique = false;
    $matricule = '';

    function build_random_format() {
        $letters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $digits  = '0123456789';

        $part1 = $letters[rand(0, 25)] . $letters[rand(0, 25)]; // LL
        $part2 = $digits[rand(0, 9)] . $digits[rand(0, 9)] . $digits[rand(0, 9)]; // NNN
        $part3 = $letters[rand(0, 25)] . $letters[rand(0, 25)]; // LL

        return $part1 . $part2 . $part3;
    }

    // Prepare statement against the users table matricule column
    $stmt = $db->prepare('SELECT 1 FROM users WHERE matricule = :m LIMIT 1');
    
    while (!$isUnique) {
        $matricule = build_random_format();
        
        $stmt->execute(['m' => $matricule]);
        if (!$stmt->fetch()) {
            $isUnique = true;
        }
    }

    echo json_encode(['success' => true, 'matricule' => $matricule]);

} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}


while (ob_get_level()) { ob_end_clean(); }
ob_start();

header('Content-Type: application/json; charset=utf-8');

try {
    // ... Votre logique de génération de matricule ...
    $numMatricule = "AB" . rand(100, 999) . "CF"; // Exemple
    
    echo json_encode(['success' => true, 'matricule' => $numMatricule]);
} catch (\Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

$output = ob_get_clean();
echo trim($output);


exit;