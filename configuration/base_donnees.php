<?php
/**
 * Configuration de la connexion à la base de données MySQL
 */

// Paramètres de connexion
define('DB_HOST', 'localhost');
define('DB_NAME', 'iuc_auto');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Désactiver l'affichage des erreurs MySQL en production
define('DB_DEBUG_MODE', true);

// Établir la connexion
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    
} catch(PDOException $e) {
    if (DB_DEBUG_MODE) {
        die("Erreur de connexion : " . $e->getMessage());
    } else {
        die("Erreur de connexion à la base de données. Veuillez réessayer plus tard.");
    }
}

// Rendre $pdo disponible globalement
global $pdo;
?>