<?php
/**
 * Affichage du journal des connexions pour l'administrateur
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = ROLE_ADMINISTRATEUR;
require_once __DIR__ . '/../inclusion/en_tete.php';
require_once __DIR__ . '/../inclusion/barre_laterale.php';

$page_title = "Journal des connexions";

// Paramètres de pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Filtres
$filtre_utilisateur = isset($_GET['utilisateur_id']) ? (int)$_GET['utilisateur_id'] : null;
$filtre_action = isset($_GET['action']) ? nettoyerString($_GET['action']) : null;
$date_debut = isset($_GET['date_debut']) ? $_GET['date_debut'] : null;
$date_fin = isset($_GET['date_fin']) ? $_GET['date_fin'] : null;

try {
    // Construction de la requête
    $sql = "SELECT l.*, u.nom, u.prenom, u.email 
            FROM logs_systeme l
            LEFT JOIN utilisateurs u ON l.utilisateur_id = u.id
            WHERE (l.action LIKE '%connexion%' OR l.action LIKE '%déconnexion%' OR l.action LIKE '%tentative%')";
    
    $params = [];
    
    if ($filtre_utilisateur) {
        $sql .= " AND l.utilisateur_id = :utilisateur_id";
        $params[':utilisateur_id'] = $filtre_utilisateur;
    }
    
    if ($filtre_action) {
        $sql .= " AND l.action LIKE :action";
        $params[':action'] = "%$filtre_action%";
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
    
    // Récupérer la liste des utilisateurs pour le filtre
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
                    <h4><i class="fas fa-history"></i> Journal des connexions</h4>
                </div>
                <div class="card-body">
                    <!-- Filtres -->
                    <form method="GET" action="" class="mb-4">
                        <div class="row">
                            <div class="col-md-3">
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
                                <label>Action</label>
                                <select name="action" class="form-control">
                                    <option value="">Toutes</option>
                                    <option value="connexion" <?php echo $filtre_action == 'connexion' ? 'selected' : ''; ?>>Connexion</option>
                                    <option value="déconnexion" <?php echo $filtre_action == 'déconnexion' ? 'selected' : ''; ?>>Déconnexion</option>
                                    <option value="tentative" <?php echo $filtre_action == 'tentative' ? 'selected' : ''; ?>>Tentative échouée</option>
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
                            <div class="col-md-3">
                                <label>&nbsp;</label>
                                <div>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-filter"></i> Filtrer
                                    </button>
                                    <a href="journal_connexions.php" class="btn btn-secondary">
                                        <i class="fas fa-undo"></i> Réinitialiser
                                    </a>
                                </div>
                            </div>
                        </div>
                    </form>
                    
                    <?php if (isset($erreur_sql)): ?>
                        <div class="alert alert-danger"><?php echo $erreur_sql; ?></div>
                    <?php else: ?>
                        
                        <!-- Tableau des logs -->
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Date & heure</th>
                                        <th>Utilisateur</th>
                                        <th>Action</th>
                                        <th>IP Adresse</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($logs)): ?>
                                    <tr>
                                        <td colspan="4" class="text-center">Aucune connexion trouvée</td>
                                    </tr>
                                    <?php else: ?>
                                    <?php foreach ($logs as $log): ?>
                                    <tr>
                                        <td><?php echo formaterDate($log['date_action'], true); ?></td>
                                        <td>
                                            <?php if ($log['utilisateur_id']): ?>
                                                <?php echo htmlspecialchars($log['prenom'] . ' ' . $log['nom']); ?>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($log['email']); ?></small>
                                            <?php else: ?>
                                                <span class="text-muted">Utilisateur inconnu</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (strpos($log['action'], 'Connexion réussie') !== false): ?>
                                                <span class="badge badge-success">CONNEXION RÉUSSIE</span>
                                            <?php elseif (strpos($log['action'], 'Déconnexion') !== false): ?>
                                                <span class="badge badge-info">DÉCONNEXION</span>
                                            <?php elseif (strpos($log['action'], 'Tentative') !== false): ?>
                                                <span class="badge badge-danger">TENTATIVE ÉCHOUÉE</span>
                                            <?php else: ?>
                                                <?php echo htmlspecialchars($log['action']); ?>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($log['ip_adresse'] ?: '-'); ?></td>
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
                                    <a class="page-link" href="?page=<?php echo $i; ?><?php echo $filtre_utilisateur ? '&utilisateur_id=' . $filtre_utilisateur : ''; ?><?php echo $filtre_action ? '&action=' . urlencode($filtre_action) : ''; ?><?php echo $date_debut ? '&date_debut=' . $date_debut : ''; ?><?php echo $date_fin ? '&date_fin=' . $date_fin : ''; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                                <?php endfor; ?>
                            </ul>
                        </nav>
                        <?php endif; ?>
                        
                        <div class="mt-3">
                            <strong>Total des connexions :</strong> <?php echo $total; ?>
                        </div>
                        
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../inclusion/pied_page.php';
?>