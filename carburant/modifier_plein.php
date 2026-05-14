<?php
/**
 * Modification d'un plein de carburant
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];
require_once __DIR__ . '/../inclusion/en_tete.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: liste_pleins.php');
    exit();
}

// Récupérer le plein
try {
    $sql = "SELECT cp.*, v.immatriculation, v.type_carburant as vehicule_carburant 
            FROM carburant_pleins cp
            LEFT JOIN vehicules v ON cp.vehicule_id = v.id
            WHERE cp.id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
    $plein = $stmt->fetch();
    
    if (!$plein) {
        header('Location: liste_pleins.php');
        exit();
    }
    
    // Récupérer les véhicules et conducteurs
    $stmtVehicules = $pdo->query("SELECT id, immatriculation, marque, modele, type_carburant FROM vehicules ORDER BY immatriculation");
    $vehicules = $stmtVehicules->fetchAll();
    
    $stmtConducteurs = $pdo->query("SELECT id, nom, prenom FROM conducteurs WHERE bloque = 0 ORDER BY nom, prenom");
    $conducteurs = $stmtConducteurs->fetchAll();
    
} catch (PDOException $e) {
    header('Location: liste_pleins.php');
    exit();
}

$erreur = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vehicule_id = (int)($_POST['vehicule_id'] ?? 0);
    $conducteur_id = (int)($_POST['conducteur_id'] ?? 0);
    $date_plein = $_POST['date_plein'] ?? '';
    $quantite_litres = (float)($_POST['quantite_litres'] ?? 0);
    $montant = (float)($_POST['montant'] ?? 0);
    $type_carburant = nettoyerString($_POST['type_carburant'] ?? '');
    $kilometrage = (int)($_POST['kilometrage'] ?? 0);
    $station_service = nettoyerString($_POST['station_service'] ?? '');
    $fournisseur = nettoyerString($_POST['fournisseur'] ?? '');
    
    // Validation
    if ($vehicule_id <= 0 || $conducteur_id <= 0 || empty($date_plein) || $quantite_litres <= 0 || $montant <= 0 || empty($type_carburant) || $kilometrage <= 0) {
        $erreur = 'Veuillez remplir tous les champs obligatoires.';
    } else {
        try {
            // Recalculer la consommation
            $consommation_calculee = null;
            $alerte_consommation = false;
            
            // Récupérer le plein précédent
            $sqlPrev = "SELECT kilometrage, quantite_litres FROM carburant_pleins 
                        WHERE vehicule_id = :vehicule_id AND id != :id AND kilometrage < :km
                        ORDER BY date_plein DESC, kilometrage DESC LIMIT 1";
            $stmtPrev = $pdo->prepare($sqlPrev);
            $stmtPrev->execute([
                ':vehicule_id' => $vehicule_id,
                ':id' => $id,
                ':km' => $kilometrage
            ]);
            $prev_plein = $stmtPrev->fetch();
            
            if ($prev_plein && $kilometrage > $prev_plein['kilometrage']) {
                $distance = $kilometrage - $prev_plein['kilometrage'];
                if ($distance > 0 && $quantite_litres > 0) {
                    $consommation_calculee = ($quantite_litres / $distance) * 100;
                    
                    // Vérifier si consommation anormale
                    $sqlAvg = "SELECT AVG(consommation_calculee) as moyenne FROM carburant_pleins 
                               WHERE vehicule_id = :vehicule_id AND consommation_calculee IS NOT NULL AND id != :id";
                    $stmtAvg = $pdo->prepare($sqlAvg);
                    $stmtAvg->execute([':vehicule_id' => $vehicule_id, ':id' => $id]);
                    $avg_data = $stmtAvg->fetch();
                    
                    if ($avg_data['moyenne'] && $consommation_calculee > $avg_data['moyenne'] * 1.2) {
                        $alerte_consommation = true;
                    }
                }
            }
            
            // Gérer le reçu
            $recu_fichier = $plein['recu_fichier'];
            if (isset($_FILES['recu_fichier']) && $_FILES['recu_fichier']['error'] === UPLOAD_ERR_OK) {
                $upload = telechargerFichier($_FILES['recu_fichier'], CHEMIN_UPLOADS . 'recus_carburant/', ['pdf', 'jpg', 'jpeg', 'png']);
                if ($upload['succes']) {
                    if ($recu_fichier && file_exists(CHEMIN_UPLOADS . 'recus_carburant/' . $recu_fichier)) {
                        unlink(CHEMIN_UPLOADS . 'recus_carburant/' . $recu_fichier);
                    }
                    $recu_fichier = $upload['nom_fichier'];
                }
            }
            
            // Mettre à jour
            $sql = "UPDATE carburant_pleins SET 
                    vehicule_id = :vehicule_id,
                    conducteur_id = :conducteur_id,
                    date_plein = :date_plein,
                    quantite_litres = :quantite,
                    montant = :montant,
                    type_carburant = :type,
                    kilometrage = :km,
                    station_service = :station,
                    fournisseur = :fournisseur,
                    recu_fichier = :recu,
                    consommation_calculee = :conso,
                    alerte_consommation = :alerte
                    WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':vehicule_id' => $vehicule_id,
                ':conducteur_id' => $conducteur_id,
                ':date_plein' => $date_plein,
                ':quantite' => $quantite_litres,
                ':montant' => $montant,
                ':type' => $type_carburant,
                ':km' => $kilometrage,
                ':station' => $station_service ?: null,
                ':fournisseur' => $fournisseur ?: null,
                ':recu' => $recu_fichier,
                ':conso' => $consommation_calculee,
                ':alerte' => $alerte_consommation ? 1 : 0,
                ':id' => $id
            ]);
            
            // Journaliser
            journaliserAction($_SESSION['utilisateur']['id'], "Modification plein carburant #$id", 'carburant_pleins', $id);
            
            $success = "Plein modifié avec succès.";
            
        } catch (PDOException $e) {
            $erreur = "Erreur lors de la modification.";
        }
    }
}

$page_title = "Modifier le plein";
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-edit"></i> Modifier le plein</h4>
                    <a href="liste_pleins.php" class="btn btn-secondary">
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
                                        <option value="<?php echo $vehicule['id']; ?>" <?php echo $plein['vehicule_id'] == $vehicule['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($vehicule['immatriculation'] . ' - ' . $vehicule['marque'] . ' ' . $vehicule['modele']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Conducteur *</label>
                                    <select name="conducteur_id" class="form-control" required>
                                        <option value="">Sélectionner un conducteur</option>
                                        <?php foreach ($conducteurs as $conducteur): ?>
                                        <option value="<?php echo $conducteur['id']; ?>" <?php echo $plein['conducteur_id'] == $conducteur['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($conducteur['prenom'] . ' ' . $conducteur['nom']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Date du plein *</label>
                                    <input type="date" name="date_plein" class="form-control" required value="<?php echo $plein['date_plein']; ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Type de carburant *</label>
                                    <select name="type_carburant" class="form-control" required>
                                        <option value="Essence" <?php echo $plein['type_carburant'] == 'Essence' ? 'selected' : ''; ?>>Essence</option>
                                        <option value="Diesel" <?php echo $plein['type_carburant'] == 'Diesel' ? 'selected' : ''; ?>>Diesel</option>
                                        <option value="Electrique" <?php echo $plein['type_carburant'] == 'Electrique' ? 'selected' : ''; ?>>Electrique</option>
                                        <option value="Hybride" <?php echo $plein['type_carburant'] == 'Hybride' ? 'selected' : ''; ?>>Hybride</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Quantité (Litres) *</label>
                                    <input type="number" step="0.01" name="quantite_litres" class="form-control" required value="<?php echo $plein['quantite_litres']; ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Montant (FCFA) *</label>
                                    <input type="number" step="100" name="montant" class="form-control" required value="<?php echo $plein['montant']; ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Kilométrage *</label>
                                    <input type="number" name="kilometrage" class="form-control" required value="<?php echo $plein['kilometrage']; ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Station service</label>
                                    <input type="text" name="station_service" class="form-control" value="<?php echo htmlspecialchars($plein['station_service'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Fournisseur</label>
                                    <input type="text" name="fournisseur" class="form-control" value="<?php echo htmlspecialchars($plein['fournisseur'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Reçu actuel</label>
                                    <?php if ($plein['recu_fichier']): ?>
                                        <div class="mb-2">
                                            <a href="<?php echo URL_BASE; ?>ressources/uploads/recus_carburant/<?php echo $plein['recu_fichier']; ?>" target="_blank" class="btn btn-sm btn-success">
                                                <i class="fas fa-file-pdf"></i> Voir le reçu actuel
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                    <input type="file" name="recu_fichier" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group text-center">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Enregistrer
                            </button>
                            <a href="liste_pleins.php" class="btn btn-secondary">Annuler</a>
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