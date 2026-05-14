<?php
/**
 * Suppression d'une assurance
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
    header('Location: liste_assurances.php');
    exit();
}

try {
    // Récupérer le scan avant suppression
    $sql = "SELECT scan_fichier, compagnie, numero_police FROM assurances WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
    $assurance = $stmt->fetch();
    
    if ($assurance) {
        // Supprimer le scan
        if (!empty($assurance['scan_fichier']) && file_exists(CHEMIN_UPLOADS . 'scans_assurances/' . $assurance['scan_fichier'])) {
            unlink(CHEMIN_UPLOADS . 'scans_assurances/' . $assurance['scan_fichier']);
        }
        
        // Supprimer l'assurance
        $sql = "DELETE FROM assurances WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        
        // Journaliser
        if (function_exists('journaliserAction')) {
            journaliserAction($_SESSION['utilisateur']['id'], "Suppression assurance: " . $assurance['compagnie'] . ' - ' . $assurance['numero_police'], 'assurances', $id);
        }
        
        $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'Assurance supprimée avec succès.'];
    } else {
        $_SESSION['flash_message'] = ['type' => 'danger', 'message' => 'Assurance introuvable.'];
    }
} catch (PDOException $e) {
    $_SESSION['flash_message'] = ['type' => 'danger', 'message' => 'Erreur lors de la suppression: ' . $e->getMessage()];
}

header('Location: liste_assurances.php');
exit();
?>