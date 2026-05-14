<?php
/**
 * Historique personnel des missions du conducteur
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = ROLE_CONDUCTEUR;
require_once __DIR__ . '/../inclusion/en_tete.php';

$page_title = "Mon historique de missions";

// Récupérer l'ID du conducteur connecté
$conducteur_id = null;
$sql = "SELECT id FROM conducteurs WHERE utilisateur_id = :user_id";
$stmt = $pdo->prepare($sql);
$stmt->execute([':user_id' => $_SESSION['utilisateur']['id']]);
$conducteur = $stmt->fetch();
if ($conducteur) {
    $conducteur_id = $conducteur['id'];
} else {
    $erreur = "Vous n'êtes pas enregistré comme conducteur.";
}

// Paramètres de pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

try {
    if ($conducteur_id) {
        // Compter le total
        $sqlCount = "SELECT COUNT(*) as total FROM missions WHERE conducteur_id = :conducteur_id";
        $stmt = $pdo->prepare($sqlCount);
        $stmt->execute([':conducteur_id' => $conducteur_id]);
        $total = $stmt->fetch()['total'];
        
        // Récupérer les missions
        $sqlMissions = "SELECT m.*, v.immatriculation, v.marque, v.modele 
                        FROM missions m
                        LEFT JOIN vehicules v ON m.vehicule_id = v.id
                        WHERE m.conducteur_id = :conducteur_id
                        ORDER BY m.date_heure_depart DESC
                        LIMIT :offset, :limit";
        $stmt = $pdo->prepare($sqlMissions);
        $stmt->bindValue(':conducteur_id', $conducteur_id);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $missions = $stmt->fetchAll();
        
        // Statistiques
        $sqlStats = "SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN statut = 'terminee' THEN 1 ELSE 0 END) as terminees,
            SUM(CASE WHEN statut = 'annulee' THEN 1 ELSE 0 END) as annulees,
            SUM(kilometrage_retour - kilometrage_depart) as total_km
            FROM missions 
            WHERE conducteur_id = :conducteur_id AND statut = 'terminee'";
        $stmt = $pdo->prepare($sqlStats);
        $stmt->execute([':conducteur_id' => $conducteur_id]);
        $stats = $stmt->fetch();
    }
} catch (PDOException $e) {
    $missions = [];
    $total = 0;
    $erreur_sql = "Erreur lors du chargement de l'historique.";
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-history"></i> Mon historique de missions</h4>
                    <a href="mes_missions.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Retour
                    </a>
                </div>
                <div class="card-body">
                    <?php if (isset($erreur)): ?>
                        <div class="alert alert-danger"><?php echo $erreur; ?></div>
                    <?php elseif (isset($erreur_sql)): ?>
                        <div class="alert alert-danger"><?php echo $erreur_sql; ?></div>
                    <?php else: ?>
                    
                    <!-- Statistiques -->
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="stat-card text-center">
                                <div class="stat-number"><?php echo $stats['total']; ?></div>
                                <div class="stat-label">Total missions</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stat-card text-center">
                                <div class="stat-number"><?php echo $stats['terminees']; ?></div>
                                <div class="stat-label">Missions terminées</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stat-card text-center">
                                <div class="stat-number"><?php echo number_format($stats['total_km'], 0, ',', ' '); ?> km</div>
                                <div class="stat-label">Kilomètres parcourus</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stat-card text-center">
                                <div class="stat-number"><?php echo $stats['annulees']; ?></div>
                                <div class="stat-label">Missions annulées</div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Liste des missions -->
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Date départ</th>
                                    <th>Véhicule</th>
                                    <th>Destination</th>
                                    <th>Km départ</th>
                                    <th>Km retour</th>
                                    <th>Distance</th>
                                    <th>Statut</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($missions)): ?>
                                <tr>
                                    <td colspan="8" class="text-center">Aucune mission trouvée</td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach ($missions as $mission): ?>
                                    <tr>
                                        <td><?php echo formaterDate($mission['date_heure_depart'], true); ?></td>
                                        <td><?php echo htmlspecialchars($mission['immatriculation']); ?></td>
                                        <td><?php echo htmlspecialchars($mission['destination']); ?></td>
                                        <td><?php echo number_format($mission['kilometrage_depart'], 0, ',', ' '); ?> km</td>
                                        <td><?php echo $mission['kilometrage_retour'] ? number_format($mission['kilometrage_retour'], 0, ',', ' ') . ' km' : '-'; ?></td>
                                        <td>
                                            <?php if ($mission['kilometrage_retour']): ?>
                                                <?php echo number_format($mission['kilometrage_retour'] - $mission['kilometrage_depart'], 0, ',', ' '); ?> km
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                         </td>
                                        <td>
                                            <span class="badge badge-<?php 
                                                echo $mission['statut'] == 'terminee' ? 'success' : 
                                                    ($mission['statut'] == 'en cours' ? 'warning' : 
                                                    ($mission['statut'] == 'planifiee' ? 'info' : 'danger')); 
                                            ?>">
                                                <?php echo $mission['statut']; ?>
                                            </span>
                                         </td>
                                        <td>
                                            <a href="../missions/fiche_mission.php?id=<?php echo $mission['id']; ?>" class="btn btn-sm btn-info">
                                                <i class="fas fa-eye"></i>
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
                                <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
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