<?php
/**
 * Mise à jour de l'état du véhicule par le conducteur
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = ROLE_CONDUCTEUR;
require_once __DIR__ . '/../inclusion/en_tete.php';

$page_title = "Mettre à jour l'état du véhicule";

$mission_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$erreur = '';
$success = '';

// Récupérer la mission et le véhicule
try {
    $sql = "SELECT m.*, v.immatriculation, v.marque, v.modele, v.kilometrage_actuel 
            FROM missions m
            JOIN vehicules v ON m.vehicule_id = v.id
            WHERE m.id = :id AND m.conducteur_id = (SELECT id FROM conducteurs WHERE utilisateur_id = :user_id)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':id' => $mission_id,
        ':user_id' => $_SESSION['utilisateur']['id']
    ]);
    $mission = $stmt->fetch();
    
    if (!$mission) {
        header('Location: mes_missions.php');
        exit();
    }
} catch (PDOException $e) {
    header('Location: mes_missions.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kilometrage_actuel = (int)($_POST['kilometrage_actuel'] ?? 0);
    $etat_vehicule = nettoyerString($_POST['etat_vehicule'] ?? '');
    $remarques = nettoyerString($_POST['remarques'] ?? '');
    
    if ($kilometrage_actuel <= 0) {
        $erreur = 'Veuillez saisir le kilométrage actuel.';
    } elseif ($kilometrage_actuel < $mission['kilometrage_depart']) {
        $erreur = 'Le kilométrage ne peut pas être inférieur au kilométrage de départ.';
    } else {
        try {
            // Mettre à jour le kilométrage du véhicule
            $sqlUpdate = "UPDATE vehicules SET kilometrage_actuel = :km WHERE id = :id";
            $stmt = $pdo->prepare($sqlUpdate);
            $stmt->execute([':km' => $kilometrage_actuel, ':id' => $mission['vehicule_id']]);
            
            // Journaliser la mise à jour
            journaliserAction($_SESSION['utilisateur']['id'], "Mise à jour état véhicule: " . $mission['immatriculation'], 'vehicules', $mission['vehicule_id']);
            
            $success = "État du véhicule mis à jour avec succès.";
            
            // Mettre à jour la mission si nécessaire
            if ($mission['statut'] == 'en cours' && $kilometrage_actuel > $mission['kilometrage_depart']) {
                // Option: proposer de clôturer la mission
                $success .= " <a href='../missions/cloturer_mission.php?id=$mission_id'>Clôturer la mission</a>";
            }
            
        } catch (PDOException $e) {
            $erreur = "Erreur lors de la mise à jour.";
        }
    }
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-car"></i> Mettre à jour l'état du véhicule</h4>
                    <a href="mes_missions.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Retour
                    </a>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <strong>Mission #<?php echo $mission_id; ?></strong><br>
                        Véhicule: <?php echo htmlspecialchars($mission['immatriculation'] . ' - ' . $mission['marque'] . ' ' . $mission['modele']); ?><br>
                        Destination: <?php echo htmlspecialchars($mission['destination']); ?><br>
                        Km départ: <?php echo number_format($mission['kilometrage_depart'], 0, ',', ' '); ?> km
                    </div>
                    
                    <?php if ($erreur): ?>
                        <div class="alert alert-danger"><?php echo $erreur; ?></div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                    <?php else: ?>
                    
                    <form method="POST" action="">
                        <div class="form-group">
                            <label>Kilométrage actuel *</label>
                            <input type="number" name="kilometrage_actuel" class="form-control" required value="<?php echo $mission['kilometrage_actuel'] ?? $mission['kilometrage_depart']; ?>">
                            <small class="text-muted">Saisissez le kilométrage affiché au compteur</small>
                        </div>
                        
                        <div class="form-group">
                            <label>État général du véhicule</label>
                            <select name="etat_vehicule" class="form-control">
                                <option value="bon">Bon état</option>
                                <option value="correct">État correct</option>
                                <option value="necessite_attention">Nécessite une attention</option>
                                <option value="probleme">Problème détecté</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Remarques éventuelles</label>
                            <textarea name="remarques" class="form-control" rows="3" placeholder="Problèmes constatés, besoins d'entretien..."></textarea>
                        </div>
                        
                        <div class="alert alert-warning">
                            <i class="fas fa-info-circle"></i> 
                            Cette mise à jour permet de suivre en temps réel le kilométrage de nos véhicules.
                        </div>
                        
                        <div class="form-group text-center">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Mettre à jour
                            </button>
                            <a href="mes_missions.php" class="btn btn-secondary">Annuler</a>
                        </div>
                    </form>
                    
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../inclusion/pied_page.php';
?>