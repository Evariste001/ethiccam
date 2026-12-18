<?php
require_once 'db.php';

try {
    echo "<h3>Initialisation du système EthicCam...</h3>";

    // 1. Création automatique des tables si elles n'existent pas
    $sql_tables = "
    CREATE TABLE IF NOT EXISTS utilisateurs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nom VARCHAR(100) NOT NULL,
        email VARCHAR(150) NOT NULL UNIQUE,
        mot_de_passe VARCHAR(255) NOT NULL,
        role ENUM('agent', 'administrateur') NOT NULL DEFAULT 'agent',
        date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;

    CREATE TABLE IF NOT EXISTS cameras (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nom VARCHAR(100) NOT NULL,
        adresse_ip VARCHAR(50) NOT NULL,
        port INT DEFAULT 554,
        identifiant VARCHAR(50) NOT NULL,
        mot_de_passe_cam VARCHAR(255) NOT NULL,
        emplacement VARCHAR(150),
        type_connexion ENUM('wifi', '4g', 'ethernet') NOT NULL DEFAULT 'wifi',
        statut ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
        floutage_actif TINYINT(1) NOT NULL DEFAULT 1,
        date_ajout TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;

    CREATE TABLE IF NOT EXISTS alertes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        camera_id INT NOT NULL,
        type_incident VARCHAR(100) NOT NULL,
        certitude_ia INT NOT NULL,
        image_contexte VARCHAR(255),
        statut_alerte ENUM('en_attente', 'validee', 'fausse_alerte') NOT NULL DEFAULT 'en_attente',
        date_alerte TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (camera_id) REFERENCES cameras(id) ON DELETE CASCADE
    ) ENGINE=InnoDB;

    CREATE TABLE IF NOT EXISTS logs_audit (
        id INT AUTO_INCREMENT PRIMARY KEY,
        utilisateur_id INT,
        camera_id INT,
        action_effectuee VARCHAR(255) NOT NULL,
        motif_action TEXT NOT NULL,
        adresse_ip_visiteur VARCHAR(45) NOT NULL,
        date_action TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL,
        FOREIGN KEY (camera_id) REFERENCES cameras(id) ON DELETE SET NULL
    ) ENGINE=InnoDB;
    ";

    // Exécution de la création des tables
    $pdo->exec($sql_tables);
    echo "✔ Structure des tables vérifiée et opérationnelle.<br>";

    // 2. Vérification si les comptes de test existent déjà pour éviter les doublons
    $check = $pdo->query("SELECT COUNT(*) FROM utilisateurs")->fetchColumn();
    
    if ($check == 0) {
        // Création de l'Admin de test
        $pass_admin = password_hash('admin123', PASSWORD_BCRYPT);
        $stmt1 = $pdo->prepare("INSERT INTO utilisateurs (nom, email, mot_de_passe, role) VALUES ('Evariste Admin', 'admin@ethiccam.com', ?, 'administrateur')");
        $stmt1->execute([$pass_admin]);

        // Création de l'Agent de test
        $pass_agent = password_hash('agent123', PASSWORD_BCRYPT);
        $stmt2 = $pdo->prepare("INSERT INTO utilisateurs (nom, email, mot_de_passe, role) VALUES ('Agent Terrain', 'agent@ethiccam.com', ?, 'agent')");
        $stmt2->execute([$pass_agent]);

        echo "✔ Comptes de test (`admin@ethiccam.com` et `agent@ethiccam.com`) créés avec succès !<br>";
    } else {
        echo "ℹ Des utilisateurs existent déjà dans la base de données. Aucun doublon créé.<br>";
    }

    echo "<br><strong style='color:green;'>Configuration terminée ! Tu peux fermer cette page et aller sur index.php.</strong>";

} catch (PDOException $e) {
    die("<strong style='color:red;'>Erreur critique d'installation :</strong> " . $e->getMessage());
}
?>s