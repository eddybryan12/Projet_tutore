<?php
/**
 * Suppression d'un véhicule
 */

// Inclure les fichiers nécessaires
require_once __DIR__ . '/../configuration/base_donnees.php';
require_once __DIR__ . '/../configuration/session.php';
require_once __DIR__ . '/../configuration/constantes.php';
require_once __DIR__ . '/../configuration/fonctions.php';
require_once __DIR__ . '/../inclusion/controle_acces.php';

$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: liste_vehicules.php');
    exit();
}

try {
    // Vérifier si le véhicule a des missions
    $sqlCheck = "SELECT COUNT(*) FROM missions WHERE vehicule_id = :id";
    $stmtCheck = $pdo->prepare($sqlCheck);
    $stmtCheck->execute([':id' => $id]);
    $missions = $stmtCheck->fetchColumn();
    
    if ($missions > 0) {
        $_SESSION['flash_message'] = ['type' => 'danger', 'message' => 'Impossible de supprimer ce véhicule car il a des missions associées.'];
        header('Location: liste_vehicules.php');
        exit();
    }
    
    // Récupérer les infos avant suppression
    $sql = "SELECT immatriculation, photo FROM vehicules WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
    $vehicule = $stmt->fetch();
    
    if ($vehicule) {
        // Supprimer la photo
        if (!empty($vehicule['photo']) && file_exists(CHEMIN_PHOTOS_VEHICULES . $vehicule['photo'])) {
            unlink(CHEMIN_PHOTOS_VEHICULES . $vehicule['photo']);
        }
        
        // Supprimer le véhicule
        $sql = "DELETE FROM vehicules WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        
        // Journaliser
        if (function_exists('journaliserAction')) {
            journaliserAction($_SESSION['utilisateur']['id'], "Suppression véhicule: " . $vehicule['immatriculation'], 'vehicules', $id);
        }
        
        $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'Véhicule supprimé avec succès.'];
    } else {
        $_SESSION['flash_message'] = ['type' => 'danger', 'message' => 'Véhicule introuvable.'];
    }
} catch (PDOException $e) {
    $_SESSION['flash_message'] = ['type' => 'danger', 'message' => 'Erreur lors de la suppression: ' . $e->getMessage()];
}

header('Location: liste_vehicules.php');
exit();
?>