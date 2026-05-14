<?php
/**
 * Ajout d'une maintenance curative (panne, pièces, coût, garage)
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];
require_once __DIR__ . '/../inclusion/en_tete.php';

$page_title = "Ajouter une maintenance curative";

$erreur = '';
$success = '';
$redirect = false;

// Récupérer les véhicules
try {
    $stmtVehicules = $pdo->query("SELECT id, immatriculation, marque, modele, kilometrage_actuel FROM vehicules ORDER BY immatriculation");
    $vehicules = $stmtVehicules->fetchAll();
} catch (PDOException $e) {
    $vehicules = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vehicule_id = (int)($_POST['vehicule_id'] ?? 0);
    $titre = nettoyerString($_POST['titre'] ?? '');
    $description = nettoyerString($_POST['description'] ?? '');
    $date_maintenance = $_POST['date_maintenance'] ?? '';
    $kilometrage = (int)($_POST['kilometrage'] ?? 0);
    $cout = (float)($_POST['cout'] ?? 0);
    $garage = nettoyerString($_POST['garage'] ?? '');
    
    // Validation
    if ($vehicule_id <= 0 || empty($titre) || empty($date_maintenance) || $kilometrage <= 0 || $cout <= 0) {
        $erreur = 'Veuillez remplir tous les champs obligatoires.';
    } else {
        try {
            // Gérer la facture
            $facture_fichier = null;
            if (isset($_FILES['facture_fichier']) && $_FILES['facture_fichier']['error'] === UPLOAD_ERR_OK) {
                $upload = telechargerFichier($_FILES['facture_fichier'], CHEMIN_UPLOADS . 'factures_maintenances/', ['pdf', 'jpg', 'jpeg', 'png']);
                if ($upload['succes']) {
                    $facture_fichier = $upload['nom_fichier'];
                }
            }
            
            // Insérer la maintenance
            $sql = "INSERT INTO maintenances (vehicule_id, type, titre, description, date_maintenance, kilometrage, cout, garage, facture_fichier) 
                    VALUES (:vehicule_id, 'curative', :titre, :description, :date_maintenance, :kilometrage, :cout, :garage, :facture)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':vehicule_id' => $vehicule_id,
                ':titre' => $titre,
                ':description' => $description,
                ':date_maintenance' => $date_maintenance,
                ':kilometrage' => $kilometrage,
                ':cout' => $cout,
                ':garage' => $garage ?: null,
                ':facture' => $facture_fichier
            ]);
            
            // Journaliser
            journaliserAction($_SESSION['utilisateur']['id'], "Ajout maintenance curative: $titre", 'maintenances', $pdo->lastInsertId());
            
            $success = "Maintenance curative ajoutée avec succès.";
            $redirect = true;
            
        } catch (PDOException $e) {
            $erreur = "Erreur lors de l'ajout de la maintenance.";
        }
    }
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-tools"></i> Maintenance curative</h4>
                    <a href="liste_maintenances.php" class="btn btn-secondary">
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
                        <script>setTimeout(function(){ window.location.href = "liste_maintenances.php"; }, 2000);</script>
                        <?php endif; ?>
                    <?php else: ?>
                    
                    <form method="POST" action="" enctype="multipart/form-data">
                        <div class="form-group">
                            <label>Véhicule *</label>
                            <select name="vehicule_id" id="vehicule_id" class="form-control" required>
                                <option value="">Sélectionner un véhicule</option>
                                <?php foreach ($vehicules as $vehicule): ?>
                                <option value="<?php echo $vehicule['id']; ?>" data-km="<?php echo $vehicule['kilometrage_actuel']; ?>">
                                    <?php echo htmlspecialchars($vehicule['immatriculation'] . ' - ' . $vehicule['marque'] . ' ' . $vehicule['modele']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Titre / Type de panne *</label>
                            <input type="text" name="titre" class="form-control" required placeholder="Ex: Panne moteur, Fuite d'huile, Problème électrique...">
                        </div>
                        
                        <div class="form-group">
                            <label>Description détaillée</label>
                            <textarea name="description" class="form-control" rows="3" placeholder="Décrivez la panne et les réparations effectuées..."></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Date de maintenance *</label>
                                    <input type="date" name="date_maintenance" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Kilométrage *</label>
                                    <input type="number" name="kilometrage" id="kilometrage" class="form-control" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Coût total (FCFA) *</label>
                                    <input type="number" step="100" name="cout" class="form-control" required placeholder="Coût des réparations + pièces">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Garage / Prestataire</label>
                                    <input type="text" name="garage" class="form-control">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Facture (PDF, image)</label>
                            <input type="file" name="facture_fichier" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                            <small class="text-muted">Joindre la facture ou le devis</small>
                        </div>
                        
                        <div class="alert alert-warning">
                            <i class="fas fa-info-circle"></i>
                            Pour une maintenance curative, pensez à joindre la facture pour justifier les coûts.
                        </div>
                        
                        <div class="form-group text-center">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Enregistrer
                            </button>
                            <a href="liste_maintenances.php" class="btn btn-secondary">Annuler</a>
                        </div>
                    </form>
                    
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('vehicule_id')?.addEventListener('change', function() {
    var selectedOption = this.options[this.selectedIndex];
    var km = selectedOption.getAttribute('data-km');
    if (km) {
        document.getElementById('kilometrage').value = km;
    }
});
</script>

<?php
require_once __DIR__ . '/../inclusion/pied_page.php';
?>