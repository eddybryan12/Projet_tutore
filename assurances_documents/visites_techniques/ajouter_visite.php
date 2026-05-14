<?php
/**
 * Ajout d'une visite technique
 */

require_once __DIR__ . '/../../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];
require_once __DIR__ . '/../../inclusion/en_tete.php';

$page_title = "Ajouter une visite technique";

$erreur = '';
$success = '';
$redirect = false;

// Récupérer les véhicules
try {
    $stmtVehicules = $pdo->query("SELECT id, immatriculation, marque, modele FROM vehicules ORDER BY immatriculation");
    $vehicules = $stmtVehicules->fetchAll();
} catch (PDOException $e) {
    $vehicules = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vehicule_id = (int)($_POST['vehicule_id'] ?? 0);
    $date_visite = $_POST['date_visite'] ?? '';
    $date_validite = $_POST['date_validite'] ?? '';
    $cout = (float)($_POST['cout'] ?? 0);
    $centre_agre = nettoyerString($_POST['centre_agre'] ?? '');
    
    // Validation
    if ($vehicule_id <= 0 || empty($date_visite) || empty($date_validite) || $cout <= 0) {
        $erreur = 'Veuillez remplir tous les champs obligatoires.';
    } elseif (strtotime($date_validite) <= strtotime($date_visite)) {
        $erreur = 'La date de validité doit être postérieure à la date de visite.';
    } else {
        try {
            // Insérer
            $sql = "INSERT INTO visites_techniques (vehicule_id, date_visite, date_validite, cout, centre_agre) 
                    VALUES (:vehicule_id, :date_visite, :date_validite, :cout, :centre)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':vehicule_id' => $vehicule_id,
                ':date_visite' => $date_visite,
                ':date_validite' => $date_validite,
                ':cout' => $cout,
                ':centre' => $centre_agre ?: null
            ]);
            
            // Journaliser
            journaliserAction($_SESSION['utilisateur']['id'], "Ajout visite technique", 'visites_techniques', $pdo->lastInsertId());
            
            $success = "Visite technique ajoutée avec succès.";
            $redirect = true;
            
        } catch (PDOException $e) {
            $erreur = "Erreur lors de l'ajout.";
        }
    }
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-plus-circle"></i> Ajouter une visite technique</h4>
                    <a href="liste_visites.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Retour
                    </a>
                </div>
                <div class="card-body">
                    <?php if ($erreur): ?>
                        <div class="alert alert-danger"><?php echo $erreur; ?></div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php if ($redirect): ?>
                        <script>setTimeout(function(){ window.location.href = "liste_visites.php"; }, 2000);</script>
                        <?php endif; ?>
                    <?php else: ?>
                    
                    <form method="POST" action="">
                        <div class="form-group">
                            <label>Véhicule *</label>
                            <select name="vehicule_id" class="form-control" required>
                                <option value="">Sélectionner un véhicule</option>
                                <?php foreach ($vehicules as $vehicule): ?>
                                <option value="<?php echo $vehicule['id']; ?>">
                                    <?php echo htmlspecialchars($vehicule['immatriculation'] . ' - ' . $vehicule['marque'] . ' ' . $vehicule['modele']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Date de la visite *</label>
                                    <input type="date" name="date_visite" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Date de validité *</label>
                                    <input type="date" name="date_validite" class="form-control" required>
                                    <small class="text-muted">Généralement 1 an après la date de visite</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Coût (FCFA) *</label>
                                    <input type="number" step="500" name="cout" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Centre agréé</label>
                                    <input type="text" name="centre_agre" class="form-control">
                                </div>
                            </div>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> Une alerte sera générée 30 jours avant la date d'expiration.
                        </div>
                        
                        <div class="form-group text-center">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Enregistrer
                            </button>
                            <a href="liste_visites.php" class="btn btn-secondary">Annuler</a>
                        </div>
                    </form>
                    
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../../inclusion/pied_page.php';
?>