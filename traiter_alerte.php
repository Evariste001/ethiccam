<?php
session_start();
require_once 'db.php'; 

// Afficher toutes les erreurs pour voir ce qui bloque
ini_set('display_errors', 1);
error_reporting(E_ALL);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!isset($_POST['message_alerte']) || empty(trim($_POST['message_alerte']))) {
        die("Erreur : Le champ de message est vide !");
    }

    $message = $_POST['message_alerte'];
    $agent_nom = $_SESSION['user_nom'] ?? 'Agent';

    // Préparation de la requête
    $sql = "INSERT INTO alertes_terrain (agent_nom, message, date_envoi) VALUES (?, ?, NOW())";
    $stmt = $pdo->prepare($sql);
    
    if ($stmt->execute([$agent_nom, $message])) {
        echo "Succès ! <a href='agent_dashboard.php'>Retourner au tableau de bord</a>";
    } else {
        echo "Erreur lors de l'insertion dans la base de données.";
        print_r($stmt->errorInfo()); // Affiche l'erreur SQL précise
    }
} else {
    echo "Méthode invalide.";
}
?>