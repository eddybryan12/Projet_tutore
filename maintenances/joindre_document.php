<?php
/**
 * Joindre un document à une maintenance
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
} catch (PDOException $e) {
    header('Location: liste_maintenances.php');
    exit();
}

$erreur = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_FILES['facture_fichier']) && $_FILES['facture_fichier']['error'] === UPLOAD_ERR_OK) {
        $upload = telechargerFichier($_FILES['facture_fichier'], CHEMIN_UPLOADS . 'factures_maintenances/', ['pdf', 'jpg', 'jpeg', 'png']);
        if ($upload['succes']) {
            // Supprimer l'ancienne facture
            if ($maintenance['facture_fichier'] && file_exists(CHEMIN_UPLOADS . 'factures_maintenances/' . $maintenance['facture_fichier'])) {
                unlink(CHEMIN_UPLOADS . 'factures_maintenances/' . $maintenance['facture_fichier']);
            }
            
            // Mettre à jour
            $sql = "UPDATE maintenances SET facture_fichier = :facture WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':facture' => $upload['nom_fichier'],
                ':id' => $id
            ]);
            
            journaliserAction($_SESSION['utilisateur']['id'], "Ajout document maintenance #$id", 'maintenances', $id);
            
            $success = "Document joint avec succès.";
        } else {
            $erreur = $upload['message'];
        }
    } else {
        $erreur = "Veuillez sélectionner un fichier.";
    }
}

$page_title = "Joindre un document - Maintenance #$id";
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-6 mx-auto">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-paperclip"></i> Joindre un document</h4>
                    <a href="liste_maintenances.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Retour
                    </a>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <strong>Maintenance #<?php echo $id; ?></strong><br>
                        Véhicule: <?php echo htmlspecialchars($maintenance['immatriculation']); ?><br>
                        Titre: <?php echo htmlspecialchars($maintenance['titre']); ?><br>
                        Date: <?php echo formaterDate($maintenance['date_maintenance']); ?>
                    </div>
                    
                    <?php if ($maintenance['facture_fichier']): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-file-pdf"></i> 
                        Document actuel: 
                        <a href="<?php echo URL_BASE; ?>ressources/uploads/factures_maintenances/<?php echo $maintenance['facture_fichier']; ?>" target="_blank">
                            <?php echo $maintenance['facture_fichier']; ?>
                        </a>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($erreur): ?>
                        <div class="alert alert-danger"><?php echo $erreur; ?></div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                    <?php else: ?>
                    
                    <form method="POST" action="" enctype="multipart/form-data">
                        <div class="form-group">
                            <label>Facture / Document (PDF, image)</label>
                            <input type="file" name="facture_fichier" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                            <small class="text-muted">Formats acceptés: PDF, JPG, JPEG, PNG. Max 5MB</small>
                        </div>
                        
                        <div class="form-group text-center">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-upload"></i> Joindre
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

<?php
require_once __DIR__ . '/../inclusion/pied_page.php';
?>