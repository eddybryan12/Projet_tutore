<?php
/**
 * Modification d'une assurance
 */

require_once __DIR__ . '/../../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];
require_once __DIR__ . '/../../inclusion/en_tete.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: liste_assurances.php');
    exit();
}

// Récupérer l'assurance
try {
    $sql = "SELECT * FROM assurances WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
    $assurance = $stmt->fetch();
    
    if (!$assurance) {
        header('Location: liste_assurances.php');
        exit();
    }
    
    // Récupérer les véhicules
    $stmtVehicules = $pdo->query("SELECT id, immatriculation, marque, modele FROM vehicules ORDER BY immatriculation");
    $vehicules = $stmtVehicules->fetchAll();
    
} catch (PDOException $e) {
    header('Location: liste_assurances.php');
    exit();
}

$erreur = '';
$success = '';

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
            // Vérifier si le numéro de police existe déjà (pour un autre)
            $sqlCheck = "SELECT COUNT(*) FROM assurances WHERE numero_police = :police AND id != :id";
            $stmtCheck = $pdo->prepare($sqlCheck);
            $stmtCheck->execute([':police' => $numero_police, ':id' => $id]);
            if ($stmtCheck->fetchColumn() > 0) {
                $erreur = 'Ce numéro de police est déjà enregistré.';
            } else {
                // Gérer le scan
                $scan_fichier = $assurance['scan_fichier'];
                if (isset($_FILES['scan_fichier']) && $_FILES['scan_fichier']['error'] === UPLOAD_ERR_OK) {
                    $upload = telechargerFichier($_FILES['scan_fichier'], CHEMIN_UPLOADS . 'scans_assurances/', ['pdf', 'jpg', 'jpeg', 'png']);
                    if ($upload['succes']) {
                        if ($scan_fichier && file_exists(CHEMIN_UPLOADS . 'scans_assurances/' . $scan_fichier)) {
                            unlink(CHEMIN_UPLOADS . 'scans_assurances/' . $scan_fichier);
                        }
                        $scan_fichier = $upload['nom_fichier'];
                    }
                }
                
                // Mettre à jour
                $sql = "UPDATE assurances SET 
                        vehicule_id = :vehicule_id,
                        compagnie = :compagnie,
                        numero_police = :police,
                        type_assurance = :type,
                        date_debut = :debut,
                        date_fin = :fin,
                        prime_annuelle = :prime,
                        scan_fichier = :scan
                        WHERE id = :id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':vehicule_id' => $vehicule_id,
                    ':compagnie' => $compagnie,
                    ':police' => $numero_police,
                    ':type' => $type_assurance,
                    ':debut' => $date_debut,
                    ':fin' => $date_fin,
                    ':prime' => $prime_annuelle,
                    ':scan' => $scan_fichier,
                    ':id' => $id
                ]);
                
                // Journaliser
                journaliserAction($_SESSION['utilisateur']['id'], "Modification assurance #$id", 'assurances', $id);
                
                $success = "Assurance modifiée avec succès.";
            }
        } catch (PDOException $e) {
            $erreur = "Erreur lors de la modification.";
        }
    }
}

$page_title = "Modifier l'assurance";
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-edit"></i> Modifier l'assurance</h4>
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
                    <?php endif; ?>
                    
                    <form method="POST" action="" enctype="multipart/form-data">
                        <div class="form-group">
                            <label>Véhicule *</label>
                            <select name="vehicule_id" class="form-control" required>
                                <option value="">Sélectionner un véhicule</option>
                                <?php foreach ($vehicules as $vehicule): ?>
                                <option value="<?php echo $vehicule['id']; ?>" <?php echo $assurance['vehicule_id'] == $vehicule['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($vehicule['immatriculation'] . ' - ' . $vehicule['marque'] . ' ' . $vehicule['modele']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Compagnie d'assurance *</label>
                                    <input type="text" name="compagnie" class="form-control" required value="<?php echo htmlspecialchars($assurance['compagnie']); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Numéro de police *</label>
                                    <input type="text" name="numero_police" class="form-control" required value="<?php echo htmlspecialchars($assurance['numero_police']); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Type d'assurance *</label>
                            <select name="type_assurance" class="form-control" required>
                                <option value="Tous risques" <?php echo $assurance['type_assurance'] == 'Tous risques' ? 'selected' : ''; ?>>Tous risques</option>
                                <option value="Tiers" <?php echo $assurance['type_assurance'] == 'Tiers' ? 'selected' : ''; ?>>Tiers</option>
                                <option value="Responsabilité civile" <?php echo $assurance['type_assurance'] == 'Responsabilité civile' ? 'selected' : ''; ?>>Responsabilité civile</option>
                                <option value="Vol et incendie" <?php echo $assurance['type_assurance'] == 'Vol et incendie' ? 'selected' : ''; ?>>Vol et incendie</option>
                            </select>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Date de début *</label>
                                    <input type="date" name="date_debut" class="form-control" required value="<?php echo $assurance['date_debut']; ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Date de fin *</label>
                                    <input type="date" name="date_fin" class="form-control" required value="<?php echo $assurance['date_fin']; ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Prime annuelle (FCFA) *</label>
                                    <input type="number" step="1000" name="prime_annuelle" class="form-control" required value="<?php echo $assurance['prime_annuelle']; ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Scan actuel</label>
                                    <?php if ($assurance['scan_fichier']): ?>
                                        <div class="mb-2">
                                            <a href="<?php echo URL_BASE; ?>ressources/uploads/scans_assurances/<?php echo $assurance['scan_fichier']; ?>" target="_blank" class="btn btn-sm btn-success">
                                                <i class="fas fa-file-pdf"></i> Voir le scan actuel
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                    <input type="file" name="scan_fichier" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group text-center">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Enregistrer
                            </button>
                            <a href="liste_assurances.php" class="btn btn-secondary">Annuler</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../../inclusion/pied_page.php';
?>