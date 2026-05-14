<?php
/**
 * Suppression d'une visite technique
 */

require_once __DIR__ . '/../../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];

// S'assurer que $pdo est accessible
global $pdo;
if (!isset($pdo)) {
    require_once __DIR__ . '/../../configuration/base_donnees.php';
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: liste_visites.php');
    exit();
}

try {
    // Supprimer la visite technique
    $sql = "DELETE FROM visites_techniques WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
    
    // Journaliser
    if (function_exists('journaliserAction')) {
        journaliserAction($_SESSION['utilisateur']['id'], "Suppression visite technique #$id", 'visites_techniques', $id);
    }
    
    $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'Visite technique supprimée avec succès.'];
    
} catch (PDOException $e) {
    $_SESSION['flash_message'] = ['type' => 'danger', 'message' => 'Erreur lors de la suppression: ' . $e->getMessage()];
}

header('Location: liste_visites.php');
exit();
?>