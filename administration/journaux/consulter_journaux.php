<?php
/**
 * Consultation des journaux système (admin uniquement)
 */

require_once __DIR__ . '/../../inclusion/controle_acces.php';
$roles_requis = ROLE_ADMINISTRATEUR;
require_once __DIR__ . '/../../inclusion/en_tete.php';

$page_title = "Journaux système";

// Paramètres de pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 30;
$offset = ($page - 1) * $limit;

// Filtres
$filtre_action = isset($_GET['action']) ? nettoyerString($_GET['action']) : null;
$filtre_table = isset($_GET['table']) ? nettoyerString($_GET['table']) : null;
$filtre_utilisateur = isset($_GET['utilisateur_id']) ? (int)$_GET['utilisateur_id'] : null;
$date_debut = isset($_GET['date_debut']) ? $_GET['date_debut'] : null;
$date_fin = isset($_GET['date_fin']) ? $_GET['date_fin'] : null;

try {
    // Construction de la requête
    $sql = "SELECT l.*, u.nom, u.prenom, u.email 
            FROM logs_systeme l
            LEFT JOIN utilisateurs u ON l.utilisateur_id = u.id
            WHERE 1=1";
    $params = [];
    
    if ($filtre_action) {
        $sql .= " AND l.action LIKE :action";
        $params[':action'] = "%$filtre_action%";
    }
    
    if ($filtre_table) {
        $sql .= " AND l.table_concernee = :table";
        $params[':table'] = $filtre_table;
    }
    
    if ($filtre_utilisateur) {
        $sql .= " AND l.utilisateur_id = :utilisateur_id";
        $params[':utilisateur_id'] = $filtre_utilisateur;
    }
    
    if ($date_debut) {
        $sql .= " AND DATE(l.date_action) >= :date_debut";
        $params[':date_debut'] = $date_debut;
    }
    
    if ($date_fin) {
        $sql .= " AND DATE(l.date_action) <= :date_fin";
        $params[':date_fin'] = $date_fin;
    }
    
    // Compter le total
    $sqlCount = str_replace("SELECT l.*, u.nom, u.prenom, u.email", "SELECT COUNT(*) as total", $sql);
    $stmtCount = $pdo->prepare($sqlCount);
    $stmtCount->execute($params);
    $total = $stmtCount->fetch()['total'];
    
    // Récupérer les données
    $sql .= " ORDER BY l.date_action DESC LIMIT :offset, :limit";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $logs = $stmt->fetchAll();
    
    // Récupérer la liste des tables pour le filtre
    $stmtTables = $pdo->query("SHOW TABLES");
    $tables = $stmtTables->fetchAll(PDO::FETCH_COLUMN);
    
    // Récupérer la liste des utilisateurs
    $stmtUsers = $pdo->query("SELECT id, nom, prenom, email FROM utilisateurs ORDER BY nom, prenom");
    $utilisateurs = $stmtUsers->fetchAll();
    
} catch (PDOException $e) {
    $logs = [];
    $total = 0;
    $erreur_sql = "Erreur lors de la récupération des logs.";
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-history"></i> Journaux système</h4>
                </div>
                <div class="card-body">
                    <!-- Filtres -->
                    <form method="GET" action="" class="mb-4">
                        <div class="row">
                            <div class="col-md-3">
                                <label>Action</label>
                                <input type="text" name="action" class="form-control" placeholder="Rechercher une action..." value="<?php echo htmlspecialchars($filtre_action ?? ''); ?>">
                            </div>
                            <div class="col-md-2">
                                <label>Table</label>
                                <select name="table" class="form-control">
                                    <option value="">Toutes</option>
                                    <?php foreach ($tables as $table): ?>
                                    <option value="<?php echo $table; ?>" <?php echo $filtre_table == $table ? 'selected' : ''; ?>><?php echo $table; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label>Utilisateur</label>
                                <select name="utilisateur_id" class="form-control">
                                    <option value="">Tous</option>
                                    <?php foreach ($utilisateurs as $user): ?>
                                    <option value="<?php echo $user['id']; ?>" <?php echo $filtre_utilisateur == $user['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($user['prenom'] . ' ' . $user['nom']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label>Date début</label>
                                <input type="date" name="date_debut" class="form-control" value="<?php echo $date_debut; ?>">
                            </div>
                            <div class="col-md-2">
                                <label>Date fin</label>
                                <input type="date" name="date_fin" class="form-control" value="<?php echo $date_fin; ?>">
                            </div>
                            <div class="col-md-1">
                                <label>&nbsp;</label>
                                <button type="submit" class="btn btn-primary btn-block">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </div>
                    </form>
                    
                    <?php if (isset($erreur_sql)): ?>
                        <div class="alert alert-danger"><?php echo $erreur_sql; ?></div>
                    <?php else: ?>
                        
                        <!-- Tableau -->
                        <div class="table-responsive">
                            <table class="table table-striped table-sm">
                                <thead>
                                    <tr>
                                        <th>Date & heure</th>
                                        <th>Utilisateur</th>
                                        <th>Action</th>
                                        <th>Table</th>
                                        <th>ID enreg.</th>
                                        <th>IP</th>
                                        <th>Détails</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($logs)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center">Aucun log trouvé</td>
                                    </tr>
                                    <?php else: ?>
                                        <?php foreach ($logs as $log): ?>
                                        <tr>
                                            <td><small><?php echo formaterDate($log['date_action'], true); ?></small></td>
                                            <td>
                                                <?php if ($log['utilisateur_id']): ?>
                                                    <?php echo htmlspecialchars($log['prenom'] . ' ' . $log['nom']); ?>
                                                <?php else: ?>
                                                    <span class="text-muted">Système</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><small><?php echo htmlspecialchars($log['action']); ?></small></td>
                                            <td><?php echo htmlspecialchars($log['table_concernee'] ?: '-'); ?></td>
                                            <td><?php echo $log['enregistrement_id'] ?: '-'; ?></td>
                                            <td><small><?php echo htmlspecialchars($log['ip_adresse'] ?: '-'); ?></small></td>
                                            <td>
                                                <?php if ($log['ancienne_valeur'] || $log['nouvelle_valeur']): ?>
                                                <button type="button" class="btn btn-sm btn-info" data-toggle="modal" data-target="#modalDetails<?php echo $log['id']; ?>">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                
                                                <!-- Modal Détails -->
                                                <div class="modal fade" id="modalDetails<?php echo $log['id']; ?>" tabindex="-1">
                                                    <div class="modal-dialog modal-lg">
                                                        <div class="modal-content">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title">Détails du log #<?php echo $log['id']; ?></h5>
                                                                <button type="button" class="close" data-dismiss="modal">&times;</button>
                                                            </div>
                                                            <div class="modal-body">
                                                                <h6>Ancienne valeur:</h6>
                                                                <pre><?php echo json_encode(json_decode($log['ancienne_valeur'] ?? 'null'), JSON_PRETTY_PRINT); ?></pre>
                                                                <h6>Nouvelle valeur:</h6>
                                                                <pre><?php echo json_encode(json_decode($log['nouvelle_valeur'] ?? 'null'), JSON_PRETTY_PRINT); ?></pre>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <?php else: ?>
                                                    -
                                                <?php endif; ?>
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
                                    <a class="page-link" href="?page=<?php echo $i; ?>&action=<?php echo urlencode($filtre_action ?? ''); ?>&table=<?php echo urlencode($filtre_table ?? ''); ?>&utilisateur_id=<?php echo $filtre_utilisateur; ?>&date_debut=<?php echo $date_debut; ?>&date_fin=<?php echo $date_fin; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                                <?php endfor; ?>
                            </ul>
                        </nav>
                        <?php endif; ?>
                        
                        <div class="mt-3">
                            <strong>Total des logs :</strong> <?php echo number_format($total, 0, ',', ' '); ?>
                        </div>
                        
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../../inclusion/pied_page.php';
?>