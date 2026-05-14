<?php
/**
 * Gestion des vignettes (carte grise, vignette assurance, vignette contrôle technique)
 */

require_once __DIR__ . '/../../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];
require_once __DIR__ . '/../../inclusion/en_tete.php';

$page_title = "Gestion des vignettes";

$erreur = '';
$success = '';

// Récupérer les véhicules
try {
    $stmtVehicules = $pdo->query("SELECT id, immatriculation, marque, modele FROM vehicules ORDER BY immatriculation");
    $vehicules = $stmtVehicules->fetchAll();
} catch (PDOException $e) {
    $vehicules = [];
}

$vehicule_id = isset($_GET['vehicule_id']) ? (int)$_GET['vehicule_id'] : 0;
$vignette_info = null;

if ($vehicule_id > 0) {
    try {
        // Récupérer les informations du véhicule
        $stmtVeh = $pdo->prepare("SELECT * FROM vehicules WHERE id = :id");
        $stmtVeh->execute([':id' => $vehicule_id]);
        $vehicule = $stmtVeh->fetch();
        
        if ($vehicule) {
            // Récupérer la dernière assurance
            $stmtAss = $pdo->prepare("SELECT * FROM assurances WHERE vehicule_id = :id ORDER BY date_fin DESC LIMIT 1");
            $stmtAss->execute([':id' => $vehicule_id]);
            $assurance = $stmtAss->fetch();
            
            // Récupérer la dernière visite technique
            $stmtVis = $pdo->prepare("SELECT * FROM visites_techniques WHERE vehicule_id = :id ORDER BY date_validite DESC LIMIT 1");
            $stmtVis->execute([':id' => $vehicule_id]);
            $visite = $stmtVis->fetch();
            
            $vignette_info = [
                'vehicule' => $vehicule,
                'assurance' => $assurance,
                'visite' => $visite
            ];
        }
    } catch (PDOException $e) {
        $erreur = "Erreur lors du chargement des informations.";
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
            <?php if ($vignette_info): ?>
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-id-card"></i> Vignettes - <?php echo htmlspecialchars($vignette_info['vehicule']['immatriculation']); ?></h4>
                </div>
                <div class="card-body">
                    <!-- Carte grise -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header bg-info text-white">
                                    <h5 class="mb-0"><i class="fas fa-id-card"></i> Carte grise</h5>
                                </div>
                                <div class="card-body">
                                    <table class="table table-sm">
                                        <tr>
                                            <th>Immatriculation</th>
                                            <td><?php echo htmlspecialchars($vignette_info['vehicule']['immatriculation']); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Marque/Modèle</th>
                                            <td><?php echo htmlspecialchars($vignette_info['vehicule']['marque'] . ' ' . $vignette_info['vehicule']['modele']); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Année</th>
                                            <td><?php echo $vignette_info['vehicule']['annee']; ?></td>
                                        </tr>
                                        <tr>
                                            <th>Date d'achat</th>
                                            <td><?php echo formaterDate($vignette_info['vehicule']['date_achat']); ?></td>
                                        </tr>
                                    </table>
                                    <button class="btn btn-primary" onclick="window.print()">
                                        <i class="fas fa-print"></i> Imprimer la carte grise
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Vignette assurance -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header <?php echo ($vignette_info['assurance'] && strtotime($vignette_info['assurance']['date_fin']) > time()) ? 'bg-success' : 'bg-danger'; ?> text-white">
                                    <h5 class="mb-0"><i class="fas fa-file-contract"></i> Vignette assurance</h5>
                                </div>
                                <div class="card-body">
                                    <?php if ($vignette_info['assurance']): ?>
                                    <table class="table table-sm">
                                        <tr>
                                            <th>Compagnie</th>
                                            <td><?php echo htmlspecialchars($vignette_info['assurance']['compagnie']); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Police</th>
                                            <td><?php echo htmlspecialchars($vignette_info['assurance']['numero_police']); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Type</th>
                                            <td><?php echo htmlspecialchars($vignette_info['assurance']['type_assurance']); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Validité</th>
                                            <td>
                                                Du <?php echo formaterDate($vignette_info['assurance']['date_debut']); ?> 
                                                au <?php echo formaterDate($vignette_info['assurance']['date_fin']); ?>
                                                <?php if (strtotime($vignette_info['assurance']['date_fin']) < time()): ?>
                                                    <span class="badge badge-danger">Expirée</span>
                                                <?php elseif (strtotime($vignette_info['assurance']['date_fin']) < strtotime('+30 days')): ?>
                                                    <span class="badge badge-warning">Expire bientôt</span>
                                                <?php else: ?>
                                                    <span class="badge badge-success">Valide</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    </table>
                                    <a href="../assurances/modifier_assurance.php?id=<?php echo $vignette_info['assurance']['id']; ?>" class="btn btn-warning btn-sm">
                                        <i class="fas fa-edit"></i> Modifier
                                    </a>
                                    <?php else: ?>
                                    <div class="alert alert-warning">Aucune assurance enregistrée pour ce véhicule.</div>
                                    <a href="../assurances/ajouter_assurance.php?vehicule_id=<?php echo $vehicule_id; ?>" class="btn btn-success btn-sm">
                                        <i class="fas fa-plus"></i> Ajouter une assurance
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Vignette contrôle technique -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header <?php echo ($vignette_info['visite'] && strtotime($vignette_info['visite']['date_validite']) > time()) ? 'bg-success' : 'bg-danger'; ?> text-white">
                                    <h5 class="mb-0"><i class="fas fa-clipboard-check"></i> Vignette contrôle technique</h5>
                                </div>
                                <div class="card-body">
                                    <?php if ($vignette_info['visite']): ?>
                                    <table class="table table-sm">
                                        <tr>
                                            <th>Date de visite</th>
                                            <td><?php echo formaterDate($vignette_info['visite']['date_visite']); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Validité</th>
                                            <td>
                                                Jusqu'au <?php echo formaterDate($vignette_info['visite']['date_validite']); ?>
                                                <?php if (strtotime($vignette_info['visite']['date_validite']) < time()): ?>
                                                    <span class="badge badge-danger">Expirée</span>
                                                <?php elseif (strtotime($vignette_info['visite']['date_validite']) < strtotime('+30 days')): ?>
                                                    <span class="badge badge-warning">Expire bientôt</span>
                                                <?php else: ?>
                                                    <span class="badge badge-success">Valide</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Centre</th>
                                            <td><?php echo htmlspecialchars($vignette_info['visite']['centre_agre'] ?? '-'); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Coût</th>
                                            <td><?php echo formaterCFA($vignette_info['visite']['cout']); ?></td>
                                        </tr>
                                    </table>
                                    <a href="../visites_techniques/modifier_visite.php?id=<?php echo $vignette_info['visite']['id']; ?>" class="btn btn-warning btn-sm">
                                        <i class="fas fa-edit"></i> Modifier
                                    </a>
                                    <?php else: ?>
                                    <div class="alert alert-warning">Aucune visite technique enregistrée pour ce véhicule.</div>
                                    <a href="../visites_techniques/ajouter_visite.php?vehicule_id=<?php echo $vehicule_id; ?>" class="btn btn-success btn-sm">
                                        <i class="fas fa-plus"></i> Ajouter une visite
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> 
                        Ces vignettes sont des versions électroniques. Vous pouvez les imprimer pour une utilisation physique.
                    </div>
                </div>
            </div>
            <?php elseif ($vehicule_id > 0): ?>
            <div class="alert alert-danger">Véhicule non trouvé.</div>
            <?php else: ?>
            <div class="alert alert-info text-center">
                <i class="fas fa-info-circle"></i> Sélectionnez un véhicule pour voir ses vignettes.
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
}
</style>

<?php
require_once __DIR__ . '/../../inclusion/pied_page.php';
?>