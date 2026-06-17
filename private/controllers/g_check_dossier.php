<?php
/**
 * BACKGROUND API ASYNCHRONOUS CHECK SWITCHBOARD
 * Path: /private/controllers/g_check_dossier_status.php
 */
use App\Database;

header('Content-Type: application/json');

$id = isset($_GET['id']) ? trim((string)$_GET['id']) : '';

// Suppression du bloc is_numeric() pour accepter les identifiants alphanumériques
if (empty($id)) {
    echo json_encode(['exists' => false, 'error' => 'Identifiant manquant ou invalide.']);
    exit;
}

try {
    $db = Database::getConnection();
    
    // Préparation de la requête de vérification textuelle (Case Sensitive selon la collation de votre DB)
    $stmt = $db->prepare("SELECT noms_demandeur FROM dossier WHERE id = :id LIMIT 1");
    $stmt->bindParam(':id', $id, PDO::PARAM_STR);
    
    // AJOUT INDISPENSABLE : Exécuter la requête avant de lire le résultat
    $stmt->execute();
    
    $dossier = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($dossier) {
        echo json_encode([
            'exists' => true, 
            'noms_demandeur' => htmlspecialchars($dossier['noms_demandeur'])
        ]);
    } else {
        echo json_encode(['exists' => false]);
    }
} catch (\Exception $e) {
    error_log($e->getMessage());
    echo json_encode(['exists' => false, 'error' => 'Erreur lors du traitement en base de données.']);
}
exit;