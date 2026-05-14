<?php
/**
 * Liste des missions avec filtres (conducteur, véhicule, date, statut)
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE, ROLE_CONDUCTEUR];
require_once __DIR__ . '/../inclusion/en_tete.php';

$page_title = "Liste des missions";

// Paramètres de pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Filtres
$filtre_conducteur = isset($_GET['conducteur_id']) ? (int)$_GET['conducteur_id'] : null;
$filtre_vehicule = isset($_GET['vehicule_id']) ? (int)$_GET['vehicule_id'] : null;
$filtre_statut = isset($_GET['statut']) ? nettoyerString($_GET['statut']) : null;
$date_debut = isset($_GET['date_debut']) ? $_GET['date_debut'] : null;
$date_fin = isset($_GET['date_fin']) ? $_GET['date_fin'] : null;

// Initialiser les variables
$missions = [];
$total = 0;
$stats = [
    'planifiees' => 0,
    'en_cours' => 0,
    'terminees' => 0,
    'annulees' => 0,
    'total' => 0
];
$conducteurs = [];
$vehicules = [];

try {
    // Construction de la requête
    $sql = "SELECT m.*, 
            c.nom as conducteur_nom, c.prenom as conducteur_prenom,
            v.immatriculation, v.marque, v.modele
            FROM missions m
            LEFT JOIN conducteurs c ON m.conducteur_id = c.id
            LEFT JOIN vehicules v ON m.vehicule_id = v.id
            WHERE 1=1";
    $params = [];
    
    if ($filtre_conducteur) {
        $sql .= " AND m.conducteur_id = :conducteur_id";
        $params[':conducteur_id'] = $filtre_conducteur;
    }
    
    if ($filtre_vehicule) {
        $sql .= " AND m.vehicule_id = :vehicule_id";
        $params[':vehicule_id'] = $filtre_vehicule;
    }
    
    if ($filtre_statut) {
        $sql .= " AND m.statut = :statut";
        $params[':statut'] = $filtre_statut;
    }
    
    if ($date_debut) {
        $sql .= " AND DATE(m.date_heure_depart) >= :date_debut";
        $params[':date_debut'] = $date_debut;
    }
    
    if ($date_fin) {
        $sql .= " AND DATE(m.date_heure_depart) <= :date_fin";
        $params[':date_fin'] = $date_fin;
    }
    
    // Si conducteur connecté, filtrer ses missions
    if (aRole(ROLE_CONDUCTEUR) && !aRole(ROLE_ADMINISTRATEUR) && !aRole(ROLE_GESTIONNAIRE)) {
        // Récupérer l'ID du conducteur lié
        $sqlCond = "SELECT id FROM conducteurs WHERE utilisateur_id = :user_id";
        $stmtCond = $pdo->prepare($sqlCond);
        $stmtCond->execute([':user_id' => $_SESSION['utilisateur']['id']]);
        $cond = $stmtCond->fetch();
        if ($cond && isset($cond['id'])) {
            $sql .= " AND m.conducteur_id = :cond_id";
            $params[':cond_id'] = $cond['id'];
        }
    }
    
    // Compter le total - Version corrigée
    $sqlCount = "SELECT COUNT(*) as total FROM missions m WHERE 1=1";
    $countParams = [];
    
    if ($filtre_conducteur) {
        $sqlCount .= " AND m.conducteur_id = :conducteur_id";
        $countParams[':conducteur_id'] = $filtre_conducteur;
    }
    
    if ($filtre_vehicule) {
        $sqlCount .= " AND m.vehicule_id = :vehicule_id";
        $countParams[':vehicule_id'] = $filtre_vehicule;
    }
    
    if ($filtre_statut) {
        $sqlCount .= " AND m.statut = :statut";
        $countParams[':statut'] = $filtre_statut;
    }
    
    if ($date_debut) {
        $sqlCount .= " AND DATE(m.date_heure_depart) >= :date_debut";
        $countParams[':date_debut'] = $date_debut;
    }
    
    if ($date_fin) {
        $sqlCount .= " AND DATE(m.date_heure_depart) <= :date_fin";
        $countParams[':date_fin'] = $date_fin;
    }
    
    if (isset($cond) && $cond && isset($cond['id']) && aRole(ROLE_CONDUCTEUR) && !aRole(ROLE_ADMINISTRATEUR) && !aRole(ROLE_GESTIONNAIRE)) {
        $sqlCount .= " AND m.conducteur_id = :cond_id";
        $countParams[':cond_id'] = $cond['id'];
    }
    
    $stmtCount = $pdo->prepare($sqlCount);
    foreach ($countParams as $key => $value) {
        $stmtCount->bindValue($key, $value);
    }
    $stmtCount->execute();
    $countResult = $stmtCount->fetch();
    $total = ($countResult && isset($countResult['total'])) ? (int)$countResult['total'] : 0;
    
    // Récupérer les données
    $sql .= " ORDER BY m.date_heure_depart DESC LIMIT :offset, :limit";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $missions = $stmt->fetchAll();
    if ($missions === false) {
        $missions = [];
    }
    
    // Récupérer les listes pour les filtres
    $stmtConducteurs = $pdo->query("SELECT id, nom, prenom FROM conducteurs ORDER BY nom, prenom");
    $conducteurs = $stmtConducteurs->fetchAll();
    if ($conducteurs === false) {
        $conducteurs = [];
    }
    
    $stmtVehicules = $pdo->query("SELECT id, immatriculation, marque, modele FROM vehicules ORDER BY immatriculation");
    $vehicules = $stmtVehicules->fetchAll();
    if ($vehicules === false) {
        $vehicules = [];
    }
    
    // Statistiques - Version corrigée
    $sqlStats = "SELECT 
        COALESCE(SUM(CASE WHEN statut = 'planifiee' THEN 1 ELSE 0 END), 0) as planifiees,
        COALESCE(SUM(CASE WHEN statut = 'en cours' THEN 1 ELSE 0 END), 0) as en_cours,
        COALESCE(SUM(CASE WHEN statut = 'terminee' THEN 1 ELSE 0 END), 0) as terminees,
        COALESCE(SUM(CASE WHEN statut = 'annulee' THEN 1 ELSE 0 END), 0) as annulees,
        COUNT(*) as total
        FROM missions";
    $stmtStats = $pdo->query($sqlStats);
    $statsResult = $stmtStats->fetch();
    if ($statsResult && is_array($statsResult)) {
        $stats = $statsResult;
    }
    
} catch (PDOException $e) {
    $missions = [];
    $total = 0;
    $conducteurs = [];
    $vehicules = [];
    $erreur_sql = "Erreur lors de la récupération des missions: " . $e->getMessage();
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <!-- Statistiques -->
            <div class="row mb-4">
                <div class="col-md-2">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo isset($stats['total']) ? $stats['total'] : 0; ?></div>
                        <div class="stat-label">Total missions</div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="stat-card" style="border-left: 4px solid #3498db;">
                        <div class="stat-number"><?php echo isset($stats['planifiees']) ? $stats['planifiees'] : 0; ?></div>
                        <div class="stat-label">Planifiées</div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="stat-card" style="border-left: 4px solid #f39c12;">
                        <div class="stat-number"><?php echo isset($stats['en_cours']) ? $stats['en_cours'] : 0; ?></div>
                        <div class="stat-label">En cours</div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="stat-card" style="border-left: 4px solid #27ae60;">
                        <div class="stat-number"><?php echo isset($stats['terminees']) ? $stats['terminees'] : 0; ?></div>
                        <div class="stat-label">Terminées</div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="stat-card" style="border-left: 4px solid #e74c3c;">
                        <div class="stat-number"><?php echo isset($stats['annulees']) ? $stats['annulees'] : 0; ?></div>
                        <div class="stat-label">Annulées</div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="stat-card">
                        <a href="imprimer_bon_mission.php" class="btn btn-danger btn-sm">
                            <i class="fas fa-print"></i> Imprimer
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-tasks"></i> Liste des missions</h4>
                    <?php if (aRole(ROLE_ADMINISTRATEUR) || aRole(ROLE_GESTIONNAIRE)): ?>
                    <a href="ajouter_mission.php" class="btn btn-success">
                        <i class="fas fa-plus"></i> Nouvelle mission
                    </a>
                    <?php endif; ?>
                    <?php if (aRole(ROLE_CONDUCTEUR)): ?>
                    <a href="demande_mission.php" class="btn btn-info">
                        <i class="fas fa-paper-plane"></i> Demander une mission
                    </a>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <!-- Filtres -->
                    <form method="GET" action="" class="mb-4">
                        <div class="row">
                            <div class="col-md-2">
                                <select name="conducteur_id" class="form-control">
                                    <option value="">Tous conducteurs</option>
                                    <?php foreach ($conducteurs as $cond): ?>
                                    <option value="<?php echo $cond['id']; ?>" <?php echo $filtre_conducteur == $cond['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars(($cond['prenom'] ?? '') . ' ' . ($cond['nom'] ?? '')); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <select name="vehicule_id" class="form-control">
                                    <option value="">Tous véhicules</option>
                                    <?php foreach ($vehicules as $veh): ?>
                                    <option value="<?php echo $veh['id']; ?>" <?php echo $filtre_vehicule == $veh['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($veh['immatriculation'] ?? ''); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <select name="statut" class="form-control">
                                    <option value="">Tous statuts</option>
                                    <option value="planifiee" <?php echo $filtre_statut == 'planifiee' ? 'selected' : ''; ?>>Planifiée</option>
                                    <option value="en cours" <?php echo $filtre_statut == 'en cours' ? 'selected' : ''; ?>>En cours</option>
                                    <option value="terminee" <?php echo $filtre_statut == 'terminee' ? 'selected' : ''; ?>>Terminée</option>
                                    <option value="annulee" <?php echo $filtre_statut == 'annulee' ? 'selected' : ''; ?>>Annulée</option>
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
                                <a href="liste_missions.php" class="btn btn-secondary">
                                    <i class="fas fa-undo"></i>
                                </a>
                            </div>
                        </div>
                    </form>
                    
                    <?php if (isset($erreur_sql)): ?>
                        <div class="alert alert-danger"><?php echo $erreur_sql; ?></div>
                    <?php endif; ?>
                    
                    <?php if (empty($missions)): ?>
                        <div class="alert alert-info text-center">
                            <i class="fas fa-info-circle"></i> Aucune mission trouvée.
                            <?php if (aRole(ROLE_ADMINISTRATEUR) || aRole(ROLE_GESTIONNAIRE)): ?>
                            <a href="ajouter_mission.php" class="alert-link">Créez votre première mission</a>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                    
                    <!-- Tableau -->
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Date départ</th>
                                    <th>Véhicule</th>
                                    <th>Conducteur</th>
                                    <th>Destination</th>
                                    <th>Km départ</th>
                                    <th>Km retour</th>
                                    <th>Statut</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($missions as $mission): ?>
                                <tr class="<?php echo ($mission['statut'] ?? '') == 'en cours' ? 'table-warning' : ''; ?>">
                                    <td><?php echo isset($mission['date_heure_depart']) ? formaterDate($mission['date_heure_depart'], true) : '-'; ?></td>
                                    <td>
                                        <?php echo htmlspecialchars($mission['immatriculation'] ?? '-'); ?><br>
                                        <small><?php echo htmlspecialchars(($mission['marque'] ?? '') . ' ' . ($mission['modele'] ?? '')); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars(($mission['conducteur_prenom'] ?? '') . ' ' . ($mission['conducteur_nom'] ?? '')); ?></td>
                                    <td><?php echo htmlspecialchars($mission['destination'] ?? '-'); ?></td>
                                    <td><?php echo isset($mission['kilometrage_depart']) ? number_format($mission['kilometrage_depart'], 0, ',', ' ') . ' km' : '-'; ?></td>
                                    <td><?php echo isset($mission['kilometrage_retour']) ? number_format($mission['kilometrage_retour'], 0, ',', ' ') . ' km' : '-'; ?></td>
                                    <td>
                                        <span class="badge badge-<?php 
                                            $statut = $mission['statut'] ?? '';
                                            if ($statut == 'terminee') echo 'success';
                                            elseif ($statut == 'en cours') echo 'warning';
                                            elseif ($statut == 'planifiee') echo 'info';
                                            else echo 'danger';
                                        ?>">
                                            <?php echo $statut; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="fiche_mission.php?id=<?php echo $mission['id']; ?>" class="btn btn-sm btn-info" title="Voir">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <?php if (aRole(ROLE_ADMINISTRATEUR) || aRole(ROLE_GESTIONNAIRE)): ?>
                                        <a href="modifier_mission.php?id=<?php echo $mission['id']; ?>" class="btn btn-sm btn-warning" title="Modifier">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <?php if (($mission['statut'] ?? '') == 'en cours'): ?>
                                        <a href="cloturer_mission.php?id=<?php echo $mission['id']; ?>" class="btn btn-sm btn-success" title="Clôturer">
                                            <i class="fas fa-check-circle"></i>
                                        </a>
                                        <?php endif; ?>
                                        <a href="imprimer_bon_mission.php?id=<?php echo $mission['id']; ?>" class="btn btn-sm btn-danger" title="Imprimer">
                                            <i class="fas fa-print"></i>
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
                                <a class="page-link" href="?page=<?php echo $i; ?>&conducteur_id=<?php echo $filtre_conducteur; ?>&vehicule_id=<?php echo $filtre_vehicule; ?>&statut=<?php echo $filtre_statut; ?>&date_debut=<?php echo $date_debut; ?>&date_fin=<?php echo $date_fin; ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                            <?php endfor; ?>
                        </ul>
                    </nav>
                    <?php endif; ?>
                    
                    <div class="mt-3 text-muted">
                        Total : <?php echo $total; ?> mission(s)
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