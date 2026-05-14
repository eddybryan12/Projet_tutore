<?php
/**
 * Activation/Désactivation d'un utilisateur
 */

require_once __DIR__ . '/../../inclusion/controle_acces.php';
$roles_requis = ROLE_ADMINISTRATEUR;

// S'assurer que $pdo est accessible
global $pdo;
if (!isset($pdo)) {
    require_once __DIR__ . '/../../configuration/base_donnees.php';
}

// Démarrer la session si nécessaire
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$activer = isset($_GET['activer']) ? true : false;

if ($id <= 0) {
    header('Location: liste_utilisateurs.php');
    exit();
}

// Vérifier que l'utilisateur ne se désactive pas lui-même
$current_user_id = isset($_SESSION['utilisateur']['id']) ? $_SESSION['utilisateur']['id'] : 0;
if ($id == $current_user_id) {
    $_SESSION['flash_message'] = ['type' => 'danger', 'message' => 'Vous ne pouvez pas désactiver votre propre compte.'];
    header('Location: liste_utilisateurs.php');
    exit();
}

try {
    if ($activer) {
        $sql = "UPDATE utilisateurs SET actif = 1 WHERE id = :id";
        $action = "Activation utilisateur";
        $message = "Utilisateur activé avec succès.";
    } else {
        $sql = "UPDATE utilisateurs SET actif = 0 WHERE id = :id";
        $action = "Désactivation utilisateur";
        $message = "Utilisateur désactivé avec succès.";
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
    
    // Récupérer l'email
    $stmt2 = $pdo->prepare("SELECT email FROM utilisateurs WHERE id = :id");
    $stmt2->execute([':id' => $id]);
    $utilisateur = $stmt2->fetch();
    
    // Journaliser
    if (function_exists('journaliserAction') && isset($_SESSION['utilisateur']['id'])) {
        journaliserAction($_SESSION['utilisateur']['id'], "$action: " . ($utilisateur['email'] ?? $id), 'utilisateurs', $id);
    }
    
    $_SESSION['flash_message'] = ['type' => 'success', 'message' => $message];
    
} catch (PDOException $e) {
    $_SESSION['flash_message'] = ['type' => 'danger', 'message' => 'Erreur lors de la modification: ' . $e->getMessage()];
}

header('Location: liste_utilisateurs.php');
exit();
?>