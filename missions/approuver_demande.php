<?php
/**
 * Approbation d'une demande de mission par un gestionnaire
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];
require_once __DIR__ . '/../inclusion/en_tete.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($id <= 0 || !in_array($action, ['approuver', 'rejeter'])) {
    header('Location: liste_missions.php');
    exit();
}

try {
    // Récupérer la mission
    $sql = "SELECT m.*, v.immatriculation, c.nom, c.prenom, c.email 
            FROM missions m
            LEFT JOIN vehicules v ON m.vehicule_id = v.id
            LEFT JOIN conducteurs c ON m.conducteur_id = c.id
            WHERE m.id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
    $mission = $stmt->fetch();
    
    if (!$mission) {
        header('Location: liste_missions.php');
        exit();
    }
    
    if ($action == 'approuver') {
        // Mettre à jour le statut de la mission
        $sqlUpdate = "UPDATE missions SET statut = 'planifiee', autorisation_donnee_par = :admin_id WHERE id = :id";
        $stmtUpdate = $pdo->prepare($sqlUpdate);
        $stmtUpdate->execute([
            ':admin_id' => $_SESSION['utilisateur']['id'],
            ':id' => $id
        ]);
        
        // Mettre à jour le statut du véhicule
        $sqlVehicle = "UPDATE vehicules SET statut = 'en mission' WHERE id = :id";
        $stmtVehicle = $pdo->prepare($sqlVehicle);
        $stmtVehicle->execute([':id' => $mission['vehicule_id']]);
        
        $message = "Mission approuvée avec succès.";
        
        // Envoyer une notification au conducteur (optionnel)
        // TODO: Implémenter l'envoi d'email
        
    } else {
        // Rejeter la mission
        $sqlUpdate = "UPDATE missions SET statut = 'annulee', autorisation_donnee_par = :admin_id WHERE id = :id";
        $stmtUpdate = $pdo->prepare($sqlUpdate);
        $stmtUpdate->execute([
            ':admin_id' => $_SESSION['utilisateur']['id'],
            ':id' => $id
        ]);
        
        $message = "Mission rejetée.";
    }
    
    // Journaliser
    journaliserAction($_SESSION['utilisateur']['id'], "$action mission #$id", 'missions', $id);
    
    $_SESSION['flash_message'] = ['type' => 'success', 'message' => $message];
    
} catch (PDOException $e) {
    $_SESSION['flash_message'] = ['type' => 'danger', 'message' => 'Erreur lors du traitement de la demande.'];
}

header('Location: liste_missions.php');
exit();
?>