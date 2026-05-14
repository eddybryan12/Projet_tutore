<?php
/**
 * Liste des amendes
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];
require_once __DIR__ . '/../inclusion/en_tete.php';

$page_title = "Liste des amendes";

// Paramètres de pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Filtres
$filtre_vehicule = isset($_GET['vehicule_id']) ? (int)$_GET['vehicule_id'] : null;
$filtre_conducteur = isset($_GET['conducteur_id']) ? (int)$_GET['conducteur_id'] : null;
$filtre_statut = isset($_GET['statut']) ? nettoyerString($_GET['statut']) : null;
$filtre_responsabilite = isset($_GET['responsabilite']) ? nettoyerString($_GET['responsabilite']) : null;

try {
    // Construction de la requête
    $sql = "SELECT a.*, v.immatriculation, c.nom, c.prenom 
            FROM amendes a
            LEFT JOIN vehicules v ON a.vehicule_id = v.id
            LEFT JOIN conducteurs c ON a.conducteur_id = c.id
            WHERE 1=1";
    $params = [];
    
    if ($filtre_vehicule) {
        $sql .= " AND a.vehicule_id = :vehicule_id";
        $params[':vehicule_id'] = $filtre_vehicule;
    }
    
    if ($filtre_conducteur) {
        $sql .= " AND a.conducteur_id = :conducteur_id";
        $params[':conducteur_id'] = $filtre_conducteur;
    }
    
    if ($filtre_statut) {
        $sql .= " AND a.statut = :statut";
        $params[':statut'] = $filtre_statut;
    }
    
    if ($filtre_responsabilite) {
        $sql .= " AND a.responsabilite = :responsabilite";
        $params[':responsabilite'] = $filtre_responsabilite;
    }
    
    // Compter le total
    $sqlCount = str_replace("SELECT a.*, v.immatriculation, c.nom, c.prenom", "SELECT COUNT(*) as total", $sql);
    $stmtCount = $pdo->prepare($sqlCount);
    $stmtCount->execute($params);
    $total = $stmtCount->fetch()['total'];
    
    // Récupérer les données
    $sql .= " ORDER BY a.date_amende DESC LIMIT :offset, :limit";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $amendes = $stmt->fetchAll();
    
    // Récupérer les listes pour les filtres
    $stmtVehicules = $pdo->query("SELECT id, immatriculation FROM vehicules ORDER BY immatriculation");
    $vehicules = $stmtVehicules->fetchAll();
    
    $stmtConducteurs = $pdo->query("SELECT id, nom, prenom FROM conducteurs ORDER BY nom, prenom");
    $conducteurs = $stmtConducteurs->fetchAll();
    
    // Statistiques
    $stmtStats = $pdo->query("SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN statut = 'payee' THEN 1 ELSE 0 END) as payees,
        SUM(CASE WHEN statut = 'impayee' THEN 1 ELSE 0 END) as impayees,
        SUM(CASE WHEN responsabilite = 'conducteur' THEN 1 ELSE 0 END) as resp_conducteur,
        SUM(CASE WHEN responsabilite = 'institution' THEN 1 ELSE 0 END) as resp_institution,
        SUM(montant) as montant_total,
        SUM(CASE WHEN statut = 'impayee' THEN montant ELSE 0 END) as montant_impaye
        FROM amendes");
    $stats = $stmtStats->fetch();
    
} catch (PDOException $e) {
    $amendes = [];
    $total = 0;
    $erreur_sql = "Erreur lors de la récupération des amendes.";
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <!-- Statistiques -->
            <div class="row mb-4">
                <div class="col-md-2">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['total']; ?></div>
                        <div class="stat-label">Total amendes</div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="stat-card" style="border-left: 4px solid #27ae60;">
                        <div class="stat-number"><?php echo $stats['payees']; ?></div>
                        <div class="stat-label">Payées</div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="stat-card" style="border-left: 4px solid #e74c3c;">
                        <div class="stat-number"><?php echo $stats['impayees']; ?></div>
                        <div class="stat-label">Impayées</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo formaterCFA($stats['montant_total']); ?></div>
                        <div class="stat-label">Montant total</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo formaterCFA($stats['montant_impaye']); ?></div>
                        <div class="stat-label">Montant impayé</div>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-gavel"></i> Liste des amendes</h4>
                    <a href="ajouter_amende.php" class="btn btn-success">
                        <i class="fas fa-plus"></i> Nouvelle amende
                    </a>
                    <a href="repartition_responsabilite.php" class="btn btn-info">
                        <i class="fas fa-chart-pie"></i> Répartition
                    </a>
                </div>
                <div class="card-body">
                    <!-- Filtres -->
                    <form method="GET" action="" class="mb-4">
                        <div class="row">
                            <div class="col-md-2">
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
                                <select name="statut" class="form-control">
                                    <option value="">Tous statuts</option>
                                    <option value="payee" <?php echo $filtre_statut == 'payee' ? 'selected' : ''; ?>>Payée</option>
                                    <option value="impayee" <?php echo $filtre_statut == 'impayee' ? 'selected' : ''; ?>>Impayée</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <select name="responsabilite" class="form-control">
                                    <option value="">Toutes responsabilités</option>
                                    <option value="conducteur" <?php echo $filtre_responsabilite == 'conducteur' ? 'selected' : ''; ?>>Conducteur</option>
                                    <option value="institution" <?php echo $filtre_responsabilite == 'institution' ? 'selected' : ''; ?>>Institution</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-filter"></i> Filtrer
                                </button>
                            </div>
                            <div class="col-md-2 text-end">
                                <a href="liste_amendes.php" class="btn btn-secondary">
                                    <i class="fas fa-undo"></i> Réinitialiser
                                </a>
                            </div>
                        </div>
                    </form>
                    
                    <?php if (isset($erreur_sql)): ?>
                        <div class="alert alert-danger"><?php echo $erreur_sql; ?></div>
                    <?php else: ?>
                        
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Véhicule</th>
                                        <th>Conducteur</th>
                                        <th>Motif</th>
                                        <th>Montant</th>
                                        <th>Statut</th>
                                        <th>Responsabilité</th>
                                        <th>Justificatif</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($amendes)): ?>
                                    <tr>
                                        <td colspan="9" class="text-center">Aucune amende trouvée</td>
                                    </tr>
                                    <?php else: ?>
                                        <?php foreach ($amendes as $amende): ?>
                                        <tr class="<?php echo $amende['statut'] == 'impayee' ? 'table-danger' : ''; ?>">
                                            <td><?php echo formaterDate($amende['date_amende']); ?></td>
                                            <td><?php echo htmlspecialchars($amende['immatriculation']); ?></td>
                                            <td><?php echo htmlspecialchars($amende['prenom'] . ' ' . $amende['nom']); ?></td>
                                            <td><?php echo htmlspecialchars(substr($amende['motif'], 0, 50)) . (strlen($amende['motif']) > 50 ? '...' : ''); ?></td>
                                            <td><?php echo formaterCFA($amende['montant']); ?></td>
                                            <td>
                                                <?php if ($amende['statut'] == 'payee'): ?>
                                                    <span class="badge badge-success">Payée</span>
                                                <?php else: ?>
                                                    <span class="badge badge-danger">Impayée</span>
                                                <?php endif; ?>
                                             </td>
                                            <td>
                                                <?php if ($amende['responsabilite'] == 'conducteur'): ?>
                                                    <span class="badge badge-warning">Conducteur</span>
                                                <?php else: ?>
                                                    <span class="badge badge-info">Institution</span>
                                                <?php endif; ?>
                                             </td>
                                            <td>
                                                <?php if ($amende['justificatif']): ?>
                                                    <a href="<?php echo URL_BASE; ?>ressources/uploads/justificatifs_amendes/<?php echo $amende['justificatif']; ?>" target="_blank" class="btn btn-sm btn-success">
                                                        <i class="fas fa-file-pdf"></i>
                                                    </a>
                                                <?php else: ?>
                                                    -
                                                <?php endif; ?>
                                             </td>
                                            <td>
                                                <a href="modifier_amende.php?id=<?php echo $amende['id']; ?>" class="btn btn-sm btn-warning">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <?php if ($amende['statut'] == 'impayee'): ?>
                                                <a href="marquer_payee.php?id=<?php echo $amende['id']; ?>" class="btn btn-sm btn-success" onclick="return confirm('Marquer cette amende comme payée ?')">
                                                    <i class="fas fa-check"></i>
                                                </a>
                                                <?php endif; ?>
                                                <a href="generer_recu_amende.php?id=<?php echo $amende['id']; ?>" class="btn btn-sm btn-primary">
                                                    <i class="fas fa-print"></i>
                                                </a>
                                                <a href="supprimer_amende.php?id=<?php echo $amende['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Supprimer cette amende ?')">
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
                                    <a class="page-link" href="?page=<?php echo $i; ?>&vehicule_id=<?php echo $filtre_vehicule; ?>&conducteur_id=<?php echo $filtre_conducteur; ?>&statut=<?php echo $filtre_statut; ?>&responsabilite=<?php echo $filtre_responsabilite; ?>">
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