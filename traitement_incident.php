<?php
session_start();
require_once 'db.php';

if ($_SESSION['user_role'] === 'agent') {
    // 1. Enregistrement dans la base de données
    $stmt = $pdo->prepare("INSERT INTO logs_audit (utilisateur_id, action_effectuee, motif_action) VALUES (?, 'Incident Signalé', 'Agent a déclenché un enregistrement d\'urgence')");
    $stmt->execute([$_SESSION['user_id']]);

    // 2. Enregistrement dans un fichier texte (Logs physiques)
    $logEntry = "[" . date('Y-m-d H:i:s') . "] AGENT: " . $_SESSION['user_nom'] . " - ALERTE DÉCLENCHÉE - ID: " . $_SESSION['user_id'] . "\n";
    file_put_contents('logs/incidents.txt', $logEntry, FILE_APPEND);

    header("Location: agent_dashboard.php?msg=success");
}
?>