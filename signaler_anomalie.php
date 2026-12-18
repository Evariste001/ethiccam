<?php
session_start();
require_once 'db.php';

// Sécurité : Seul un agent connecté peut signaler un problème
if (!isset($_SESSION['user_role'])) {
    header("Location: index.php");
    exit();
}

if (isset($_GET['camera_id'])) {
    $camera_id = intval($_GET['camera_id']);

    try {
        // 1. On insère une alerte urgente de type "Manuelle" dans la base de données
        $stmt = $pdo->prepare("INSERT INTO alertes (camera_id, type_incident, certitude_ia, statut_alerte) VALUES (?, '⚠️ Signalement Manuel Agent (Urgent)', 100, 'en_attente')");
        $stmt->execute([$camera_id]);

        // 2. On écrit dans le registre d'audit pour l'administrateur
        $log_stmt = $pdo->prepare("INSERT INTO logs_audit (utilisateur_id, camera_id, action_effectuee, motif_action, adresse_ip_visiteur) VALUES (?, ?, 'Signalement Agent', 'L\'agent a déclenché manuellement une alerte sur cette caméra.', ?)");
        $log_stmt->execute([$_SESSION['user_id'], $camera_id, $_SERVER['REMOTE_ADDR']]);

        // Message de succès temporaire en session
        $_SESSION['notif_succes'] = "Alerte envoyée avec succès à l'administrateur !";

    } catch (PDOException $e) {
        // Gestion d'erreur silencieuse pour la démo
    }
}

header("Location: agent_dashboard.php");
exit();
?>