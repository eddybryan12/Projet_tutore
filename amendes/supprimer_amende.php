<?php
/**
 * Suppression d'une amende
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: liste_amendes.php');
    exit();
}

try {
    // Récupérer le justificatif avant suppression
    $sql = "SELECT justificatif FROM amendes WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
    $amende = $stmt->fetch();
    
    if ($amende) {
        // Supprimer le justificatif
        if ($amende['justificatif'] && file_exists(CHEMIN_UPLOADS . 'justificatifs_amendes/' . $amende['justificatif'])) {
            unlink(CHEMIN_UPLOADS . 'justificatifs_amendes/' . $amende['justificatif']);
        }
        
        // Supprimer l'amende
        $sql = "DELETE FROM amendes WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        
        // Journaliser
        journaliserAction($_SESSION['utilisateur']['id'], "Suppression amende #$id", 'amendes', $id);
        
        $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'Amende supprimée avec succès.'];
    } else {
        $_SESSION['flash_message'] = ['type' => 'danger', 'message' => 'Amende introuvable.'];
    }
} catch (PDOException $e) {
    $_SESSION['flash_message'] = ['type' => 'danger', 'message' => 'Erreur lors de la suppression.'];
}

header('Location: liste_amendes.php');
exit();
?>