<?php
/**
 * Calcul de la moyenne de consommation (L/100km) entre deux pleins
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];
require_once __DIR__ . '/../inclusion/en_tete.php';

$page_title = "Calcul moyenne consommation";

$erreur = '';
$resultat = null;
$vehicules = [];

try {
    // Récupérer les véhicules
    $stmtVehicules = $pdo->query("SELECT id, immatriculation, marque, modele FROM vehicules ORDER BY immatriculation");
    $vehicules = $stmtVehicules->fetchAll();
    
} catch (PDOException $e) {
    $erreur = "Erreur de connexion.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vehicule_id = (int)($_POST['vehicule_id'] ?? 0);
    $plein_debut_id = (int)($_POST['plein_debut_id'] ?? 0);
    $plein_fin_id = (int)($_POST['plein_fin_id'] ?? 0);
    
    if ($vehicule_id <= 0) {
        $erreur = "Veuillez sélectionner un véhicule.";
    } elseif ($plein_debut_id <= 0 || $plein_fin_id <= 0) {
        $erreur = "Veuillez sélectionner deux pleins.";
    } elseif ($plein_debut_id == $plein_fin_id) {
        $erreur = "Veuillez sélectionner deux pleins différents.";
    } else {
        try {
            // Récupérer les deux pleins
            $sql = "SELECT * FROM carburant_pleins 
                    WHERE vehicule_id = :vehicule_id AND id IN (:id1, :id2)
                    ORDER BY date_plein ASC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':vehicule_id' => $vehicule_id,
                ':id1' => $plein_debut_id,
                ':id2' => $plein_fin_id
            ]);
            $pleins = $stmt->fetchAll();
            
            if (count($pleins) != 2) {
                $erreur = "Les deux pleins n'existent pas ou n'appartiennent pas au même véhicule.";
            } else {
                $plein_debut = $pleins[0];
                $plein_fin = $pleins[1];
                
                $distance = $plein_fin['kilometrage'] - $plein_debut['kilometrage'];
                $quantite_totale = $plein_fin['quantite_litres'];
                
                if ($distance <= 0) {
                    $erreur = "Distance invalide. Vérifiez l'ordre des pleins.";
                } else {
                    $consommation = ($quantite_totale / $distance) * 100;
                    
                    $resultat = [
                        'plein_debut' => $plein_debut,
                        'plein_fin' => $plein_fin,
                        'distance' => $distance,
                        'quantite_totale' => $quantite_totale,
                        'consommation' => $consommation
                    ];
                }
            }
        } catch (PDOException $e) {
            $erreur = "Erreur lors du calcul.";
        }
    }
}

// Récupérer les pleins pour le véhicule sélectionné (AJAX)
$pleins_vehicule = [];
if (isset($_GET['ajax']) && isset($_GET['vehicule_id'])) {
    header('Content-Type: application/json');
    $vehicule_id_ajax = (int)$_GET['vehicule_id'];
    try {
        $stmt = $pdo->prepare("SELECT id, date_plein, kilometrage, quantite_litres, montant 
                               FROM carburant_pleins 
                               WHERE vehicule_id = :vehicule_id 
                               ORDER BY date_plein DESC, kilometrage DESC");
        $stmt->execute([':vehicule_id' => $vehicule_id_ajax]);
        echo json_encode($stmt->fetchAll());
    } catch (Exception $e) {
        echo json_encode([]);
    }
    exit();
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-calculator"></i> Calcul moyenne consommation</h4>
                    <a href="liste_pleins.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Retour
                    </a>
                </div>
                <div class="card-body">
                    <?php if ($erreur): ?>
                        <div class="alert alert-danger"><?php echo $erreur; ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" id="calculForm">
                        <div class="form-group">
                            <label>Véhicule *</label>
                            <select name="vehicule_id" id="vehicule_id" class="form-control" required>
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
                                    <label>Plein de début *</label>
                                    <select name="plein_debut_id" id="plein_debut_id" class="form-control" required disabled>
                                        <option value="">Sélectionner un véhicule d'abord</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Plein de fin *</label>
                                    <select name="plein_fin_id" id="plein_fin_id" class="form-control" required disabled>
                                        <option value="">Sélectionner un véhicule d'abord</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group text-center">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-calculator"></i> Calculer
                            </button>
                        </div>
                    </form>
                    
                    <?php if ($resultat): ?>
                    <div class="mt-4">
                        <h5>Résultat du calcul</h5>
                        <table class="table table-bordered">
                            <tr>
                                <th>Plein début</th>
                                <td><?php echo formaterDate($resultat['plein_debut']['date_plein']); ?> - Km: <?php echo number_format($resultat['plein_debut']['kilometrage'], 0, ',', ' '); ?></td>
                            </tr>
                            <tr>
                                <th>Plein fin</th>
                                <td><?php echo formaterDate($resultat['plein_fin']['date_plein']); ?> - Km: <?php echo number_format($resultat['plein_fin']['kilometrage'], 0, ',', ' '); ?></td>
                            </tr>
                            <tr>
                                <th>Distance parcourue</th>
                                <td><?php echo number_format($resultat['distance'], 0, ',', ' '); ?> km</td>
                            </tr>
                            <tr>
                                <th>Carburant consommé</th>
                                <td><?php echo number_format($resultat['quantite_totale'], 2, ',', ' '); ?> litres</td>
                            </tr>
                            <tr class="font-weight-bold">
                                <th>Consommation moyenne</th>
                                <td class="text-primary"><?php echo number_format($resultat['consommation'], 2, ',', ' '); ?> L/100km</td>
                            </tr>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('vehicule_id')?.addEventListener('change', function() {
    var vehiculeId = this.value;
    if (vehiculeId) {
        fetch('?ajax=1&vehicule_id=' + vehiculeId)
            .then(response => response.json())
            .then(data => {
                var debutSelect = document.getElementById('plein_debut_id');
                var finSelect = document.getElementById('plein_fin_id');
                
                debutSelect.innerHTML = '<option value="">Sélectionner un plein</option>';
                finSelect.innerHTML = '<option value="">Sélectionner un plein</option>';
                
                data.forEach(plein => {
                    var option = document.createElement('option');
                    option.value = plein.id;
                    option.textContent = plein.date_plein + ' - Km: ' + new Intl.NumberFormat('fr-FR').format(plein.kilometrage) + ' - ' + new Intl.NumberFormat('fr-FR').format(plein.quantite_litres) + ' L';
                    debutSelect.appendChild(option.cloneNode(true));
                    finSelect.appendChild(option);
                });
                
                debutSelect.disabled = false;
                finSelect.disabled = false;
            });
    }
});
</script>

<?php
require_once __DIR__ . '/../inclusion/pied_page.php';
?>