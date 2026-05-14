<?php
/**
 * Blocage/Déblocage d'un conducteur
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];

// S'assurer que $pdo est accessible
global $pdo;
if (!isset($pdo)) {
    require_once __DIR__ . '/../configuration/base_donnees.php';
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$debloquer = isset($_GET['debloquer']) ? true : false;

if ($id <= 0) {
    header('Location: liste_conducteurs.php');
    exit();
}

try {
    if ($debloquer) {
        $sql = "UPDATE conducteurs SET bloque = 0 WHERE id = :id";
        $action = "Déblocage conducteur";
    } else {
        $sql = "UPDATE conducteurs SET bloque = 1 WHERE id = :id";
        $action = "Blocage conducteur";
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
    
    // Récupérer le nom
    $sqlName = "SELECT nom, prenom FROM conducteurs WHERE id = :id";
    $stmtName = $pdo->prepare($sqlName);
    $stmtName->execute([':id' => $id]);
    $conducteur = $stmtName->fetch();
    
    // Journaliser
    if (function_exists('journaliserAction')) {
        journaliserAction($_SESSION['utilisateur']['id'], "$action: " . ($conducteur['prenom'] . ' ' . $conducteur['nom']), 'conducteurs', $id);
    }
    
    $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'Statut du conducteur modifié avec succès.'];
} catch (PDOException $e) {
    $_SESSION['flash_message'] = ['type' => 'danger', 'message' => 'Erreur lors de la modification: ' . $e->getMessage()];
}

header('Location: liste_conducteurs.php');
exit();
?>