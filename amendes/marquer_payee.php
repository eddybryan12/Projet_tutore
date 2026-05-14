<?php
/**
 * Marquer une amende comme payée
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];

// S'assurer que $pdo est accessible
global $pdo;
if (!isset($pdo)) {
    require_once __DIR__ . '/../configuration/base_donnees.php';
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: liste_amendes.php');
    exit();
}

try {
    $sql = "UPDATE amendes SET statut = 'payee' WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
    
    // Journaliser
    if (function_exists('journaliserAction')) {
        journaliserAction($_SESSION['utilisateur']['id'], "Amende #$id marquée comme payée", 'amendes', $id);
    }
    
    $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'Amende marquée comme payée.'];
    
} catch (PDOException $e) {
    $_SESSION['flash_message'] = ['type' => 'danger', 'message' => 'Erreur lors de la mise à jour: ' . $e->getMessage()];
}

header('Location: liste_amendes.php');
exit();
?>