<?php
/**
 * Modification d'une visite technique
 */

require_once __DIR__ . '/../../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];
require_once __DIR__ . '/../../inclusion/en_tete.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: liste_visites.php');
    exit();
}

// Récupérer la visite
try {
    $sql = "SELECT vt.*, v.immatriculation 
            FROM visites_techniques vt
            LEFT JOIN vehicules v ON vt.vehicule_id = v.id
            WHERE vt.id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
    $visite = $stmt->fetch();
    
    if (!$visite) {
        header('Location: liste_visites.php');
        exit();
    }
    
    // Récupérer les véhicules
    $stmtVehicules = $pdo->query("SELECT id, immatriculation, marque, modele FROM vehicules ORDER BY immatriculation");
    $vehicules = $stmtVehicules->fetchAll();
    
} catch (PDOException $e) {
    header('Location: liste_visites.php');
    exit();
}

$erreur = '';
$success = '';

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
            // Mettre à jour
            $sql = "UPDATE visites_techniques SET 
                    vehicule_id = :vehicule_id,
                    date_visite = :date_visite,
                    date_validite = :date_validite,
                    cout = :cout,
                    centre_agre = :centre
                    WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':vehicule_id' => $vehicule_id,
                ':date_visite' => $date_visite,
                ':date_validite' => $date_validite,
                ':cout' => $cout,
                ':centre' => $centre_agre ?: null,
                ':id' => $id
            ]);
            
            // Journaliser
            journaliserAction($_SESSION['utilisateur']['id'], "Modification visite technique #$id", 'visites_techniques', $id);
            
            $success = "Visite technique modifiée avec succès.";
            
        } catch (PDOException $e) {
            $erreur = "Erreur lors de la modification.";
        }
    }
}

$page_title = "Modifier la visite technique";
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-edit"></i> Modifier la visite technique</h4>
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
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <div class="form-group">
                            <label>Véhicule *</label>
                            <select name="vehicule_id" class="form-control" required>
                                <option value="">Sélectionner un véhicule</option>
                                <?php foreach ($vehicules as $vehicule): ?>
                                <option value="<?php echo $vehicule['id']; ?>" <?php echo $visite['vehicule_id'] == $vehicule['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($vehicule['immatriculation'] . ' - ' . $vehicule['marque'] . ' ' . $vehicule['modele']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Date de la visite *</label>
                                    <input type="date" name="date_visite" class="form-control" required value="<?php echo $visite['date_visite']; ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Date de validité *</label>
                                    <input type="date" name="date_validite" class="form-control" required value="<?php echo $visite['date_validite']; ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Coût (FCFA) *</label>
                                    <input type="number" step="500" name="cout" class="form-control" required value="<?php echo $visite['cout']; ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Centre agréé</label>
                                    <input type="text" name="centre_agre" class="form-control" value="<?php echo htmlspecialchars($visite['centre_agre'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group text-center">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Enregistrer
                            </button>
                            <a href="liste_visites.php" class="btn btn-secondary">Annuler</a>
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