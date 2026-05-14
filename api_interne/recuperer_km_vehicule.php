<?php
/**
 * API AJAX - Récupération du kilométrage d'un véhicule
 */

require_once __DIR__ . '/../configuration/base_donnees.php';
require_once __DIR__ . '/../configuration/session.php';
require_once __DIR__ . '/../configuration/fonctions.php';

header('Content-Type: application/json');

if (!estConnecte()) {
    echo json_encode(['error' => 'Non authentifié']);
    exit();
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    echo json_encode(['error' => 'ID invalide']);
    exit();
}

try {
    $sql = "SELECT kilometrage_actuel, immatriculation FROM vehicules WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
    $vehicule = $stmt->fetch();
    
    if ($vehicule) {
        echo json_encode([
            'success' => true,
            'kilometrage' => $vehicule['kilometrage_actuel'],
            'immatriculation' => $vehicule['immatriculation']
        ]);
    } else {
        echo json_encode(['error' => 'Véhicule non trouvé']);
    }
} catch (PDOException $e) {
    echo json_encode(['error' => 'Erreur base de données']);
}
?>