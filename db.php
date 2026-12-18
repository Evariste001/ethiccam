<?php
// Configuration de la base de données
$host = 'localhost';
$db   = 'ethiccam_db';
$user = 'root'; // Identifiant par défaut de XAMPP
$pass = '';     // Mot de passe par défaut de XAMPP (vide)
$charset = 'utf8mb4';

// Définition de la chaîne de connexion (DSN)
$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

// Options de sécurité et de performance pour PDO
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Active les alertes en cas d'erreur SQL
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Retourne les données sous forme de tableau associatif
    PDO::ATTR_EMULATE_PREPARES   => false,                  // Désactive l'émulation pour plus de sécurité contre les injections SQL
];

try {
    // Création de la connexion avec PDO
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    // En cas d'erreur, on arrête le script et on affiche le message
    die("Erreur de connexion à la base de données : " . $e->getMessage());
}
?>