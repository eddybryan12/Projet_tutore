<?php
/**
 * Répartition des amendes par responsabilité (conducteur ou institution)
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];
require_once __DIR__ . '/../inclusion/en_tete.php';

$page_title = "Répartition des amendes";

$erreur = '';

try {
    // Statistiques par responsabilité
    $sqlStats = "SELECT 
                    responsabilite,
                    COUNT(*) as nombre,
                    SUM(montant) as total_montant,
                    SUM(CASE WHEN statut = 'payee' THEN montant ELSE 0 END) as paye,
                    SUM(CASE WHEN statut = 'impayee' THEN montant ELSE 0 END) as impaye
                 FROM amendes
                 GROUP BY responsabilite";
    $stmtStats = $pdo->query($sqlStats);
    $stats = $stmtStats->fetchAll();
    
    // Détail par conducteur pour les amendes à sa charge
    $sqlConducteur = "SELECT 
                        c.id, c.nom, c.prenom,
                        COUNT(a.id) as nombre,
                        SUM(a.montant) as total_montant,
                        SUM(CASE WHEN a.statut = 'payee' THEN a.montant ELSE 0 END) as paye,
                        SUM(CASE WHEN a.statut = 'impayee' THEN a.montant ELSE 0 END) as impaye
                      FROM amendes a
                      JOIN conducteurs c ON a.conducteur_id = c.id
                      WHERE a.responsabilite = 'conducteur'
                      GROUP BY c.id
                      ORDER BY total_montant DESC";
    $stmtConducteur = $pdo->query($sqlConducteur);
    $par_conducteur = $stmtConducteur->fetchAll();
    
    // Détail par véhicule pour les amendes institution
    $sqlVehicule = "SELECT 
                        v.id, v.immatriculation,
                        COUNT(a.id) as nombre,
                        SUM(a.montant) as total_montant,
                        SUM(CASE WHEN a.statut = 'payee' THEN a.montant ELSE 0 END) as paye,
                        SUM(CASE WHEN a.statut = 'impayee' THEN a.montant ELSE 0 END) as impaye
                      FROM amendes a
                      JOIN vehicules v ON a.vehicule_id = v.id
                      WHERE a.responsabilite = 'institution'
                      GROUP BY v.id
                      ORDER BY total_montant DESC";
    $stmtVehicule = $pdo->query($sqlVehicule);
    $par_vehicule = $stmtVehicule->fetchAll();
    
    // Totaux généraux
    $sqlTotal = "SELECT 
                    COUNT(*) as total_amendes,
                    SUM(montant) as total_montant,
                    SUM(CASE WHEN statut = 'payee' THEN montant ELSE 0 END) as total_paye,
                    SUM(CASE WHEN statut = 'impayee' THEN montant ELSE 0 END) as total_impaye
                 FROM amendes";
    $stmtTotal = $pdo->query($sqlTotal);
    $total = $stmtTotal->fetch();
    
} catch (PDOException $e) {
    $erreur = "Erreur lors de la récupération des données.";
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-chart-pie"></i> Répartition des amendes par responsabilité</h4>
                    <a href="liste_amendes.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Retour
                    </a>
                </div>
                <div class="card-body">
                    <?php if ($erreur): ?>
                        <div class="alert alert-danger"><?php echo $erreur; ?></div>
                    <?php else: ?>
                    
                    <!-- Totaux généraux -->
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="stat-card text-center">
                                <div class="stat-number"><?php echo $total['total_amendes']; ?></div>
                                <div class="stat-label">Total amendes</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stat-card text-center">
                                <div class="stat-number"><?php echo formaterCFA($total['total_montant']); ?></div>
                                <div class="stat-label">Montant total</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stat-card text-center" style="border-left: 4px solid #27ae60;">
                                <div class="stat-number"><?php echo formaterCFA($total['total_paye']); ?></div>
                                <div class="stat-label">Déjà payé</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stat-card text-center" style="border-left: 4px solid #e74c3c;">
                                <div class="stat-number"><?php echo formaterCFA($total['total_impaye']); ?></div>
                                <div class="stat-label">Reste à payer</div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Graphique de répartition -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <canvas id="responsabiliteChart" height="250"></canvas>
                        </div>
                        <div class="col-md-6">
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead>
                                        <tr>
                                            <th>Responsabilité</th>
                                            <th>Nombre</th>
                                            <th>Montant total</th>
                                            <th>Payé</th>
                                            <th>Impayé</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($stats as $stat): ?>
                                        <tr>
                                            <td>
                                                <?php if ($stat['responsabilite'] == 'conducteur'): ?>
                                                    <span class="badge badge-warning">Conducteur</span>
                                                <?php else: ?>
                                                    <span class="badge badge-info">Institution</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo $stat['nombre']; ?></td>
                                            <td><?php echo formaterCFA($stat['total_montant']); ?></td>
                                            <td class="text-success"><?php echo formaterCFA($stat['paye']); ?></td>
                                            <td class="text-danger"><?php echo formaterCFA($stat['impaye']); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                 </table>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Détail par conducteur -->
                    <h5 class="mt-4">Amendes à la charge des conducteurs</h5>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Conducteur</th>
                                    <th>Nombre d'amendes</th>
                                    <th>Montant total</th>
                                    <th>Payé</th>
                                    <th>Impayé</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($par_conducteur)): ?>
                                <tr>
                                    <td colspan="6" class="text-center">Aucune amende à la charge des conducteurs</td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach ($par_conducteur as $item): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($item['prenom'] . ' ' . $item['nom']); ?></td>
                                        <td><?php echo $item['nombre']; ?></td>
                                        <td><?php echo formaterCFA($item['total_montant']); ?></td>
                                        <td class="text-success"><?php echo formaterCFA($item['paye']); ?></td>
                                        <td class="text-danger"><?php echo formaterCFA($item['impaye']); ?></td>
                                        <td>
                                            <a href="historique_amendes.php?conducteur_id=<?php echo $item['id']; ?>" class="btn btn-sm btn-info">
                                                <i class="fas fa-eye"></i> Voir détails
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Détail par véhicule -->
                    <h5 class="mt-4">Amendes à la charge de l'institution</h5>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Véhicule</th>
                                    <th>Nombre d'amendes</th>
                                    <th>Montant total</th>
                                    <th>Payé</th>
                                    <th>Impayé</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($par_vehicule)): ?>
                                <tr>
                                    <td colspan="6" class="text-center">Aucune amende à la charge de l'institution</td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach ($par_vehicule as $item): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($item['immatriculation']); ?></td>
                                        <td><?php echo $item['nombre']; ?></td>
                                        <td><?php echo formaterCFA($item['total_montant']); ?></td>
                                        <td class="text-success"><?php echo formaterCFA($item['paye']); ?></td>
                                        <td class="text-danger"><?php echo formaterCFA($item['impaye']); ?></td>
                                        <td>
                                            <a href="historique_amendes.php?vehicule_id=<?php echo $item['id']; ?>" class="btn btn-sm btn-info">
                                                <i class="fas fa-eye"></i> Voir détails
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
var ctx = document.getElementById('responsabiliteChart').getContext('2d');
var chart = new Chart(ctx, {
    type: 'pie',
    data: {
        labels: <?php echo json_encode(array_map(function($s) { return $s['responsabilite'] == 'conducteur' ? 'Conducteur' : 'Institution'; }, $stats)); ?>,
        datasets: [{
            data: <?php echo json_encode(array_column($stats, 'total_montant')); ?>,
            backgroundColor: ['#f39c12', '#3498db'],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: {
                position: 'bottom'
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        var label = context.label || '';
                        var value = context.raw;
                        var total = <?php echo $total['total_montant']; ?>;
                        var percentage = ((value / total) * 100).toFixed(1);
                        return label + ': ' + new Intl.NumberFormat('fr-FR').format(value) + ' FCFA (' + percentage + '%)';
                    }
                }
            }
        }
    }
});
</script>

<?php
require_once __DIR__ . '/../inclusion/pied_page.php';
?>