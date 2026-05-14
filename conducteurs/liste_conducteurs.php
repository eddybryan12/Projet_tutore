<?php
/**
 * Liste des conducteurs
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE, ROLE_CONDUCTEUR];
require_once __DIR__ . '/../inclusion/en_tete.php';

$page_title = "Liste des conducteurs";

// Paramètres de pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 15;
$offset = ($page - 1) * $limit;

// Filtres
$filtre_bloque = isset($_GET['bloque']) ? $_GET['bloque'] : null;
$recherche = isset($_GET['recherche']) ? nettoyerString($_GET['recherche']) : null;

try {
    // Construction de la requête
    $sql = "SELECT c.*, 
            (SELECT COUNT(*) FROM missions WHERE conducteur_id = c.id AND statut = 'en cours') as missions_en_cours
            FROM conducteurs c WHERE 1=1";
    $params = [];
    
    if ($filtre_bloque !== null && $filtre_bloque !== '') {
        $sql .= " AND c.bloque = :bloque";
        $params[':bloque'] = (int)$filtre_bloque;
    }
    
    if ($recherche) {
        $sql .= " AND (c.nom LIKE :recherche OR c.prenom LIKE :recherche OR c.email LIKE :recherche OR c.numero_permis LIKE :recherche)";
        $params[':recherche'] = "%$recherche%";
    }
    
    // Compter le total - Version corrigée
    $sqlCount = "SELECT COUNT(*) as total FROM conducteurs c WHERE 1=1";
    $countParams = [];
    
    if ($filtre_bloque !== null && $filtre_bloque !== '') {
        $sqlCount .= " AND c.bloque = :bloque";
        $countParams[':bloque'] = (int)$filtre_bloque;
    }
    
    if ($recherche) {
        $sqlCount .= " AND (c.nom LIKE :recherche OR c.prenom LIKE :recherche OR c.email LIKE :recherche OR c.numero_permis LIKE :recherche)";
        $countParams[':recherche'] = "%$recherche%";
    }
    
    $stmtCount = $pdo->prepare($sqlCount);
    foreach ($countParams as $key => $value) {
        $stmtCount->bindValue($key, $value);
    }
    $stmtCount->execute();
    $countResult = $stmtCount->fetch();
    $total = isset($countResult['total']) ? (int)$countResult['total'] : 0;
    
    // Récupérer les données
    $sql .= " ORDER BY c.date_creation DESC LIMIT :offset, :limit";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $conducteurs = $stmt->fetchAll();
    
    // Statistiques - Version corrigée avec COALESCE
    $stmtStats = $pdo->query("SELECT 
        COALESCE(COUNT(*), 0) as total,
        COALESCE(SUM(CASE WHEN bloque = 0 THEN 1 ELSE 0 END), 0) as actifs,
        COALESCE(SUM(CASE WHEN bloque = 1 THEN 1 ELSE 0 END), 0) as bloques,
        COALESCE(SUM(CASE WHEN DATE_ADD(date_visite_medicale, INTERVAL 5 YEAR) < DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END), 0) as expiration_proche
        FROM conducteurs");
    $stats = $stmtStats->fetch();
    
    // S'assurer que toutes les clés existent
    if (!$stats) {
        $stats = [
            'total' => 0,
            'actifs' => 0,
            'bloques' => 0,
            'expiration_proche' => 0
        ];
    }
    
} catch (PDOException $e) {
    $conducteurs = [];
    $total = 0;
    $stats = [
        'total' => 0,
        'actifs' => 0,
        'bloques' => 0,
        'expiration_proche' => 0
    ];
    $erreur_sql = "Erreur lors de la récupération des conducteurs: " . $e->getMessage();
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <!-- Statistiques -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo isset($stats['total']) ? $stats['total'] : 0; ?></div>
                        <div class="stat-label">Total conducteurs</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card" style="border-left: 4px solid #27ae60;">
                        <div class="stat-number"><?php echo isset($stats['actifs']) ? $stats['actifs'] : 0; ?></div>
                        <div class="stat-label">Actifs</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card" style="border-left: 4px solid #e74c3c;">
                        <div class="stat-number"><?php echo isset($stats['bloques']) ? $stats['bloques'] : 0; ?></div>
                        <div class="stat-label">Bloqués</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card" style="border-left: 4px solid #f39c12;">
                        <div class="stat-number"><?php echo isset($stats['expiration_proche']) ? $stats['expiration_proche'] : 0; ?></div>
                        <div class="stat-label">Expiration visite médicale</div>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-users"></i> Liste des conducteurs</h4>
                    <?php if (aRole(ROLE_ADMINISTRATEUR) || aRole(ROLE_GESTIONNAIRE)): ?>
                    <a href="ajouter_conducteur.php" class="btn btn-success">
                        <i class="fas fa-plus"></i> Nouveau conducteur
                    </a>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <!-- Filtres -->
                    <form method="GET" action="" class="mb-4">
                        <div class="row">
                            <div class="col-md-4">
                                <input type="text" name="recherche" class="form-control" placeholder="Rechercher..." value="<?php echo htmlspecialchars($recherche ?? ''); ?>">
                            </div>
                            <div class="col-md-2">
                                <select name="bloque" class="form-control">
                                    <option value="">Tous statuts</option>
                                    <option value="0" <?php echo $filtre_bloque === '0' ? 'selected' : ''; ?>>Actif</option>
                                    <option value="1" <?php echo $filtre_bloque === '1' ? 'selected' : ''; ?>>Bloqué</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-filter"></i> Filtrer
                                </button>
                            </div>
                            <div class="col-md-4 text-end">
                                <a href="liste_conducteurs.php" class="btn btn-secondary">
                                    <i class="fas fa-undo"></i> Réinitialiser
                                </a>
                                <a href="alertes_conducteurs.php" class="btn btn-warning">
                                    <i class="fas fa-bell"></i> Alertes
                                </a>
                            </div>
                        </div>
                    </form>
                    
                    <?php if (isset($erreur_sql)): ?>
                        <div class="alert alert-danger"><?php echo $erreur_sql; ?></div>
                    <?php endif; ?>
                    
                    <?php if (empty($conducteurs)): ?>
                        <div class="alert alert-info text-center">
                            <i class="fas fa-info-circle"></i> Aucun conducteur trouvé.
                            <?php if (aRole(ROLE_ADMINISTRATEUR) || aRole(ROLE_GESTIONNAIRE)): ?>
                            <a href="ajouter_conducteur.php" class="alert-link">Ajoutez votre premier conducteur</a>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                    
                    <!-- Tableau -->
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Nom & Prénom</th>
                                    <th>N° Permis</th>
                                    <th>Catégorie</th>
                                    <th>Email / Téléphone</th>
                                    <th>Visite médicale</th>
                                    <th>Statut</th>
                                    <th>Missions</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($conducteurs as $conducteur): ?>
                                <tr class="<?php echo $conducteur['bloque'] ? 'table-danger' : ''; ?>">
                                    <td>
                                        <strong><?php echo htmlspecialchars($conducteur['prenom'] . ' ' . $conducteur['nom']); ?></strong>
                                    </td>
                                    <td><?php echo htmlspecialchars($conducteur['numero_permis']); ?></td>
                                    <td><?php echo htmlspecialchars($conducteur['categorie_permis']); ?></td>
                                    <td>
                                        <?php echo htmlspecialchars($conducteur['email']); ?><br>
                                        <small><?php echo htmlspecialchars($conducteur['telephone']); ?></small>
                                      </td>
                                    <td>
                                        <?php 
                                        $expiration = date('Y-m-d', strtotime($conducteur['date_visite_medicale'] . ' +5 years'));
                                        $class = strtotime($expiration) < strtotime('+30 days') ? 'text-danger' : '';
                                        ?>
                                        <span class="<?php echo $class; ?>">
                                            <?php echo formaterDate($conducteur['date_visite_medicale']); ?><br>
                                            <small>Valable jusqu'au <?php echo formaterDate($expiration); ?></small>
                                        </span>
                                      </td>
                                    <td>
                                        <?php if ($conducteur['bloque']): ?>
                                            <span class="badge badge-danger">Bloqué</span>
                                        <?php else: ?>
                                            <span class="badge badge-success">Actif</span>
                                        <?php endif; ?>
                                      </td>
                                    <td>
                                        <?php echo isset($conducteur['missions_en_cours']) ? $conducteur['missions_en_cours'] : 0; ?> en cours
                                      </td>
                                    <td>
                                        <a href="historique_missions.php?id=<?php echo $conducteur['id']; ?>" class="btn btn-sm btn-info" title="Historique">
                                            <i class="fas fa-history"></i>
                                        </a>
                                        <?php if (aRole(ROLE_ADMINISTRATEUR) || aRole(ROLE_GESTIONNAIRE)): ?>
                                        <a href="modifier_conducteur.php?id=<?php echo $conducteur['id']; ?>" class="btn btn-sm btn-warning" title="Modifier">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="affecter_vehicule.php?id=<?php echo $conducteur['id']; ?>" class="btn btn-sm btn-primary" title="Affecter véhicule">
                                            <i class="fas fa-car"></i>
                                        </a>
                                        <?php if ($conducteur['bloque']): ?>
                                            <a href="bloquer_conducteur.php?id=<?php echo $conducteur['id']; ?>&debloquer=1" class="btn btn-sm btn-success" title="Débloquer">
                                                <i class="fas fa-unlock"></i>
                                            </a>
                                        <?php else: ?>
                                            <a href="bloquer_conducteur.php?id=<?php echo $conducteur['id']; ?>" class="btn btn-sm btn-secondary" title="Bloquer" onclick="return confirm('Bloquer ce conducteur ?')">
                                                <i class="fas fa-lock"></i>
                                            </a>
                                        <?php endif; ?>
                                        <a href="supprimer_conducteur.php?id=<?php echo $conducteur['id']; ?>" class="btn btn-sm btn-danger" title="Supprimer" onclick="return confirm('Supprimer ce conducteur ?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                        <?php endif; ?>
                                      </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if ($total > $limit): ?>
                    <nav>
                        <ul class="pagination justify-content-center">
                            <?php for ($i = 1; $i <= ceil($total / $limit); $i++): ?>
                            <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>&bloque=<?php echo $filtre_bloque; ?>&recherche=<?php echo urlencode($recherche ?? ''); ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                            <?php endfor; ?>
                        </ul>
                    </nav>
                    <?php endif; ?>
                    
                    <div class="mt-3 text-muted">
                        Total : <?php echo $total; ?> conducteur(s)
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