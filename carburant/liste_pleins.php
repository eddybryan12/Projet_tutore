<?php
/**
 * Liste des pleins de carburant
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE, ROLE_CONDUCTEUR];
require_once __DIR__ . '/../inclusion/en_tete.php';

$page_title = "Liste des pleins de carburant";

// Paramètres de pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Filtres
$filtre_vehicule = isset($_GET['vehicule_id']) ? (int)$_GET['vehicule_id'] : null;
$filtre_conducteur = isset($_GET['conducteur_id']) ? (int)$_GET['conducteur_id'] : null;
$date_debut = isset($_GET['date_debut']) ? $_GET['date_debut'] : null;
$date_fin = isset($_GET['date_fin']) ? $_GET['date_fin'] : null;

try {
    // Construction de la requête
    $sql = "SELECT cp.*, v.immatriculation, c.nom, c.prenom 
            FROM carburant_pleins cp
            LEFT JOIN vehicules v ON cp.vehicule_id = v.id
            LEFT JOIN conducteurs c ON cp.conducteur_id = c.id
            WHERE 1=1";
    $params = [];
    
    if ($filtre_vehicule) {
        $sql .= " AND cp.vehicule_id = :vehicule_id";
        $params[':vehicule_id'] = $filtre_vehicule;
    }
    
    if ($filtre_conducteur) {
        $sql .= " AND cp.conducteur_id = :conducteur_id";
        $params[':conducteur_id'] = $filtre_conducteur;
    }
    
    if ($date_debut) {
        $sql .= " AND cp.date_plein >= :date_debut";
        $params[':date_debut'] = $date_debut;
    }
    
    if ($date_fin) {
        $sql .= " AND cp.date_plein <= :date_fin";
        $params[':date_fin'] = $date_fin;
    }
    
    // Compter le total
    $sqlCount = str_replace("SELECT cp.*, v.immatriculation, c.nom, c.prenom", "SELECT COUNT(*) as total", $sql);
    $stmtCount = $pdo->prepare($sqlCount);
    $stmtCount->execute($params);
    $total = $stmtCount->fetch()['total'];
    
    // Récupérer les données
    $sql .= " ORDER BY cp.date_plein DESC LIMIT :offset, :limit";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $pleins = $stmt->fetchAll();
    
    // Récupérer les listes pour les filtres
    $stmtVehicules = $pdo->query("SELECT id, immatriculation FROM vehicules ORDER BY immatriculation");
    $vehicules = $stmtVehicules->fetchAll();
    
    $stmtConducteurs = $pdo->query("SELECT id, nom, prenom FROM conducteurs ORDER BY nom, prenom");
    $conducteurs = $stmtConducteurs->fetchAll();
    
    // Statistiques
    $stmtStats = $pdo->query("SELECT 
        COUNT(*) as total,
        SUM(quantite_litres) as total_litres,
        SUM(montant) as total_montant,
        AVG(consommation_calculee) as moyenne_conso
        FROM carburant_pleins");
    $stats = $stmtStats->fetch();
    
} catch (PDOException $e) {
    $pleins = [];
    $total = 0;
    $erreur_sql = "Erreur lors de la récupération des pleins.";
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
                        <div class="stat-label">Nombre de pleins</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo number_format($stats['total_litres'], 0, ',', ' '); ?> L</div>
                        <div class="stat-label">Total carburant</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo formaterCFA($stats['total_montant']); ?></div>
                        <div class="stat-label">Dépense totale</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo number_format($stats['moyenne_conso'], 2, ',', ' '); ?> L</div>
                        <div class="stat-label">Conso moyenne (L/100km)</div>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-gas-pump"></i> Liste des pleins</h4>
                    <?php if (aRole(ROLE_ADMINISTRATEUR) || aRole(ROLE_GESTIONNAIRE)): ?>
                    <a href="ajouter_plein.php" class="btn btn-success">
                        <i class="fas fa-plus"></i> Nouveau plein
                    </a>
                    <?php endif; ?>
                    <a href="exporter_pdf_carburant.php" class="btn btn-danger">
                        <i class="fas fa-file-pdf"></i> Export PDF
                    </a>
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
                            <div class="col-md-3">
                                <select name="conducteur_id" class="form-control">
                                    <option value="">Tous conducteurs</option>
                                    <?php foreach ($conducteurs as $cond): ?>
                                    <option value="<?php echo $cond['id']; ?>" <?php echo $filtre_conducteur == $cond['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cond['prenom'] . ' ' . $cond['nom']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <input type="date" name="date_debut" class="form-control" placeholder="Date début" value="<?php echo $date_debut; ?>">
                            </div>
                            <div class="col-md-2">
                                <input type="date" name="date_fin" class="form-control" placeholder="Date fin" value="<?php echo $date_fin; ?>">
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-filter"></i> Filtrer
                                </button>
                                <a href="liste_pleins.php" class="btn btn-secondary">
                                    <i class="fas fa-undo"></i>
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
                                        <th>Conducteur</th>
                                        <th>Quantité (L)</th>
                                        <th>Montant</th>
                                        <th>Kilométrage</th>
                                        <th>Conso (L/100km)</th>
                                        <th>Reçu</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($pleins)): ?>
                                    <tr>
                                        <td colspan="9" class="text-center">Aucun plein trouvé</td>
                                    </tr>
                                    <?php else: ?>
                                        <?php foreach ($pleins as $plein): ?>
                                        <tr class="<?php echo $plein['alerte_consommation'] ? 'table-warning' : ''; ?>">
                                            <td><?php echo formaterDate($plein['date_plein']); ?></td>
                                            <td><?php echo htmlspecialchars($plein['immatriculation']); ?></td>
                                            <td><?php echo htmlspecialchars($plein['prenom'] . ' ' . $plein['nom']); ?></td>
                                            <td><?php echo number_format($plein['quantite_litres'], 2, ',', ' '); ?> L</td>
                                            <td><?php echo formaterCFA($plein['montant']); ?></td>
                                            <td><?php echo number_format($plein['kilometrage'], 0, ',', ' '); ?> km</td>
                                            <td>
                                                <?php if ($plein['consommation_calculee']): ?>
                                                    <?php echo number_format($plein['consommation_calculee'], 2, ',', ' '); ?> L
                                                    <?php if ($plein['alerte_consommation']): ?>
                                                        <i class="fas fa-exclamation-triangle text-warning" title="Consommation anormale"></i>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    -
                                                <?php endif; ?>
                                             </td>
                                            <td>
                                                <?php if ($plein['recu_fichier']): ?>
                                                    <a href="<?php echo URL_BASE; ?>ressources/uploads/recus_carburant/<?php echo $plein['recu_fichier']; ?>" target="_blank" class="btn btn-sm btn-success">
                                                        <i class="fas fa-file-pdf"></i>
                                                    </a>
                                                <?php else: ?>
                                                    -
                                                <?php endif; ?>
                                             </td>
                                            <td>
                                                <a href="modifier_plein.php?id=<?php echo $plein['id']; ?>" class="btn btn-sm btn-warning">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="supprimer_plein.php?id=<?php echo $plein['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Supprimer ce plein ?')">
                                                    <i class="fas fa-trash"></i>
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
                                    <a class="page-link" href="?page=<?php echo $i; ?>&vehicule_id=<?php echo $filtre_vehicule; ?>&conducteur_id=<?php echo $filtre_conducteur; ?>&date_debut=<?php echo $date_debut; ?>&date_fin=<?php echo $date_fin; ?>">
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