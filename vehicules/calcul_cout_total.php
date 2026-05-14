<?php
/**
 * Calcul du coût total d'un véhicule
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];
require_once __DIR__ . '/../inclusion/en_tete.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: liste_vehicules.php');
    exit();
}

try {
    // Récupérer le véhicule
    $sql = "SELECT * FROM vehicules WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
    $vehicule = $stmt->fetch();
    
    if (!$vehicule) {
        header('Location: liste_vehicules.php');
        exit();
    }
    
    // Calcul des coûts détaillés
    $sqlCouts = "SELECT 
        'Carburant' as categorie,
        COALESCE(SUM(montant), 0) as total
        FROM carburant_pleins WHERE vehicule_id = :id
        UNION ALL
        SELECT 'Maintenance' as categorie,
        COALESCE(SUM(cout), 0) as total
        FROM maintenances WHERE vehicule_id = :id
        UNION ALL
        SELECT 'Assurances' as categorie,
        COALESCE(SUM(prime_annuelle), 0) as total
        FROM assurances WHERE vehicule_id = :id
        UNION ALL
        SELECT 'Amendes' as categorie,
        COALESCE(SUM(montant), 0) as total
        FROM amendes WHERE vehicule_id = :id";
    $stmtCouts = $pdo->prepare($sqlCouts);
    $stmtCouts->execute([':id' => $id]);
    $couts = $stmtCouts->fetchAll();
    
    // Coût total calculé
    $total_general = 0;
    foreach ($couts as $cout) {
        $total_general += $cout['total'];
    }
    
    // Coût par kilomètre
    $cout_par_km = $vehicule['kilometrage_actuel'] > 0 ? $total_general / $vehicule['kilometrage_actuel'] : 0;
    
    // Coût mensuel moyen (depuis achat)
    $date_achat = new DateTime($vehicule['date_achat']);
    $aujourdhui = new DateTime();
    $mois = $date_achat->diff($aujourdhui)->m + ($date_achat->diff($aujourdhui)->y * 12);
    $mois = max(1, $mois);
    $cout_mensuel = $total_general / $mois;
    
    $page_title = "Coût total - " . $vehicule['immatriculation'];
    
} catch (PDOException $e) {
    $erreur = "Erreur lors du calcul des coûts.";
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-chart-line"></i> Coût total du véhicule</h4>
                    <a href="fiche_vehicule.php?id=<?php echo $id; ?>" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Retour
                    </a>
                </div>
                <div class="card-body">
                    <?php if (isset($erreur)): ?>
                        <div class="alert alert-danger"><?php echo $erreur; ?></div>
                    <?php else: ?>
                        
                        <div class="text-center mb-4">
                            <h3><?php echo htmlspecialchars($vehicule['immatriculation']); ?></h3>
                            <p><?php echo htmlspecialchars($vehicule['marque'] . ' ' . $vehicule['modele']); ?></p>
                        </div>
                        
                        <!-- Graphique des coûts -->
                        <canvas id="coutChart" height="200"></canvas>
                        
                        <div class="row mt-4">
                            <div class="col-md-6">
                                <div class="stat-card text-center">
                                    <div class="stat-number"><?php echo formaterCFA($total_general); ?></div>
                                    <div class="stat-label">Coût total</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="stat-card text-center">
                                    <div class="stat-number"><?php echo formaterCFA(round($cout_par_km, 0)); ?></div>
                                    <div class="stat-label">Coût par kilomètre</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row mt-3">
                            <div class="col-md-6">
                                <div class="stat-card text-center">
                                    <div class="stat-number"><?php echo formaterCFA(round($cout_mensuel, 0)); ?></div>
                                    <div class="stat-label">Coût mensuel moyen</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="stat-card text-center">
                                    <div class="stat-number"><?php echo number_format($vehicule['kilometrage_actuel'], 0, ',', ' '); ?> km</div>
                                    <div class="stat-label">Kilométrage total</div>
                                </div>
                            </div>
                        </div>
                        
                        <table class="table table-bordered mt-4">
                            <thead>
                                <tr>
                                    <th>Catégorie</th>
                                    <th>Coût total</th>
                                    <th>Pourcentage</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($couts as $cout): ?>
                                <tr>
                                    <td><?php echo $cout['categorie']; ?></td>
                                    <td><?php echo formaterCFA($cout['total']); ?></td>
                                    <td>
                                        <div class="progress">
                                            <div class="progress-bar" role="progressbar" 
                                                 style="width: <?php echo $total_general > 0 ? ($cout['total'] / $total_general * 100) : 0; ?>%">
                                                <?php echo round($total_general > 0 ? ($cout['total'] / $total_general * 100) : 0, 1); ?>%
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <tr class="font-weight-bold">
                                    <td>TOTAL</td>
                                    <td><?php echo formaterCFA($total_general); ?></td>
                                    <td>100%</td>
                                </tr>
                            </tbody>
                        </table>
                        
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
var ctx = document.getElementById('coutChart').getContext('2d');
var coutChart = new Chart(ctx, {
    type: 'pie',
    data: {
        labels: <?php echo json_encode(array_column($couts, 'categorie')); ?>,
        datasets: [{
            data: <?php echo json_encode(array_column($couts, 'total')); ?>,
            backgroundColor: ['#f39c12', '#e74c3c', '#3498db', '#e74c3c'],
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
                        var total = <?php echo $total_general; ?>;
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