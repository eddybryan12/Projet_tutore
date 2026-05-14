<?php
/**
 * Suppression d'un conducteur
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];

// Inclure directement les fichiers nécessaires
require_once __DIR__ . '/../configuration/base_donnees.php';
require_once __DIR__ . '/../configuration/session.php';
require_once __DIR__ . '/../configuration/constantes.php';
require_once __DIR__ . '/../configuration/fonctions.php';

// Vérifier les droits d'accès
if (!estConnecte()) {
    header('Location: ' . URL_BASE . 'authentification/connexion.php');
    exit();
}

$role = $_SESSION['utilisateur']['role'];
if (!in_array($role, [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE])) {
    header('Location: ' . URL_BASE . 'index.php');
    exit();
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    $_SESSION['flash_message'] = ['type' => 'danger', 'message' => 'ID du conducteur invalide.'];
    header('Location: liste_conducteurs.php');
    exit();
}

try {
    // Vérifier si le conducteur a des missions
    $sqlCheck = "SELECT COUNT(*) FROM missions WHERE conducteur_id = :id";
    $stmtCheck = $pdo->prepare($sqlCheck);
    $stmtCheck->execute([':id' => $id]);
    $missions = $stmtCheck->fetchColumn();
    
    if ($missions > 0) {
        $_SESSION['flash_message'] = ['type' => 'danger', 'message' => 'Impossible de supprimer ce conducteur car il a des missions associées (' . $missions . ' mission(s)).'];
        header('Location: liste_conducteurs.php');
        exit();
    }
    
    // Récupérer les infos avant suppression
    $sql = "SELECT nom, prenom FROM conducteurs WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
    $conducteur = $stmt->fetch();
    
    if ($conducteur) {
        // Supprimer le conducteur
        $sql = "DELETE FROM conducteurs WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        
        // Journaliser
        try {
            $sqlLog = "INSERT INTO logs_systeme (utilisateur_id, action, table_concernee, enregistrement_id, date_action) 
                       VALUES (:user_id, :action, 'conducteurs', :id, NOW())";
            $stmtLog = $pdo->prepare($sqlLog);
            $stmtLog->execute([
                ':user_id' => $_SESSION['utilisateur']['id'],
                ':action' => "Suppression conducteur: " . $conducteur['prenom'] . ' ' . $conducteur['nom'],
                ':id' => $id
            ]);
        } catch (Exception $e) {
            // Ignorer l'erreur de log
        }
        
        $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'Conducteur supprimé avec succès.'];
    } else {
        $_SESSION['flash_message'] = ['type' => 'danger', 'message' => 'Conducteur introuvable.'];
    }
} catch (PDOException $e) {
    $_SESSION['flash_message'] = ['type' => 'danger', 'message' => 'Erreur lors de la suppression: ' . $e->getMessage()];
}

header('Location: liste_conducteurs.php');
exit();
?>