<?php
/**
 * Suppression d'une maintenance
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
    header('Location: liste_maintenances.php');
    exit();
}

try {
    // Récupérer la facture avant suppression
    $sql = "SELECT facture_fichier FROM maintenances WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
    $maintenance = $stmt->fetch();
    
    if ($maintenance) {
        // Supprimer la facture
        if (!empty($maintenance['facture_fichier']) && file_exists(CHEMIN_UPLOADS . 'factures_maintenances/' . $maintenance['facture_fichier'])) {
            unlink(CHEMIN_UPLOADS . 'factures_maintenances/' . $maintenance['facture_fichier']);
        }
        
        // Supprimer la maintenance
        $sql = "DELETE FROM maintenances WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        
        // Journaliser
        if (function_exists('journaliserAction')) {
            journaliserAction($_SESSION['utilisateur']['id'], "Suppression maintenance #$id", 'maintenances', $id);
        }
        
        $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'Maintenance supprimée avec succès.'];
    } else {
        $_SESSION['flash_message'] = ['type' => 'danger', 'message' => 'Maintenance introuvable.'];
    }
} catch (PDOException $e) {
    $_SESSION['flash_message'] = ['type' => 'danger', 'message' => 'Erreur lors de la suppression: ' . $e->getMessage()];
}

header('Location: liste_maintenances.php');
exit();
?>