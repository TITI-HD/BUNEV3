<?php
// Vérifie si les données ont été envoyées
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // 1. Récupération des données du formulaire
    $type = htmlspecialchars($_POST['bug_type']);
    $description = htmlspecialchars($_POST['description']);
    $date = date("Y-m-d H:i:s");
    $ip = $_SERVER['REMOTE_ADDR']; // Récupère l'IP du poste (ex: 192.168.1.15)

    // 2. ACTION : Ici, vous choisissez quoi en faire. 
    // Option A : Enregistrer dans un fichier texte (le plus simple pour tester)
    $rapport = "[$date] IP: $ip | Type: $type | Desc: $description" . PHP_EOL;
    file_put_contents("logs_bugs.txt", $rapport, FILE_APPEND);

    // 3. Réponse renvoyée au JavaScript
    echo json_encode(["status" => "success", "message" => "Rapport bien reçu !"]);
} else {
    echo json_encode(["status" => "error", "message" => "Méthode non autorisée"]);
}
?>