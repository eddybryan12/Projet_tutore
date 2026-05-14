<?php
/**
 * Liste des utilisateurs (admin uniquement)
 */

require_once __DIR__ . '/../../inclusion/controle_acces.php';
$roles_requis = ROLE_ADMINISTRATEUR;
require_once __DIR__ . '/../../inclusion/en_tete.php';

$page_title = "Gestion des utilisateurs";

// Paramètres de pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 15;
$offset = ($page - 1) * $limit;

// Filtres
$filtre_role = isset($_GET['role']) ? nettoyerString($_GET['role']) : null;
$filtre_actif = isset($_GET['actif']) ? $_GET['actif'] : null;
$recherche = isset($_GET['recherche']) ? nettoyerString($_GET['recherche']) : null;

try {
    // Construction de la requête
    $sql = "SELECT * FROM utilisateurs WHERE 1=1";
    $params = [];
    
    if ($filtre_role) {
        $sql .= " AND role = :role";
        $params[':role'] = $filtre_role;
    }
    
    if ($filtre_actif !== null && $filtre_actif !== '') {
        $sql .= " AND actif = :actif";
        $params[':actif'] = (int)$filtre_actif;
    }
    
    if ($recherche) {
        $sql .= " AND (nom LIKE :recherche OR prenom LIKE :recherche OR email LIKE :recherche)";
        $params[':recherche'] = "%$recherche%";
    }
    
    // Compter le total
    $sqlCount = str_replace("SELECT *", "SELECT COUNT(*) as total", $sql);
    $stmtCount = $pdo->prepare($sqlCount);
    $stmtCount->execute($params);
    $total = $stmtCount->fetch()['total'];
    
    // Récupérer les données
    $sql .= " ORDER BY date_creation DESC LIMIT :offset, :limit";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $utilisateurs = $stmt->fetchAll();
    
    // Statistiques
    $stmtStats = $pdo->query("SELECT 
        SUM(CASE WHEN role = 'administrateur' THEN 1 ELSE 0 END) as admins,
        SUM(CASE WHEN role = 'gestionnaire' THEN 1 ELSE 0 END) as gestionnaires,
        SUM(CASE WHEN role = 'conducteur' THEN 1 ELSE 0 END) as conducteurs,
        SUM(CASE WHEN actif = 1 THEN 1 ELSE 0 END) as actifs,
        SUM(CASE WHEN actif = 0 THEN 1 ELSE 0 END) as inactifs
        FROM utilisateurs");
    $stats = $stmtStats->fetch();
    
} catch (PDOException $e) {
    $utilisateurs = [];
    $total = 0;
    $erreur_sql = "Erreur lors de la récupération des utilisateurs.";
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <!-- Statistiques -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['admins']; ?></div>
                        <div class="stat-label">Administrateurs</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['gestionnaires']; ?></div>
                        <div class="stat-label">Gestionnaires</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['conducteurs']; ?></div>
                        <div class="stat-label">Conducteurs</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['actifs']; ?></div>
                        <div class="stat-label">Comptes actifs</div>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-users"></i> Liste des utilisateurs</h4>
                    <a href="ajouter_utilisateur.php" class="btn btn-success">
                        <i class="fas fa-plus"></i> Nouvel utilisateur
                    </a>
                </div>
                <div class="card-body">
                    <!-- Filtres -->
                    <form method="GET" action="" class="mb-4">
                        <div class="row">
                            <div class="col-md-3">
                                <input type="text" name="recherche" class="form-control" placeholder="Rechercher..." value="<?php echo htmlspecialchars($recherche ?? ''); ?>">
                            </div>
                            <div class="col-md-2">
                                <select name="role" class="form-control">
                                    <option value="">Tous les rôles</option>
                                    <option value="administrateur" <?php echo $filtre_role == 'administrateur' ? 'selected' : ''; ?>>Administrateur</option>
                                    <option value="gestionnaire" <?php echo $filtre_role == 'gestionnaire' ? 'selected' : ''; ?>>Gestionnaire</option>
                                    <option value="conducteur" <?php echo $filtre_role == 'conducteur' ? 'selected' : ''; ?>>Conducteur</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <select name="actif" class="form-control">
                                    <option value="">Tous les statuts</option>
                                    <option value="1" <?php echo $filtre_actif === '1' ? 'selected' : ''; ?>>Actif</option>
                                    <option value="0" <?php echo $filtre_actif === '0' ? 'selected' : ''; ?>>Inactif</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-filter"></i> Filtrer
                                </button>
                            </div>
                            <div class="col-md-3 text-end">
                                <a href="liste_utilisateurs.php" class="btn btn-secondary">
                                    <i class="fas fa-undo"></i> Réinitialiser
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
                                        <th>Photo</th>
                                        <th>Nom & Prénom</th>
                                        <th>Email</th>
                                        <th>Téléphone</th>
                                        <th>Rôle</th>
                                        <th>Statut</th>
                                        <th>Dernier accès</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($utilisateurs)): ?>
                                        <tr>
                                            <td colspan="8" class="text-center">Aucun utilisateur trouvé</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($utilisateurs as $utilisateur): ?>
                                        <tr>
                                            <td>
                                                <img src="<?php echo URL_BASE; ?>ressources/images/photos_profil/<?php echo $utilisateur['photo_profil'] ?? 'default.png'; ?>" 
                                                     style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover;">
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($utilisateur['prenom'] . ' ' . $utilisateur['nom']); ?></strong>
                                            </td>
                                            <td><?php echo htmlspecialchars($utilisateur['email']); ?></td>
                                            <td><?php echo htmlspecialchars($utilisateur['telephone'] ?: '-'); ?></td>
                                            <td>
                                                <?php
                                                $badgeClass = '';
                                                $roleLabel = '';
                                                switch ($utilisateur['role']) {
                                                    case 'administrateur':
                                                        $badgeClass = 'badge-danger';
                                                        $roleLabel = 'Admin';
                                                        break;
                                                    case 'gestionnaire':
                                                        $badgeClass = 'badge-warning';
                                                        $roleLabel = 'Gestionnaire';
                                                        break;
                                                    default:
                                                        $badgeClass = 'badge-info';
                                                        $roleLabel = 'Conducteur';
                                                }
                                                ?>
                                                <span class="badge <?php echo $badgeClass; ?>"><?php echo $roleLabel; ?></span>
                                            </td>
                                            <td>
                                                <?php if ($utilisateur['actif']): ?>
                                                    <span class="badge badge-success">Actif</span>
                                                <?php else: ?>
                                                    <span class="badge badge-danger">Inactif</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php echo $utilisateur['dernier_acces'] ? formaterDate($utilisateur['dernier_acces'], true) : 'Jamais'; ?>
                                            </td>
                                            <td>
                                                <a href="profil_utilisateur.php?id=<?php echo $utilisateur['id']; ?>" class="btn btn-sm btn-info" title="Voir">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="modifier_utilisateur.php?id=<?php echo $utilisateur['id']; ?>" class="btn btn-sm btn-warning" title="Modifier">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <?php if ($utilisateur['actif']): ?>
                                                    <a href="desactiver_utilisateur.php?id=<?php echo $utilisateur['id']; ?>" class="btn btn-sm btn-secondary" title="Désactiver" onclick="return confirm('Désactiver ce compte ?')">
                                                        <i class="fas fa-ban"></i>
                                                    </a>
                                                <?php else: ?>
                                                    <a href="desactiver_utilisateur.php?id=<?php echo $utilisateur['id']; ?>&activer=1" class="btn btn-sm btn-success" title="Activer">
                                                        <i class="fas fa-check-circle"></i>
                                                    </a>
                                                <?php endif; ?>
                                                <?php if ($utilisateur['id'] != $_SESSION['utilisateur']['id']): ?>
                                                <a href="supprimer_utilisateur.php?id=<?php echo $utilisateur['id']; ?>" class="btn btn-sm btn-danger" title="Supprimer" onclick="return confirm('Supprimer définitivement cet utilisateur ?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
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
                                <li class="page-item <?php echo $page == 1 ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>&role=<?php echo urlencode($filtre_role ?? ''); ?>&actif=<?php echo $filtre_actif ?? ''; ?>&recherche=<?php echo urlencode($recherche ?? ''); ?>">Précédent</a>
                                </li>
                                <?php for ($i = 1; $i <= ceil($total / $limit); $i++): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>&role=<?php echo urlencode($filtre_role ?? ''); ?>&actif=<?php echo $filtre_actif ?? ''; ?>&recherche=<?php echo urlencode($recherche ?? ''); ?>"><?php echo $i; ?></a>
                                </li>
                                <?php endfor; ?>
                                <li class="page-item <?php echo $page == ceil($total / $limit) ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>&role=<?php echo urlencode($filtre_role ?? ''); ?>&actif=<?php echo $filtre_actif ?? ''; ?>&recherche=<?php echo urlencode($recherche ?? ''); ?>">Suivant</a>
                                </li>
                            </ul>
                        </nav>
                        <?php endif; ?>
                        
                        <div class="mt-3 text-muted">
                            Total : <?php echo $total; ?> utilisateur(s)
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