<?php
/**
 * Ajout d'une mission
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];
require_once __DIR__ . '/../inclusion/en_tete.php';

$page_title = "Ajouter une mission";

$erreur = '';
$success = '';

// Récupérer les conducteurs et véhicules
try {
    $stmtConducteurs = $pdo->query("SELECT id, nom, prenom FROM conducteurs WHERE bloque = 0 ORDER BY nom, prenom");
    $conducteurs = $stmtConducteurs->fetchAll();
    
    $stmtVehicules = $pdo->query("SELECT id, immatriculation, marque, modele, kilometrage_actuel FROM vehicules WHERE statut = 'disponible' ORDER BY immatriculation");
    $vehicules = $stmtVehicules->fetchAll();
} catch (PDOException $e) {
    $conducteurs = [];
    $vehicules = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vehicule_id = (int)($_POST['vehicule_id'] ?? 0);
    $conducteur_id = (int)($_POST['conducteur_id'] ?? 0);
    $date_heure_depart = $_POST['date_heure_depart'] ?? '';
    $date_heure_retour_prevue = $_POST['date_heure_retour_prevue'] ?? '';
    $destination = nettoyerString($_POST['destination'] ?? '');
    $motif = nettoyerString($_POST['motif'] ?? '');
    $kilometrage_depart = (int)($_POST['kilometrage_depart'] ?? 0);
    
    // Validation
    if ($vehicule_id <= 0 || $conducteur_id <= 0 || empty($date_heure_depart) || empty($date_heure_retour_prevue) || empty($destination) || empty($motif) || $kilometrage_depart <= 0) {
        $erreur = 'Veuillez remplir tous les champs obligatoires.';
    } elseif (strtotime($date_heure_retour_prevue) <= strtotime($date_heure_depart)) {
        $erreur = 'La date de retour prévue doit être postérieure à la date de départ.';
    } else {
        try {
            // Vérifier la disponibilité du véhicule
            $sqlCheck = "SELECT COUNT(*) FROM missions 
                         WHERE vehicule_id = :vehicule_id 
                         AND statut IN ('planifiee', 'en cours')
                         AND ((date_heure_depart <= :retour_prevue AND date_heure_retour_prevue >= :depart))";
            $stmtCheck = $pdo->prepare($sqlCheck);
            $stmtCheck->execute([
                ':vehicule_id' => $vehicule_id,
                ':retour_prevue' => $date_heure_retour_prevue,
                ':depart' => $date_heure_depart
            ]);
            
            if ($stmtCheck->fetchColumn() > 0) {
                $erreur = 'Ce véhicule n\'est pas disponible sur cette période.';
            } else {
                // Créer la mission
                $sql = "INSERT INTO missions (vehicule_id, conducteur_id, date_heure_depart, date_heure_retour_prevue, destination, motif, kilometrage_depart, statut) 
                        VALUES (:vehicule_id, :conducteur_id, :depart, :retour_prevue, :destination, :motif, :km_depart, 'planifiee')";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':vehicule_id' => $vehicule_id,
                    ':conducteur_id' => $conducteur_id,
                    ':depart' => $date_heure_depart,
                    ':retour_prevue' => $date_heure_retour_prevue,
                    ':destination' => $destination,
                    ':motif' => $motif,
                    ':km_depart' => $kilometrage_depart
                ]);
                
                // Mettre à jour le statut du véhicule
                $sqlUpdate = "UPDATE vehicules SET statut = 'en mission' WHERE id = :id";
                $stmtUpdate = $pdo->prepare($sqlUpdate);
                $stmtUpdate->execute([':id' => $vehicule_id]);
                
                // Journaliser
                journaliserAction($_SESSION['utilisateur']['id'], "Ajout mission", 'missions', $pdo->lastInsertId());
                
                $success = "Mission ajoutée avec succès.";
                header("refresh:2;url=liste_missions.php");
            }
        } catch (PDOException $e) {
            $erreur = "Erreur lors de l'ajout de la mission.";
        }
    }
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-plus-circle"></i> Ajouter une mission</h4>
                    <a href="liste_missions.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Retour
                    </a>
                </div>
                <div class="card-body">
                    <?php if ($erreur): ?>
                        <div class="alert alert-danger"><?php echo $erreur; ?></div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                    <?php else: ?>
                    
                    <form method="POST" action="">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Véhicule *</label>
                                    <select name="vehicule_id" class="form-control" required>
                                        <option value="">Sélectionner un véhicule</option>
                                        <?php foreach ($vehicules as $vehicule): ?>
                                        <option value="<?php echo $vehicule['id']; ?>" data-km="<?php echo $vehicule['kilometrage_actuel']; ?>">
                                            <?php echo htmlspecialchars($vehicule['immatriculation'] . ' - ' . $vehicule['marque'] . ' ' . $vehicule['modele'] . ' (' . number_format($vehicule['kilometrage_actuel'], 0, ',', ' ') . ' km)'); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if (empty($vehicules)): ?>
                                    <small class="text-danger">Aucun véhicule disponible.</small>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Conducteur *</label>
                                    <select name="conducteur_id" class="form-control" required>
                                        <option value="">Sélectionner un conducteur</option>
                                        <?php foreach ($conducteurs as $conducteur): ?>
                                        <option value="<?php echo $conducteur['id']; ?>">
                                            <?php echo htmlspecialchars($conducteur['prenom'] . ' ' . $conducteur['nom']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if (empty($conducteurs)): ?>
                                    <small class="text-danger">Aucun conducteur disponible.</small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Date et heure de départ *</label>
                                    <input type="datetime-local" name="date_heure_depart" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Date et heure de retour prévue *</label>
                                    <input type="datetime-local" name="date_heure_retour_prevue" class="form-control" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Destination *</label>
                            <input type="text" name="destination" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Motif *</label>
                            <textarea name="motif" class="form-control" rows="3" required></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label>Kilométrage au départ *</label>
                            <input type="number" name="kilometrage_depart" id="kilometrage_depart" class="form-control" required>
                            <small class="text-muted">Le kilométrage sera automatiquement suggéré à la sélection du véhicule</small>
                        </div>
                        
                        <div class="form-group text-center">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Enregistrer
                            </button>
                            <a href="liste_missions.php" class="btn btn-secondary">Annuler</a>
                        </div>
                    </form>
                    
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Auto-fill kilométrage lors de la sélection du véhicule
document.querySelector('select[name="vehicule_id"]').addEventListener('change', function() {
    var selectedOption = this.options[this.selectedIndex];
    var km = selectedOption.getAttribute('data-km');
    if (km) {
        document.getElementById('kilometrage_depart').value = km;
    }
});
</script>

<?php
require_once __DIR__ . '/../inclusion/pied_page.php';
?>