<?php
/**
 * Liste des visites techniques
 */

require_once __DIR__ . '/../../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];
require_once __DIR__ . '/../../inclusion/en_tete.php';

$page_title = "Liste des visites techniques";

// Paramètres de pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Filtres
$filtre_vehicule = isset($_GET['vehicule_id']) ? (int)$_GET['vehicule_id'] : null;
$expiration_proche = isset($_GET['expiration_proche']) ? true : false;

try {
    // Construction de la requête
    $sql = "SELECT vt.*, v.immatriculation, v.marque, v.modele 
            FROM visites_techniques vt
            LEFT JOIN vehicules v ON vt.vehicule_id = v.id
            WHERE 1=1";
    $params = [];
    
    if ($filtre_vehicule) {
        $sql .= " AND vt.vehicule_id = :vehicule_id";
        $params[':vehicule_id'] = $filtre_vehicule;
    }
    
    if ($expiration_proche) {
        $sql .= " AND vt.date_validite BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
    }
    
    // Compter le total
    $sqlCount = str_replace("SELECT vt.*, v.immatriculation, v.marque, v.modele", "SELECT COUNT(*) as total", $sql);
    $stmtCount = $pdo->prepare($sqlCount);
    $stmtCount->execute($params);
    $total = $stmtCount->fetch()['total'];
    
    // Récupérer les données
    $sql .= " ORDER BY vt.date_validite ASC LIMIT :offset, :limit";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $visites = $stmt->fetchAll();
    
    // Récupérer les véhicules pour le filtre
    $stmtVehicules = $pdo->query("SELECT id, immatriculation FROM vehicules ORDER BY immatriculation");
    $vehicules = $stmtVehicules->fetchAll();
    
    // Alertes expirations
    $stmtAlertes = $pdo->query("SELECT COUNT(*) as total FROM visites_techniques WHERE date_validite BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)");
    $nb_alertes = $stmtAlertes->fetch()['total'];
    
} catch (PDOException $e) {
    $visites = [];
    $total = 0;
    $erreur_sql = "Erreur lors de la récupération des visites techniques.";
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <?php if ($nb_alertes > 0): ?>
            <div class="alert alert-warning">
                <i class="fas fa-bell"></i> 
                <strong><?php echo $nb_alertes; ?> visite(s) technique(s) expire(nt) dans les 30 prochains jours.</strong>
            </div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-clipboard-list"></i> Liste des visites techniques</h4>
                    <a href="ajouter_visite.php" class="btn btn-success">
                        <i class="fas fa-plus"></i> Nouvelle visite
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
                            <div class="col-md-2">
                                <label class="checkbox-inline">
                                    <input type="checkbox" name="expiration_proche" value="1" <?php echo $expiration_proche ? 'checked' : ''; ?> onchange="this.form.submit()">
                                    Expiration proche (30j)
                                </label>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-filter"></i> Filtrer
                                </button>
                            </div>
                            <div class="col-md-5 text-end">
                                <a href="liste_visites.php" class="btn btn-secondary">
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
                                        <th>Véhicule</th>
                                        <th>Date visite</th>
                                        <th>Validité jusqu'au</th>
                                        <th>Coût</th>
                                        <th>Centre agréé</th>
                                        <th>Statut</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($visites)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center">Aucune visite technique trouvée</td>
                                    </tr>
                                    <?php else: ?>
                                        <?php foreach ($visites as $visite): ?>
                                        <?php $est_expiree = strtotime($visite['date_validite']) < time(); ?>
                                        <tr class="<?php echo $est_expiree ? 'table-danger' : ''; ?>">
                                            <td><?php echo htmlspecialchars($visite['immatriculation']); ?></td>
                                            <td><?php echo formaterDate($visite['date_visite']); ?></td>
                                            <td class="<?php echo !$est_expiree && strtotime($visite['date_validite']) < strtotime('+30 days') ? 'text-warning' : ''; ?>">
                                                <?php echo formaterDate($visite['date_validite']); ?>
                                            </td>
                                            <td><?php echo formaterCFA($visite['cout']); ?></td>
                                            <td><?php echo htmlspecialchars($visite['centre_agre'] ?? '-'); ?></td>
                                            <td>
                                                <?php if ($est_expiree): ?>
                                                    <span class="badge badge-danger">Expirée</span>
                                                <?php elseif (strtotime($visite['date_validite']) < strtotime('+30 days')): ?>
                                                    <span class="badge badge-warning">Expire bientôt</span>
                                                <?php else: ?>
                                                    <span class="badge badge-success">Valide</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <a href="modifier_visite.php?id=<?php echo $visite['id']; ?>" class="btn btn-sm btn-warning">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="supprimer_visite.php?id=<?php echo $visite['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Supprimer cette visite technique ?')">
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
                                    <a class="page-link" href="?page=<?php echo $i; ?>&vehicule_id=<?php echo $filtre_vehicule; ?>&expiration_proche=<?php echo $expiration_proche ? 1 : ''; ?>">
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
require_once __DIR__ . '/../../inclusion/pied_page.php';
?>