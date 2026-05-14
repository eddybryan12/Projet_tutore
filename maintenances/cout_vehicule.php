<?php
/**
 * Coût total des maintenances par véhicule
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];
require_once __DIR__ . '/../inclusion/en_tete.php';

$page_title = "Coût des maintenances par véhicule";

$erreur = '';
$vehicule_id = isset($_GET['vehicule_id']) ? (int)$_GET['vehicule_id'] : 0;
$cout_total = 0;
$maintenances = [];

try {
    // Récupérer les véhicules
    $stmtVehicules = $pdo->query("SELECT id, immatriculation, marque, modele FROM vehicules ORDER BY immatriculation");
    $vehicules = $stmtVehicules->fetchAll();
    
    // Si un véhicule est sélectionné
    if ($vehicule_id > 0) {
        $sql = "SELECT m.*, v.immatriculation, v.marque, v.modele 
                FROM maintenances m
                LEFT JOIN vehicules v ON m.vehicule_id = v.id
                WHERE m.vehicule_id = :vehicule_id
                ORDER BY m.date_maintenance DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':vehicule_id' => $vehicule_id]);
        $maintenances = $stmt->fetchAll();
        
        foreach ($maintenances as $maint) {
            $cout_total += $maint['cout'];
        }
        
        // Récupérer les infos du véhicule
        $stmtVeh = $pdo->prepare("SELECT * FROM vehicules WHERE id = :id");
        $stmtVeh->execute([':id' => $vehicule_id]);
        $vehicule_info = $stmtVeh->fetch();
    }
    
    // Statistiques globales par véhicule pour le classement
    $sqlStats = "SELECT 
                    v.id, v.immatriculation, v.marque, v.modele,
                    COUNT(m.id) as nb_maintenances,
                    SUM(m.cout) as total_cout
                 FROM vehicules v
                 LEFT JOIN maintenances m ON v.id = m.vehicule_id
                 GROUP BY v.id
                 ORDER BY total_cout DESC";
    $stmtStats = $pdo->query($sqlStats);
    $stats_vehicules = $stmtStats->fetchAll();
    
} catch (PDOException $e) {
    $erreur = "Erreur lors de la récupération des données.";
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-chart-bar"></i> Classement par coût</h4>
                </div>
                <div class="card-body">
                    <?php if ($erreur): ?>
                        <div class="alert alert-danger"><?php echo $erreur; ?></div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Véhicule</th>
                                        <th>Nb maintenances</th>
                                        <th>Coût total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($stats_vehicules as $stat): ?>
                                    <tr class="<?php echo $vehicule_id == $stat['id'] ? 'table-info' : ''; ?>">
                                        <td>
                                            <a href="?vehicule_id=<?php echo $stat['id']; ?>">
                                                <?php echo htmlspecialchars($stat['immatriculation']); ?>
                                            </a>
                                            <br><small><?php echo htmlspecialchars($stat['marque'] . ' ' . $stat['modele']); ?></small>
                                        </td>
                                        <td class="text-center"><?php echo $stat['nb_maintenances']; ?></td>
                                        <td><?php echo formaterCFA($stat['total_cout']); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="col-md-8">
            <?php if ($vehicule_id > 0 && isset($vehicule_info)): ?>
            <div class="card">
                <div class="card-header">
                    <h4>
                        <i class="fas fa-car"></i> 
                        <?php echo htmlspecialchars($vehicule_info['immatriculation'] . ' - ' . $vehicule_info['marque'] . ' ' . $vehicule_info['modele']); ?>
                    </h4>
                    <a href="cout_vehicule.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Retour
                    </a>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="stat-card text-center">
                                <div class="stat-number"><?php echo count($maintenances); ?></div>
                                <div class="stat-label">Nombre de maintenances</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="stat-card text-center">
                                <div class="stat-number"><?php echo formaterCFA($cout_total); ?></div>
                                <div class="stat-label">Coût total</div>
                            </div>
                        </div>
                    </div>
                    
                    <h5>Historique des maintenances</h5>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Date</th>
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
                                    <td colspan="6" class="text-center">Aucune maintenance pour ce véhicule</td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach ($maintenances as $maint): ?>
                                    <tr>
                                        <td><?php echo formaterDate($maint['date_maintenance']); ?></td>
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
                </div>
            </div>
            <?php else: ?>
            <div class="card">
                <div class="card-body text-center">
                    <i class="fas fa-chart-line fa-4x text-muted mb-3"></i>
                    <h4>Sélectionnez un véhicule</h4>
                    <p>Cliquez sur un véhicule dans le tableau de gauche pour voir le détail des coûts de maintenance.</p>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../inclusion/pied_page.php';
?>