<?php
/**
 * Suppression d'un utilisateur
 */

require_once __DIR__ . '/../../inclusion/controle_acces.php';
$roles_requis = ROLE_ADMINISTRATEUR;

// Démarrer la session si nécessaire
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// S'assurer que $pdo est accessible
global $pdo;
if (!isset($pdo)) {
    require_once __DIR__ . '/../../configuration/base_donnees.php';
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Vérifier que l'utilisateur ne se supprime pas lui-même
if ($id <= 0 || (isset($_SESSION['utilisateur']['id']) && $id == $_SESSION['utilisateur']['id'])) {
    header('Location: liste_utilisateurs.php');
    exit();
}

try {
    // Récupérer les infos avant suppression
    $sql = "SELECT email, photo_profil FROM utilisateurs WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
    $utilisateur = $stmt->fetch();
    
    if ($utilisateur) {
        // Supprimer la photo de profil
        if (!empty($utilisateur['photo_profil']) && file_exists(CHEMIN_PHOTOS_PROFIL . $utilisateur['photo_profil'])) {
            unlink(CHEMIN_PHOTOS_PROFIL . $utilisateur['photo_profil']);
        }
        
        // Supprimer l'utilisateur
        $sql = "DELETE FROM utilisateurs WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        
        // Journaliser
        if (function_exists('journaliserAction') && isset($_SESSION['utilisateur']['id'])) {
            journaliserAction($_SESSION['utilisateur']['id'], "Suppression utilisateur: " . $utilisateur['email'], 'utilisateurs', $id);
        }
        
        $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'Utilisateur supprimé avec succès.'];
    } else {
        $_SESSION['flash_message'] = ['type' => 'danger', 'message' => 'Utilisateur introuvable.'];
    }
} catch (PDOException $e) {
    $_SESSION['flash_message'] = ['type' => 'danger', 'message' => 'Erreur lors de la suppression: ' . $e->getMessage()];
}

header('Location: liste_utilisateurs.php');
exit();
?>