<?php
/**
 * Ajout d'une assurance
 */

require_once __DIR__ . '/../../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];
require_once __DIR__ . '/../../inclusion/en_tete.php';

$page_title = "Ajouter une assurance";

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
    $compagnie = nettoyerString($_POST['compagnie'] ?? '');
    $numero_police = nettoyerString($_POST['numero_police'] ?? '');
    $type_assurance = nettoyerString($_POST['type_assurance'] ?? '');
    $date_debut = $_POST['date_debut'] ?? '';
    $date_fin = $_POST['date_fin'] ?? '';
    $prime_annuelle = (float)($_POST['prime_annuelle'] ?? 0);
    
    // Validation
    if ($vehicule_id <= 0 || empty($compagnie) || empty($numero_police) || empty($type_assurance) || empty($date_debut) || empty($date_fin) || $prime_annuelle <= 0) {
        $erreur = 'Veuillez remplir tous les champs obligatoires.';
    } elseif (strtotime($date_fin) <= strtotime($date_debut)) {
        $erreur = 'La date de fin doit être postérieure à la date de début.';
    } else {
        try {
            // Vérifier si le numéro de police existe déjà
            $sqlCheck = "SELECT COUNT(*) FROM assurances WHERE numero_police = :police";
            $stmtCheck = $pdo->prepare($sqlCheck);
            $stmtCheck->execute([':police' => $numero_police]);
            if ($stmtCheck->fetchColumn() > 0) {
                $erreur = 'Ce numéro de police est déjà enregistré.';
            } else {
                // Gérer le scan
                $scan_fichier = null;
                if (isset($_FILES['scan_fichier']) && $_FILES['scan_fichier']['error'] === UPLOAD_ERR_OK) {
                    $upload = telechargerFichier($_FILES['scan_fichier'], CHEMIN_UPLOADS . 'scans_assurances/', ['pdf', 'jpg', 'jpeg', 'png']);
                    if ($upload['succes']) {
                        $scan_fichier = $upload['nom_fichier'];
                    }
                }
                
                // Insérer
                $sql = "INSERT INTO assurances (vehicule_id, compagnie, numero_police, type_assurance, date_debut, date_fin, prime_annuelle, scan_fichier) 
                        VALUES (:vehicule_id, :compagnie, :police, :type, :debut, :fin, :prime, :scan)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':vehicule_id' => $vehicule_id,
                    ':compagnie' => $compagnie,
                    ':police' => $numero_police,
                    ':type' => $type_assurance,
                    ':debut' => $date_debut,
                    ':fin' => $date_fin,
                    ':prime' => $prime_annuelle,
                    ':scan' => $scan_fichier
                ]);
                
                // Journaliser
                journaliserAction($_SESSION['utilisateur']['id'], "Ajout assurance: $compagnie - $numero_police", 'assurances', $pdo->lastInsertId());
                
                $success = "Assurance ajoutée avec succès.";
                $redirect = true;
            }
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
                    <h4><i class="fas fa-plus-circle"></i> Ajouter une assurance</h4>
                    <a href="liste_assurances.php" class="btn btn-secondary">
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
                        <script>setTimeout(function(){ window.location.href = "liste_assurances.php"; }, 2000);</script>
                        <?php endif; ?>
                    <?php else: ?>
                    
                    <form method="POST" action="" enctype="multipart/form-data">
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
                                    <label>Compagnie d'assurance *</label>
                                    <input type="text" name="compagnie" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Numéro de police *</label>
                                    <input type="text" name="numero_police" class="form-control" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Type d'assurance *</label>
                            <select name="type_assurance" class="form-control" required>
                                <option value="">Sélectionner</option>
                                <option value="Tous risques">Tous risques</option>
                                <option value="Tiers">Tiers</option>
                                <option value="Responsabilité civile">Responsabilité civile</option>
                                <option value="Vol et incendie">Vol et incendie</option>
                            </select>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Date de début *</label>
                                    <input type="date" name="date_debut" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Date de fin *</label>
                                    <input type="date" name="date_fin" class="form-control" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Prime annuelle (FCFA) *</label>
                                    <input type="number" step="1000" name="prime_annuelle" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Scan contrat (PDF)</label>
                                    <input type="file" name="scan_fichier" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                                </div>
                            </div>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> Les alertes d'expiration seront envoyées 30 jours avant la date de fin.
                        </div>
                        
                        <div class="form-group text-center">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Enregistrer
                            </button>
                            <a href="liste_assurances.php" class="btn btn-secondary">Annuler</a>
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