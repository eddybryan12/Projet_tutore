<?php
/**
 * Modification d'un véhicule
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];
require_once __DIR__ . '/../inclusion/en_tete.php';

$page_title = "Modifier un véhicule";

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: liste_vehicules.php');
    exit();
}

// Récupérer le véhicule
try {
    $sql = "SELECT * FROM vehicules WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
    $vehicule = $stmt->fetch();
    
    if (!$vehicule) {
        header('Location: liste_vehicules.php');
        exit();
    }
} catch (PDOException $e) {
    header('Location: liste_vehicules.php');
    exit();
}

$erreur = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $immatriculation = strtoupper(nettoyerString($_POST['immatriculation'] ?? ''));
    $marque = nettoyerString($_POST['marque'] ?? '');
    $modele = nettoyerString($_POST['modele'] ?? '');
    $annee = (int)($_POST['annee'] ?? 0);
    $type_carburant = nettoyerString($_POST['type_carburant'] ?? '');
    $kilometrage_actuel = (int)($_POST['kilometrage_actuel'] ?? 0);
    $date_achat = $_POST['date_achat'] ?? '';
    $prix_achat = (float)($_POST['prix_achat'] ?? 0);
    $fournisseur = nettoyerString($_POST['fournisseur'] ?? '');
    $statut = nettoyerString($_POST['statut'] ?? '');
    
    // Validation
    if (empty($immatriculation) || empty($marque) || empty($modele) || empty($annee) || empty($type_carburant) || empty($date_achat) || $prix_achat <= 0) {
        $erreur = 'Veuillez remplir tous les champs obligatoires.';
    } elseif ($kilometrage_actuel < $vehicule['kilometrage_initial']) {
        $erreur = 'Le kilométrage actuel ne peut pas être inférieur au kilométrage initial.';
    } else {
        try {
            // Vérifier si l'immatriculation existe déjà (pour un autre véhicule)
            $sqlCheck = "SELECT COUNT(*) FROM vehicules WHERE immatriculation = :immatriculation AND id != :id";
            $stmtCheck = $pdo->prepare($sqlCheck);
            $stmtCheck->execute([':immatriculation' => $immatriculation, ':id' => $id]);
            if ($stmtCheck->fetchColumn() > 0) {
                $erreur = 'Cette immatriculation est déjà utilisée par un autre véhicule.';
            } else {
                // Gérer la photo
                $photo = $vehicule['photo'];
                if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                    $upload = telechargerFichier($_FILES['photo'], CHEMIN_PHOTOS_VEHICULES, ['jpg', 'jpeg', 'png']);
                    if ($upload['succes']) {
                        // Supprimer l'ancienne photo
                        if ($photo && file_exists(CHEMIN_PHOTOS_VEHICULES . $photo)) {
                            unlink(CHEMIN_PHOTOS_VEHICULES . $photo);
                        }
                        $photo = $upload['nom_fichier'];
                    }
                }
                
                // Mettre à jour
                $sql = "UPDATE vehicules SET 
                        immatriculation = :immatriculation,
                        marque = :marque,
                        modele = :modele,
                        annee = :annee,
                        type_carburant = :type_carburant,
                        kilometrage_actuel = :kilometrage_actuel,
                        date_achat = :date_achat,
                        prix_achat = :prix_achat,
                        fournisseur = :fournisseur,
                        photo = :photo,
                        statut = :statut
                        WHERE id = :id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':immatriculation' => $immatriculation,
                    ':marque' => $marque,
                    ':modele' => $modele,
                    ':annee' => $annee,
                    ':type_carburant' => $type_carburant,
                    ':kilometrage_actuel' => $kilometrage_actuel,
                    ':date_achat' => $date_achat,
                    ':prix_achat' => $prix_achat,
                    ':fournisseur' => $fournisseur ?: null,
                    ':photo' => $photo,
                    ':statut' => $statut,
                    ':id' => $id
                ]);
                
                // Journaliser
                journaliserAction($_SESSION['utilisateur']['id'], "Modification véhicule: $immatriculation", 'vehicules', $id);
                
                $success = "Véhicule modifié avec succès.";
                
                // Recharger les données
                $stmt = $pdo->prepare("SELECT * FROM vehicules WHERE id = :id");
                $stmt->execute([':id' => $id]);
                $vehicule = $stmt->fetch();
            }
        } catch (PDOException $e) {
            $erreur = "Erreur lors de la modification du véhicule.";
        }
    }
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-10 mx-auto">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-edit"></i> Modifier le véhicule</h4>
                    <a href="liste_vehicules.php" class="btn btn-secondary">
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
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Immatriculation *</label>
                                    <input type="text" name="immatriculation" class="form-control" required value="<?php echo htmlspecialchars($vehicule['immatriculation']); ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Marque *</label>
                                    <input type="text" name="marque" class="form-control" required value="<?php echo htmlspecialchars($vehicule['marque']); ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Modèle *</label>
                                    <input type="text" name="modele" class="form-control" required value="<?php echo htmlspecialchars($vehicule['modele']); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Année *</label>
                                    <input type="number" name="annee" class="form-control" required value="<?php echo $vehicule['annee']; ?>">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Type carburant *</label>
                                    <select name="type_carburant" class="form-control" required>
                                        <option value="Essence" <?php echo $vehicule['type_carburant'] == 'Essence' ? 'selected' : ''; ?>>Essence</option>
                                        <option value="Diesel" <?php echo $vehicule['type_carburant'] == 'Diesel' ? 'selected' : ''; ?>>Diesel</option>
                                        <option value="Electrique" <?php echo $vehicule['type_carburant'] == 'Electrique' ? 'selected' : ''; ?>>Electrique</option>
                                        <option value="Hybride" <?php echo $vehicule['type_carburant'] == 'Hybride' ? 'selected' : ''; ?>>Hybride</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Kilométrage actuel *</label>
                                    <input type="number" name="kilometrage_actuel" class="form-control" required value="<?php echo $vehicule['kilometrage_actuel']; ?>">
                                    <small class="text-muted">Initial: <?php echo number_format($vehicule['kilometrage_initial'], 0, ',', ' '); ?> km</small>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Statut</label>
                                    <select name="statut" class="form-control">
                                        <option value="disponible" <?php echo $vehicule['statut'] == 'disponible' ? 'selected' : ''; ?>>Disponible</option>
                                        <option value="en mission" <?php echo $vehicule['statut'] == 'en mission' ? 'selected' : ''; ?>>En mission</option>
                                        <option value="en maintenance" <?php echo $vehicule['statut'] == 'en maintenance' ? 'selected' : ''; ?>>En maintenance</option>
                                        <option value="hors service" <?php echo $vehicule['statut'] == 'hors service' ? 'selected' : ''; ?>>Hors service</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Date d'achat *</label>
                                    <input type="date" name="date_achat" class="form-control" required value="<?php echo $vehicule['date_achat']; ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Prix d'achat (FCFA) *</label>
                                    <input type="number" step="1000" name="prix_achat" class="form-control" required value="<?php echo $vehicule['prix_achat']; ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Fournisseur</label>
                                    <input type="text" name="fournisseur" class="form-control" value="<?php echo htmlspecialchars($vehicule['fournisseur'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Photo du véhicule</label>
                                    <?php if ($vehicule['photo']): ?>
                                        <div class="mb-2">
                                            <img src="<?php echo URL_BASE; ?>ressources/images/photos_vehicules/<?php echo $vehicule['photo']; ?>" style="width: 100px; height: 80px; object-fit: cover;">
                                        </div>
                                    <?php endif; ?>
                                    <input type="file" name="photo" class="form-control" accept="image/*">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group text-center">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Enregistrer
                            </button>
                            <a href="liste_vehicules.php" class="btn btn-secondary">Annuler</a>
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