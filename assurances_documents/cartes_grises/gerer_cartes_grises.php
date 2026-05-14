<?php
/**
 * Gestion des cartes grises
 */

require_once __DIR__ . '/../../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];
require_once __DIR__ . '/../../inclusion/en_tete.php';

$page_title = "Gestion des cartes grises";

$erreur = '';
$success = '';

// Récupérer les véhicules
try {
    $stmtVehicules = $pdo->query("SELECT id, immatriculation, marque, modele, annee, date_achat FROM vehicules ORDER BY immatriculation");
    $vehicules = $stmtVehicules->fetchAll();
} catch (PDOException $e) {
    $vehicules = [];
}

$vehicule_id = isset($_GET['vehicule_id']) ? (int)$_GET['vehicule_id'] : 0;
$carte_grise = null;

if ($vehicule_id > 0) {
    try {
        $stmtVeh = $pdo->prepare("SELECT * FROM vehicules WHERE id = :id");
        $stmtVeh->execute([':id' => $vehicule_id]);
        $vehicule = $stmtVeh->fetch();
        
        if ($vehicule) {
            $carte_grise = $vehicule;
        }
    } catch (PDOException $e) {
        $erreur = "Erreur lors du chargement.";
    }
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-car"></i> Sélectionner un véhicule</h4>
                </div>
                <div class="card-body">
                    <form method="GET" action="">
                        <div class="form-group">
                            <label>Véhicule</label>
                            <select name="vehicule_id" class="form-control" onchange="this.form.submit()">
                                <option value="">-- Sélectionner --</option>
                                <?php foreach ($vehicules as $veh): ?>
                                <option value="<?php echo $veh['id']; ?>" <?php echo $vehicule_id == $veh['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($veh['immatriculation'] . ' - ' . $veh['marque'] . ' ' . $veh['modele']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-md-8">
            <?php if ($carte_grise): ?>
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-id-card"></i> Carte grise - <?php echo htmlspecialchars($carte_grise['immatriculation']); ?></h4>
                    <button class="btn btn-primary" onclick="window.print()">
                        <i class="fas fa-print"></i> Imprimer
                    </button>
                </div>
                <div class="card-body">
                    <div class="carte-grise-container">
                        <div class="text-center mb-4">
                            <h2>RÉPUBLIQUE DU CAMEROUN</h2>
                            <h3>Ministère des Transports</h3>
                            <h4>CARTE GRISE</h4>
                            <hr>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-bordered">
                                    <tr>
                                        <th class="bg-light">Numéro d'immatriculation</th>
                                        <td><strong><?php echo htmlspecialchars($carte_grise['immatriculation']); ?></strong></td>
                                    </tr>
                                    <tr>
                                        <th class="bg-light">Marque</th>
                                        <td><?php echo htmlspecialchars($carte_grise['marque']); ?></td>
                                    </tr>
                                    <tr>
                                        <th class="bg-light">Modèle</th>
                                        <td><?php echo htmlspecialchars($carte_grise['modele']); ?></td>
                                    </tr>
                                    <tr>
                                        <th class="bg-light">Année de fabrication</th>
                                        <td><?php echo $carte_grise['annee']; ?></td>
                                    </tr>
                                    <tr>
                                        <th class="bg-light">Type de carburant</th>
                                        <td><?php echo $carte_grise['type_carburant']; ?></td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-bordered">
                                    <tr>
                                        <th class="bg-light">Date de première mise en circulation</th>
                                        <td><?php echo formaterDate($carte_grise['date_achat']); ?></td>
                                    </tr>
                                    <tr>
                                        <th class="bg-light">Numéro de série</th>
                                        <td><?php echo strtoupper(substr(md5($carte_grise['id'] . $carte_grise['immatriculation']), 0, 12)); ?></td>
                                    </tr>
                                    <tr>
                                        <th class="bg-light">Poids à vide</th>
                                        <td>1500 kg</td>
                                    </tr>
                                    <tr>
                                        <th class="bg-light">Puissance fiscale</th>
                                        <td>7 CV</td>
                                    </tr>
                                    <tr>
                                        <th class="bg-light">Nombre de places</th>
                                        <td>5</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                        
                        <div class="row mt-4">
                            <div class="col-md-12">
                                <div class="alert alert-secondary">
                                    <strong>Cachet de l'administration :</strong> 
                                    _________________________
                                    <span class="float-right"><strong>Date d'édition :</strong> <?php echo date('d/m/Y'); ?></span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="text-center mt-4">
                            <p>Cette carte grise électronique est valable pour une durée de 10 ans.</p>
                            <p>Document généré par le système de gestion de parc automobile IUC Auto.</p>
                        </div>
                    </div>
                </div>
            </div>
            <?php elseif ($vehicule_id > 0): ?>
            <div class="alert alert-danger">Véhicule non trouvé.</div>
            <?php else: ?>
            <div class="alert alert-info text-center">
                <i class="fas fa-info-circle"></i> Sélectionnez un véhicule pour générer sa carte grise.
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
@media print {
    .sidebar, .card-header .btn, .navbar-top, .footer, form, .alert-info {
        display: none !important;
    }
    .main-content {
        margin: 0 !important;
        padding: 0 !important;
    }
    .card {
        border: none !important;
        box-shadow: none !important;
    }
    .carte-grise-container {
        padding: 20px;
    }
}
</style>

<?php
require_once __DIR__ . '/../../inclusion/pied_page.php';
?>