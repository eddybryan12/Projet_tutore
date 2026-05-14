<?php
/**
 * Liste des maintenances
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];
require_once __DIR__ . '/../inclusion/en_tete.php';

$page_title = "Liste des maintenances";

// Paramètres de pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Filtres
$filtre_type = isset($_GET['type']) ? nettoyerString($_GET['type']) : null;
$filtre_vehicule = isset($_GET['vehicule_id']) ? (int)$_GET['vehicule_id'] : null;
$date_debut = isset($_GET['date_debut']) ? $_GET['date_debut'] : null;
$date_fin = isset($_GET['date_fin']) ? $_GET['date_fin'] : null;

try {
    // Construction de la requête
    $sql = "SELECT m.*, v.immatriculation, v.marque, v.modele 
            FROM maintenances m
            LEFT JOIN vehicules v ON m.vehicule_id = v.id
            WHERE 1=1";
    $params = [];
    
    if ($filtre_type) {
        $sql .= " AND m.type = :type";
        $params[':type'] = $filtre_type;
    }
    
    if ($filtre_vehicule) {
        $sql .= " AND m.vehicule_id = :vehicule_id";
        $params[':vehicule_id'] = $filtre_vehicule;
    }
    
    if ($date_debut) {
        $sql .= " AND m.date_maintenance >= :date_debut";
        $params[':date_debut'] = $date_debut;
    }
    
    if ($date_fin) {
        $sql .= " AND m.date_maintenance <= :date_fin";
        $params[':date_fin'] = $date_fin;
    }
    
    // Compter le total
    $sqlCount = str_replace("SELECT m.*, v.immatriculation, v.marque, v.modele", "SELECT COUNT(*) as total", $sql);
    $stmtCount = $pdo->prepare($sqlCount);
    $stmtCount->execute($params);
    $total = $stmtCount->fetch()['total'];
    
    // Récupérer les données
    $sql .= " ORDER BY m.date_maintenance DESC LIMIT :offset, :limit";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $maintenances = $stmt->fetchAll();
    
    // Récupérer les véhicules pour le filtre
    $stmtVehicules = $pdo->query("SELECT id, immatriculation FROM vehicules ORDER BY immatriculation");
    $vehicules = $stmtVehicules->fetchAll();
    
    // Statistiques
    $stmtStats = $pdo->query("SELECT 
        SUM(CASE WHEN type = 'preventive' THEN 1 ELSE 0 END) as preventives,
        SUM(CASE WHEN type = 'curative' THEN 1 ELSE 0 END) as curatives,
        SUM(cout) as cout_total,
        COUNT(*) as total
        FROM maintenances");
    $stats = $stmtStats->fetch();
    
} catch (PDOException $e) {
    $maintenances = [];
    $total = 0;
    $erreur_sql = "Erreur lors de la récupération des maintenances.";
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <!-- Statistiques -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['total']; ?></div>
                        <div class="stat-label">Total maintenances</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card" style="border-left: 4px solid #3498db;">
                        <div class="stat-number"><?php echo $stats['preventives']; ?></div>
                        <div class="stat-label">Préventives</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card" style="border-left: 4px solid #e74c3c;">
                        <div class="stat-number"><?php echo $stats['curatives']; ?></div>
                        <div class="stat-label">Curatives</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo formaterCFA($stats['cout_total']); ?></div>
                        <div class="stat-label">Coût total</div>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-wrench"></i> Liste des maintenances</h4>
                    <div>
                        <a href="ajouter_preventive.php" class="btn btn-info">
                            <i class="fas fa-calendar-plus"></i> Maintenance préventive
                        </a>
                        <a href="ajouter_curative.php" class="btn btn-warning">
                            <i class="fas fa-tools"></i> Maintenance curative
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Filtres -->
                    <form method="GET" action="" class="mb-4">
                        <div class="row">
                            <div class="col-md-3">
                                <select name="vehicule_id" class="form-control">
                                    <option value="">Tous véhicules</option>
                                    <?php foreach ($vehicules as $veh): ?>
                                    <option value="<?php echo $veh['id']; ?>" <?php echo $filtre_vehicule == $veh['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($veh['immatriculation']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <select name="type" class="form-control">
                                    <option value="">Tous types</option>
                                    <option value="preventive" <?php echo $filtre_type == 'preventive' ? 'selected' : ''; ?>>Préventive</option>
                                    <option value="curative" <?php echo $filtre_type == 'curative' ? 'selected' : ''; ?>>Curative</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <input type="date" name="date_debut" class="form-control" placeholder="Date début" value="<?php echo $date_debut; ?>">
                            </div>
                            <div class="col-md-2">
                                <input type="date" name="date_fin" class="form-control" placeholder="Date fin" value="<?php echo $date_fin; ?>">
                            </div>
                            <div class="col-md-3">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-filter"></i> Filtrer
                                </button>
                                <a href="liste_maintenances.php" class="btn btn-secondary">
                                    <i class="fas fa-undo"></i>
                                </a>
                                <a href="alertes_maintenances.php" class="btn btn-warning">
                                    <i class="fas fa-bell"></i> Alertes
                                </a>
                            </div>
                        </div>
                    </form>
                    
                    <?php if (isset($erreur_sql)): ?>
                        <div class="alert alert-danger"><?php echo $erreur_sql; ?></div>
                    <?php else: ?>
                        
                        <!-- Tableau -->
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
                                        <th>Facture</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($maintenances)): ?>
                                    <tr>
                                        <td colspan="9" class="text-center">Aucune maintenance trouvée</td>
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
                                            <td>
                                                <?php if ($maint['facture_fichier']): ?>
                                                    <a href="<?php echo URL_BASE; ?>ressources/uploads/factures_maintenances/<?php echo $maint['facture_fichier']; ?>" target="_blank" class="btn btn-sm btn-success">
                                                        <i class="fas fa-file-pdf"></i>
                                                    </a>
                                                <?php else: ?>
                                                    -
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <a href="modifier_maintenance.php?id=<?php echo $maint['id']; ?>" class="btn btn-sm btn-warning">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="supprimer_maintenance.php?id=<?php echo $maint['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Supprimer cette maintenance ?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                                <a href="joindre_document.php?id=<?php echo $maint['id']; ?>" class="btn btn-sm btn-primary">
                                                    <i class="fas fa-paperclip"></i>
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                             </table>
                        </div>
                        
                        <!-- Pagination -->
                        <?php if ($total > $limit): ?>
                        <nav>
                            <ul class="pagination justify-content-center">
                                <?php for ($i = 1; $i <= ceil($total / $limit); $i++): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>&type=<?php echo $filtre_type; ?>&vehicule_id=<?php echo $filtre_vehicule; ?>&date_debut=<?php echo $date_debut; ?>&date_fin=<?php echo $date_fin; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                                <?php endfor; ?>
                            </ul>
                        </nav>
                        <?php endif; ?>
                        
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../inclusion/pied_page.php';
?>