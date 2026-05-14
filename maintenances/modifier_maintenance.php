<?php
/**
 * Modification d'une maintenance
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];
require_once __DIR__ . '/../inclusion/en_tete.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: liste_maintenances.php');
    exit();
}

// Récupérer la maintenance
try {
    $sql = "SELECT m.*, v.immatriculation 
            FROM maintenances m
            LEFT JOIN vehicules v ON m.vehicule_id = v.id
            WHERE m.id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
    $maintenance = $stmt->fetch();
    
    if (!$maintenance) {
        header('Location: liste_maintenances.php');
        exit();
    }
    
    // Récupérer les véhicules
    $stmtVehicules = $pdo->query("SELECT id, immatriculation, marque, modele FROM vehicules ORDER BY immatriculation");
    $vehicules = $stmtVehicules->fetchAll();
    
} catch (PDOException $e) {
    header('Location: liste_maintenances.php');
    exit();
}

$erreur = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vehicule_id = (int)($_POST['vehicule_id'] ?? 0);
    $type = nettoyerString($_POST['type'] ?? '');
    $titre = nettoyerString($_POST['titre'] ?? '');
    $description = nettoyerString($_POST['description'] ?? '');
    $date_maintenance = $_POST['date_maintenance'] ?? '';
    $kilometrage = (int)($_POST['kilometrage'] ?? 0);
    $cout = (float)($_POST['cout'] ?? 0);
    $garage = nettoyerString($_POST['garage'] ?? '');
    $prochaine_echeance_km = (int)($_POST['prochaine_echeance_km'] ?? 0);
    $prochaine_echeance_date = $_POST['prochaine_echeance_date'] ?? null;
    
    // Validation
    if ($vehicule_id <= 0 || empty($titre) || empty($date_maintenance) || $kilometrage <= 0 || $cout <= 0) {
        $erreur = 'Veuillez remplir tous les champs obligatoires.';
    } else {
        try {
            // Gérer la facture
            $facture_fichier = $maintenance['facture_fichier'];
            if (isset($_FILES['facture_fichier']) && $_FILES['facture_fichier']['error'] === UPLOAD_ERR_OK) {
                $upload = telechargerFichier($_FILES['facture_fichier'], CHEMIN_UPLOADS . 'factures_maintenances/', ['pdf', 'jpg', 'jpeg', 'png']);
                if ($upload['succes']) {
                    // Supprimer l'ancienne facture
                    if ($facture_fichier && file_exists(CHEMIN_UPLOADS . 'factures_maintenances/' . $facture_fichier)) {
                        unlink(CHEMIN_UPLOADS . 'factures_maintenances/' . $facture_fichier);
                    }
                    $facture_fichier = $upload['nom_fichier'];
                }
            }
            
            // Mettre à jour
            $sql = "UPDATE maintenances SET 
                    vehicule_id = :vehicule_id,
                    type = :type,
                    titre = :titre,
                    description = :description,
                    date_maintenance = :date_maintenance,
                    kilometrage = :kilometrage,
                    cout = :cout,
                    garage = :garage,
                    facture_fichier = :facture,
                    prochaine_echeance_km = :echeance_km,
                    prochaine_echeance_date = :echeance_date
                    WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':vehicule_id' => $vehicule_id,
                ':type' => $type,
                ':titre' => $titre,
                ':description' => $description,
                ':date_maintenance' => $date_maintenance,
                ':kilometrage' => $kilometrage,
                ':cout' => $cout,
                ':garage' => $garage ?: null,
                ':facture' => $facture_fichier,
                ':echeance_km' => $prochaine_echeance_km ?: null,
                ':echeance_date' => $prochaine_echeance_date ?: null,
                ':id' => $id
            ]);
            
            // Journaliser
            journaliserAction($_SESSION['utilisateur']['id'], "Modification maintenance #$id", 'maintenances', $id);
            
            $success = "Maintenance modifiée avec succès.";
            
        } catch (PDOException $e) {
            $erreur = "Erreur lors de la modification.";
        }
    }
}

$page_title = "Modifier la maintenance";
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-edit"></i> Modifier la maintenance</h4>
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
                    <?php endif; ?>
                    
                    <form method="POST" action="" enctype="multipart/form-data">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Véhicule *</label>
                                    <select name="vehicule_id" class="form-control" required>
                                        <option value="">Sélectionner un véhicule</option>
                                        <?php foreach ($vehicules as $vehicule): ?>
                                        <option value="<?php echo $vehicule['id']; ?>" <?php echo $maintenance['vehicule_id'] == $vehicule['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($vehicule['immatriculation'] . ' - ' . $vehicule['marque'] . ' ' . $vehicule['modele']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Type *</label>
                                    <select name="type" class="form-control" required>
                                        <option value="preventive" <?php echo $maintenance['type'] == 'preventive' ? 'selected' : ''; ?>>Préventive</option>
                                        <option value="curative" <?php echo $maintenance['type'] == 'curative' ? 'selected' : ''; ?>>Curative</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Titre *</label>
                            <input type="text" name="titre" class="form-control" required value="<?php echo htmlspecialchars($maintenance['titre']); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="description" class="form-control" rows="2"><?php echo htmlspecialchars($maintenance['description'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Date de maintenance *</label>
                                    <input type="date" name="date_maintenance" class="form-control" required value="<?php echo $maintenance['date_maintenance']; ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Kilométrage *</label>
                                    <input type="number" name="kilometrage" class="form-control" required value="<?php echo $maintenance['kilometrage']; ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Coût (FCFA) *</label>
                                    <input type="number" step="100" name="cout" class="form-control" required value="<?php echo $maintenance['cout']; ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Garage</label>
                                    <input type="text" name="garage" class="form-control" value="<?php echo htmlspecialchars($maintenance['garage'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Prochaine échéance (km)</label>
                                    <input type="number" name="prochaine_echeance_km" class="form-control" value="<?php echo $maintenance['prochaine_echeance_km']; ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Prochaine échéance (date)</label>
                                    <input type="date" name="prochaine_echeance_date" class="form-control" value="<?php echo $maintenance['prochaine_echeance_date']; ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Facture actuelle</label>
                            <?php if ($maintenance['facture_fichier']): ?>
                                <div class="mb-2">
                                    <a href="<?php echo URL_BASE; ?>ressources/uploads/factures_maintenances/<?php echo $maintenance['facture_fichier']; ?>" target="_blank" class="btn btn-sm btn-success">
                                        <i class="fas fa-file-pdf"></i> Voir la facture actuelle
                                    </a>
                                </div>
                            <?php endif; ?>
                            <input type="file" name="facture_fichier" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                            <small class="text-muted">Laisser vide pour conserver la facture actuelle</small>
                        </div>
                        
                        <div class="form-group text-center">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Enregistrer
                            </button>
                            <a href="liste_maintenances.php" class="btn btn-secondary">Annuler</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../inclusion/pied_page.php';
?>