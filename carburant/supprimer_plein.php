<?php
/**
 * Suppression d'un plein de carburant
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
    header('Location: liste_pleins.php');
    exit();
}

try {
    // Récupérer le reçu avant suppression
    $sql = "SELECT recu_fichier FROM carburant_pleins WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
    $plein = $stmt->fetch();
    
    if ($plein) {
        // Supprimer le reçu
        if (!empty($plein['recu_fichier']) && file_exists(CHEMIN_UPLOADS . 'recus_carburant/' . $plein['recu_fichier'])) {
            unlink(CHEMIN_UPLOADS . 'recus_carburant/' . $plein['recu_fichier']);
        }
        
        // Supprimer le plein
        $sql = "DELETE FROM carburant_pleins WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        
        // Journaliser
        if (function_exists('journaliserAction')) {
            journaliserAction($_SESSION['utilisateur']['id'], "Suppression plein carburant #$id", 'carburant_pleins', $id);
        }
        
        $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'Plein supprimé avec succès.'];
    } else {
        $_SESSION['flash_message'] = ['type' => 'danger', 'message' => 'Plein introuvable.'];
    }
} catch (PDOException $e) {
    $_SESSION['flash_message'] = ['type' => 'danger', 'message' => 'Erreur lors de la suppression: ' . $e->getMessage()];
}

header('Location: liste_pleins.php');
exit();
?>