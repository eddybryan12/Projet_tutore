<?php
/**
 * Coût total des maintenances par période
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];
require_once __DIR__ . '/../inclusion/en_tete.php';

$page_title = "Coût des maintenances par période";

$erreur = '';
$cout_total = 0;
$maintenances = [];
$graph_data = [];

// Période par défaut : 12 derniers mois
$date_fin = date('Y-m-d');
$date_debut = date('Y-m-d', strtotime('-12 months'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date_debut = $_POST['date_debut'] ?? $date_debut;
    $date_fin = $_POST['date_fin'] ?? $date_fin;
}

try {
    // Récupérer les maintenances sur la période
    $sql = "SELECT m.*, v.immatriculation, v.marque, v.modele 
            FROM maintenances m
            LEFT JOIN vehicules v ON m.vehicule_id = v.id
            WHERE m.date_maintenance BETWEEN :date_debut AND :date_fin
            ORDER BY m.date_maintenance ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':date_debut' => $date_debut,
        ':date_fin' => $date_fin
    ]);
    $maintenances = $stmt->fetchAll();
    
    // Calculer le coût total
    foreach ($maintenances as $maint) {
        $cout_total += $maint['cout'];
    }
    
    // Préparer les données pour le graphique par mois
    $graph_data = [];
    foreach ($maintenances as $maint) {
        $mois = date('Y-m', strtotime($maint['date_maintenance']));
        if (!isset($graph_data[$mois])) {
            $graph_data[$mois] = 0;
        }
        $graph_data[$mois] += $maint['cout'];
    }
    
    // Statistiques par type
    $sqlStats = "SELECT 
                    type,
                    COUNT(*) as nombre,
                    SUM(cout) as total_cout
                 FROM maintenances
                 WHERE date_maintenance BETWEEN :date_debut AND :date_fin
                 GROUP BY type";
    $stmtStats = $pdo->prepare($sqlStats);
    $stmtStats->execute([
        ':date_debut' => $date_debut,
        ':date_fin' => $date_fin
    ]);
    $stats_type = $stmtStats->fetchAll();
    
} catch (PDOException $e) {
    $erreur = "Erreur lors de la récupération des données.";
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-chart-line"></i> Coût des maintenances par période</h4>
                    <a href="liste_maintenances.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Retour
                    </a>
                </div>
                <div class="card-body">
                    <!-- Formulaire de période -->
                    <form method="POST" action="" class="mb-4">
                        <div class="row">
                            <div class="col-md-3">
                                <label>Date début</label>
                                <input type="date" name="date_debut" class="form-control" value="<?php echo $date_debut; ?>" required>
                            </div>
                            <div class="col-md-3">
                                <label>Date fin</label>
                                <input type="date" name="date_fin" class="form-control" value="<?php echo $date_fin; ?>" required>
                            </div>
                            <div class="col-md-2">
                                <label>&nbsp;</label>
                                <button type="submit" class="btn btn-primary btn-block">
                                    <i class="fas fa-chart-simple"></i> Afficher
                                </button>
                            </div>
                            <div class="col-md-4">
                                <label>&nbsp;</label>
                                <div>
                                    <a href="cout_periode.php" class="btn btn-secondary">Réinitialiser</a>
                                    <a href="cout_vehicule.php" class="btn btn-info">Par véhicule</a>
                                </div>
                            </div>
                        </div>
                    </form>
                    
                    <?php if ($erreur): ?>
                        <div class="alert alert-danger"><?php echo $erreur; ?></div>
                    <?php else: ?>
                    
                    <!-- Résumé -->
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <div class="stat-card text-center">
                                <div class="stat-number"><?php echo count($maintenances); ?></div>
                                <div class="stat-label">Nombre de maintenances</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="stat-card text-center">
                                <div class="stat-number"><?php echo formaterCFA($cout_total); ?></div>
                                <div class="stat-label">Coût total</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="stat-card text-center">
                                <div class="stat-number"><?php echo formaterDate($date_debut); ?> au <?php echo formaterDate($date_fin); ?></div>
                                <div class="stat-label">Période</div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Graphique -->
                    <?php if (!empty($graph_data)): ?>
                    <canvas id="coutChart" height="200"></canvas>
                    <hr>
                    <?php endif; ?>
                    
                    <!-- Statistiques par type -->
                    <h5 class="mt-4">Répartition par type</h5>
                    <div class="row mb-4">
                        <?php foreach ($stats_type as $stat): ?>
                        <div class="col-md-3">
                            <div class="stat-card text-center">
                                <div class="stat-number"><?php echo $stat['nombre']; ?></div>
                                <div class="stat-label"><?php echo ucfirst($stat['type']); ?></div>
                                <small><?php echo formaterCFA($stat['total_cout']); ?></small>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Liste détaillée -->
                    <h5>Détail des maintenances</h5>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Véhicule</th>
                                    <th>Type</th>
                                    <th>Titre</th>
                                    <th>Kilométrage</th>
                                    <th>Coût</th>
                                    <th>Garage</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($maintenances)): ?>
                                <tr>
                                    <td colspan="7" class="text-center">Aucune maintenance sur cette période</td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach ($maintenances as $maint): ?>
                                    <tr>
                                        <td><?php echo formaterDate($maint['date_maintenance']); ?></td>
                                        <td><?php echo htmlspecialchars($maint['immatriculation']); ?></td>
                                        <td>
                                            <span class="badge <?php echo $maint['type'] == 'preventive' ? 'badge-info' : 'badge-warning'; ?>">
                                                <?php echo $maint['type']; ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($maint['titre']); ?></td>
                                        <td><?php echo number_format($maint['kilometrage'], 0, ',', ' '); ?> km</td>
                                        <td><?php echo formaterCFA($maint['cout']); ?></td>
                                        <td><?php echo htmlspecialchars($maint['garage'] ?? '-'); ?></td>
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

<?php if (!empty($graph_data)): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
var ctx = document.getElementById('coutChart').getContext('2d');
var coutChart = new Chart(ctx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode(array_keys($graph_data)); ?>,
        datasets: [{
            label: 'Coût des maintenances (FCFA)',
            data: <?php echo json_encode(array_values($graph_data)); ?>,
            borderColor: '#e74c3c',
            backgroundColor: 'rgba(231, 76, 60, 0.1)',
            tension: 0.4,
            fill: true
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return new Intl.NumberFormat('fr-FR').format(context.raw) + ' FCFA';
                    }
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return new Intl.NumberFormat('fr-FR').format(value);
                    }
                }
            }
        }
    }
});
</script>
<?php endif; ?>

<?php
require_once __DIR__ . '/../inclusion/pied_page.php';
?>