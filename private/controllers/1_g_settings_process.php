<?php
session_start();
header('Content-Type: application/json');

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Non authentifié']);
    exit;
}

use App\Database;


require_once __DIR__ . '/../src/Helpers.php'; // Votre connexion PDO

$userId = $_SESSION['user_id'];
$newMatricule = $_POST['username'] ?? '';
$newPassword = $_POST['password'] ?? '';



try {
    $db = Database::getConnection();
    // 1. Mise à jour du nom d'utilisateur
    if (!empty($newUsername)) {
    // On met à jour la colonne 'matricule'
    $stmt = $db->prepare("UPDATE users SET matricule = :mat WHERE id = :id");
$success = $stmt->execute([
    'mat' => $newMatricule,
    'id'  => $userId
]);

if ($success) {
    // On met aussi à jour la session pour que l'affichage change direct
    $_SESSION['matricule'] = $newMatricule; 
    echo json_encode(['status' => 'success', 'message' => 'Base de données mise à jour !']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Échec de la mise à jour SQL']);
}
} 

    // 2. Mise à jour du mot de passe (si rempli)
    if (!empty($newPassword)) {
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([$hashedPassword, $_SESSION['user_id']]);
    }

    echo json_encode(['status' => 'success', 'message' => 'Paramètres mis à jour !']);

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Erreur base de données']);
}