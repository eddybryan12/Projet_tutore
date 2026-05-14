<?php
/**
 * Ajout d'un plein de carburant
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE, ROLE_CONDUCTEUR];
require_once __DIR__ . '/../inclusion/en_tete.php';

$page_title = "Ajouter un plein";

$erreur = '';
$success = '';
$redirect = false;

// Récupérer les véhicules et conducteurs
try {
    $stmtVehicules = $pdo->query("SELECT id, immatriculation, marque, modele, type_carburant FROM vehicules ORDER BY immatriculation");
    $vehicules = $stmtVehicules->fetchAll();
    
    $stmtConducteurs = $pdo->query("SELECT id, nom, prenom FROM conducteurs WHERE bloque = 0 ORDER BY nom, prenom");
    $conducteurs = $stmtConducteurs->fetchAll();
    
    // ID véhicule pré-rempli
    $vehicule_id_prefill = isset($_GET['vehicule_id']) ? (int)$_GET['vehicule_id'] : 0;
    
} catch (PDOException $e) {
    $vehicules = [];
    $conducteurs = [];
}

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
            // Récupérer le dernier plein pour calculer la consommation
            $sqlLast = "SELECT kilometrage, quantite_litres FROM carburant_pleins 
                        WHERE vehicule_id = :vehicule_id 
                        ORDER BY date_plein DESC, kilometrage DESC LIMIT 1";
            $stmtLast = $pdo->prepare($sqlLast);
            $stmtLast->execute([':vehicule_id' => $vehicule_id]);
            $last_plein = $stmtLast->fetch();
            
            $consommation_calculee = null;
            $alerte_consommation = false;
            
            if ($last_plein && $kilometrage > $last_plein['kilometrage']) {
                $distance = $kilometrage - $last_plein['kilometrage'];
                if ($distance > 0 && $quantite_litres > 0) {
                    $consommation_calculee = ($quantite_litres / $distance) * 100;
                    
                    // Vérifier si consommation anormale
                    $sqlAvg = "SELECT AVG(consommation_calculee) as moyenne FROM carburant_pleins 
                               WHERE vehicule_id = :vehicule_id AND consommation_calculee IS NOT NULL";
                    $stmtAvg = $pdo->prepare($sqlAvg);
                    $stmtAvg->execute([':vehicule_id' => $vehicule_id]);
                    $avg_data = $stmtAvg->fetch();
                    
                    if ($avg_data && $avg_data['moyenne'] && $consommation_calculee > $avg_data['moyenne'] * 1.2) {
                        $alerte_consommation = true;
                    }
                }
            }
            
            // Gérer le reçu
            $recu_fichier = null;
            if (isset($_FILES['recu_fichier']) && $_FILES['recu_fichier']['error'] === UPLOAD_ERR_OK) {
                $upload = telechargerFichier($_FILES['recu_fichier'], CHEMIN_UPLOADS . 'recus_carburant/', ['pdf', 'jpg', 'jpeg', 'png']);
                if ($upload['succes']) {
                    $recu_fichier = $upload['nom_fichier'];
                }
            }
            
            // Insérer le plein
            $sql = "INSERT INTO carburant_pleins (vehicule_id, conducteur_id, date_plein, quantite_litres, montant, type_carburant, kilometrage, station_service, fournisseur, recu_fichier, consommation_calculee, alerte_consommation) 
                    VALUES (:vehicule_id, :conducteur_id, :date_plein, :quantite, :montant, :type, :km, :station, :fournisseur, :recu, :conso, :alerte)";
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
                ':alerte' => $alerte_consommation ? 1 : 0
            ]);
            
            // Mettre à jour le kilométrage du véhicule si supérieur
            $sqlUpdateKm = "UPDATE vehicules SET kilometrage_actuel = GREATEST(kilometrage_actuel, :km) WHERE id = :id";
            $stmtUpdateKm = $pdo->prepare($sqlUpdateKm);
            $stmtUpdateKm->execute([':km' => $kilometrage, ':id' => $vehicule_id]);
            
            // Journaliser
            journaliserAction($_SESSION['utilisateur']['id'], "Ajout plein carburant", 'carburant_pleins', $pdo->lastInsertId());
            
            $success = "Plein ajouté avec succès.";
            if ($alerte_consommation) {
                $success .= " Attention: Consommation anormale détectée (" . number_format($consommation_calculee, 2, ',', ' ') . " L/100km)";
            }
            $redirect = true;
            
        } catch (PDOException $e) {
            $erreur = "Erreur lors de l'ajout du plein.";
        }
    }
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-plus-circle"></i> Ajouter un plein</h4>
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
                        <?php if ($redirect): ?>
                        <script>
                            setTimeout(function() {
                                window.location.href = "liste_pleins.php";
                            }, 3000);
                        </script>
                        <?php endif; ?>
                    <?php else: ?>
                    
                    <form method="POST" action="" enctype="multipart/form-data">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Véhicule *</label>
                                    <select name="vehicule_id" id="vehicule_id" class="form-control" required>
                                        <option value="">Sélectionner un véhicule</option>
                                        <?php foreach ($vehicules as $vehicule): ?>
                                        <option value="<?php echo $vehicule['id']; ?>" data-carburant="<?php echo $vehicule['type_carburant']; ?>" <?php echo $vehicule_id_prefill == $vehicule['id'] ? 'selected' : ''; ?>>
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
                                        <option value="<?php echo $conducteur['id']; ?>">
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
                                    <input type="date" name="date_plein" class="form-control" required value="<?php echo date('Y-m-d'); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Type de carburant *</label>
                                    <select name="type_carburant" id="type_carburant" class="form-control" required>
                                        <option value="">Sélectionner</option>
                                        <option value="Essence">Essence</option>
                                        <option value="Diesel">Diesel</option>
                                        <option value="Electrique">Electrique</option>
                                        <option value="Hybride">Hybride</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Quantité (Litres) *</label>
                                    <input type="number" step="0.01" name="quantite_litres" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Montant (FCFA) *</label>
                                    <input type="number" step="100" name="montant" class="form-control" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Kilométrage *</label>
                                    <input type="number" name="kilometrage" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Station service</label>
                                    <input type="text" name="station_service" class="form-control">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Fournisseur</label>
                                    <input type="text" name="fournisseur" class="form-control">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Reçu / Facture</label>
                                    <input type="file" name="recu_fichier" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                                </div>
                            </div>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            La consommation sera calculée automatiquement en comparant avec le dernier plein.
                        </div>
                        
                        <div class="form-group text-center">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Enregistrer
                            </button>
                            <a href="liste_pleins.php" class="btn btn-secondary">Annuler</a>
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
    var carburant = selectedOption.getAttribute('data-carburant');
    if (carburant && document.getElementById('type_carburant')) {
        var typeSelect = document.getElementById('type_carburant');
        for (var i = 0; i < typeSelect.options.length; i++) {
            if (typeSelect.options[i].value === carburant) {
                typeSelect.selectedIndex = i;
                break;
            }
        }
    }
});
</script>

<?php
require_once __DIR__ . '/../inclusion/pied_page.php';
?>