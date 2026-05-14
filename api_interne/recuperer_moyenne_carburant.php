<?php
/**
 * API AJAX - Récupération de la moyenne de consommation d'un véhicule
 */

require_once __DIR__ . '/../configuration/base_donnees.php';
require_once __DIR__ . '/../configuration/session.php';
require_once __DIR__ . '/../configuration/fonctions.php';

header('Content-Type: application/json');

if (!estConnecte()) {
    echo json_encode(['error' => 'Non authentifié']);
    exit();
}

$vehicule_id = isset($_GET['vehicule_id']) ? (int)$_GET['vehicule_id'] : 0;

if ($vehicule_id <= 0) {
    echo json_encode(['error' => 'ID véhicule invalide']);
    exit();
}

try {
    $sql = "SELECT AVG(consommation_calculee) as moyenne 
            FROM carburant_pleins 
            WHERE vehicule_id = :vehicule_id 
            AND consommation_calculee IS NOT NULL
            LIMIT 10";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':vehicule_id' => $vehicule_id]);
    $result = $stmt->fetch();
    
    echo json_encode([
        'success' => true,
        'moyenne' => round($result['moyenne'] ?? 0, 2)
    ]);
} catch (PDOException $e) {
    echo json_encode(['error' => 'Erreur base de données']);
}
?>