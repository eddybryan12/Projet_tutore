<?php
/**
 * Ajout d'un véhicule
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];
require_once __DIR__ . '/../inclusion/en_tete.php';

$page_title = "Ajouter un véhicule";

$erreur = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $immatriculation = strtoupper(nettoyerString($_POST['immatriculation'] ?? ''));
    $marque = nettoyerString($_POST['marque'] ?? '');
    $modele = nettoyerString($_POST['modele'] ?? '');
    $annee = (int)($_POST['annee'] ?? 0);
    $type_carburant = nettoyerString($_POST['type_carburant'] ?? '');
    $kilometrage_initial = (int)($_POST['kilometrage_initial'] ?? 0);
    $kilometrage_actuel = $kilometrage_initial;
    $date_achat = $_POST['date_achat'] ?? '';
    $prix_achat = (float)($_POST['prix_achat'] ?? 0);
    $fournisseur = nettoyerString($_POST['fournisseur'] ?? '');
    $statut = nettoyerString($_POST['statut'] ?? 'disponible');
    
    // Validation
    if (empty($immatriculation) || empty($marque) || empty($modele) || empty($annee) || empty($type_carburant) || empty($date_achat) || $prix_achat <= 0) {
        $erreur = 'Veuillez remplir tous les champs obligatoires.';
    } elseif ($annee < 1990 || $annee > date('Y') + 1) {
        $erreur = 'Année invalide.';
    } elseif ($kilometrage_initial < 0) {
        $erreur = 'Kilométrage initial invalide.';
    } else {
        try {
            // Vérifier si l'immatriculation existe déjà
            $sqlCheck = "SELECT COUNT(*) FROM vehicules WHERE immatriculation = :immatriculation";
            $stmtCheck = $pdo->prepare($sqlCheck);
            $stmtCheck->execute([':immatriculation' => $immatriculation]);
            if ($stmtCheck->fetchColumn() > 0) {
                $erreur = 'Cette immatriculation est déjà utilisée.';
            } else {
                // Gérer la photo
                $photo = null;
                if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                    $upload = telechargerFichier($_FILES['photo'], CHEMIN_PHOTOS_VEHICULES, ['jpg', 'jpeg', 'png']);
                    if ($upload['succes']) {
                        $photo = $upload['nom_fichier'];
                    }
                }
                
                // Insérer le véhicule
                $sql = "INSERT INTO vehicules (immatriculation, marque, modele, annee, type_carburant, kilometrage_initial, kilometrage_actuel, date_achat, prix_achat, fournisseur, photo, statut) 
                        VALUES (:immatriculation, :marque, :modele, :annee, :type_carburant, :kilometrage_initial, :kilometrage_actuel, :date_achat, :prix_achat, :fournisseur, :photo, :statut)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':immatriculation' => $immatriculation,
                    ':marque' => $marque,
                    ':modele' => $modele,
                    ':annee' => $annee,
                    ':type_carburant' => $type_carburant,
                    ':kilometrage_initial' => $kilometrage_initial,
                    ':kilometrage_actuel' => $kilometrage_actuel,
                    ':date_achat' => $date_achat,
                    ':prix_achat' => $prix_achat,
                    ':fournisseur' => $fournisseur ?: null,
                    ':photo' => $photo,
                    ':statut' => $statut
                ]);
                
                $vehicule_id = $pdo->lastInsertId();
                
                // Journaliser
                journaliserAction($_SESSION['utilisateur']['id'], "Ajout véhicule: $immatriculation", 'vehicules', $vehicule_id);
                
                $success = "Véhicule ajouté avec succès.";
                
                // Utiliser header après avoir nettoyé les buffers
                if (!headers_sent()) {
                    header("refresh:2;url=liste_vehicules.php");
                } else {
                    echo '<meta http-equiv="refresh" content="2;url=liste_vehicules.php">';
                }
            }
        } catch (PDOException $e) {
            $erreur = "Erreur lors de l'ajout du véhicule.";
        }
    }
}

?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-10 mx-auto">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-plus-circle"></i> Ajouter un véhicule</h4>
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
                    <?php else: ?>
                    
                    <form method="POST" action="" enctype="multipart/form-data">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Immatriculation *</label>
                                    <input type="text" name="immatriculation" class="form-control" required value="<?php echo htmlspecialchars($_POST['immatriculation'] ?? ''); ?>" placeholder="LT 123 AB">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Marque *</label>
                                    <input type="text" name="marque" class="form-control" required value="<?php echo htmlspecialchars($_POST['marque'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Modèle *</label>
                                    <input type="text" name="modele" class="form-control" required value="<?php echo htmlspecialchars($_POST['modele'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Année *</label>
                                    <input type="number" name="annee" class="form-control" required value="<?php echo htmlspecialchars($_POST['annee'] ?? date('Y')); ?>">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Type carburant *</label>
                                    <select name="type_carburant" class="form-control" required>
                                        <option value="">Sélectionner</option>
                                        <option value="Essence" <?php echo ($_POST['type_carburant'] ?? '') == 'Essence' ? 'selected' : ''; ?>>Essence</option>
                                        <option value="Diesel" <?php echo ($_POST['type_carburant'] ?? '') == 'Diesel' ? 'selected' : ''; ?>>Diesel</option>
                                        <option value="Electrique" <?php echo ($_POST['type_carburant'] ?? '') == 'Electrique' ? 'selected' : ''; ?>>Electrique</option>
                                        <option value="Hybride" <?php echo ($_POST['type_carburant'] ?? '') == 'Hybride' ? 'selected' : ''; ?>>Hybride</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Kilométrage initial *</label>
                                    <input type="number" name="kilometrage_initial" class="form-control" required value="<?php echo htmlspecialchars($_POST['kilometrage_initial'] ?? 0); ?>">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Statut initial</label>
                                    <select name="statut" class="form-control">
                                        <option value="disponible">Disponible</option>
                                        <option value="en maintenance">En maintenance</option>
                                        <option value="hors service">Hors service</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Date d'achat *</label>
                                    <input type="date" name="date_achat" class="form-control" required value="<?php echo htmlspecialchars($_POST['date_achat'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Prix d'achat (FCFA) *</label>
                                    <input type="number" step="1000" name="prix_achat" class="form-control" required value="<?php echo htmlspecialchars($_POST['prix_achat'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Fournisseur</label>
                                    <input type="text" name="fournisseur" class="form-control" value="<?php echo htmlspecialchars($_POST['fournisseur'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Photo du véhicule</label>
                                    <input type="file" name="photo" class="form-control" accept="image/*">
                                    <small class="text-muted">Format: JPG, PNG. Max: 2MB</small>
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
                    
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../inclusion/pied_page.php';
?>