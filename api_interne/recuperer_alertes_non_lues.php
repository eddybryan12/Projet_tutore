<?php
/**
 * API AJAX - Récupération des alertes non lues
 */

require_once __DIR__ . '/../configuration/base_donnees.php';
require_once __DIR__ . '/../configuration/session.php';
require_once __DIR__ . '/../configuration/fonctions.php';

header('Content-Type: application/json');

if (!estConnecte()) {
    echo json_encode(['error' => 'Non authentifié', 'alertes' => [], 'nombre' => 0]);
    exit();
}

try {
    // Vérifier si la table notifications existe
    $sqlCheck = "SHOW TABLES LIKE 'notifications'";
    $stmt = $pdo->query($sqlCheck);
    if ($stmt->rowCount() == 0) {
        echo json_encode(['success' => true, 'alertes' => [], 'nombre' => 0]);
        exit();
    }
    
    $sql = "SELECT * FROM notifications WHERE lue = 0 ORDER BY date_creation DESC LIMIT 20";
    $stmt = $pdo->query($sql);
    $alertes = $stmt->fetchAll();
    
    $sqlCount = "SELECT COUNT(*) as total FROM notifications WHERE lue = 0";
    $stmtCount = $pdo->query($sqlCount);
    $total = $stmtCount->fetch()['total'];
    
    echo json_encode([
        'success' => true,
        'alertes' => $alertes,
        'nombre' => $total
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'alertes' => [], 'nombre' => 0]);
}
?>