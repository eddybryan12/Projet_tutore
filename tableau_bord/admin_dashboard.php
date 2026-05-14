<?php
/**
 * Tableau de bord administrateur
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];
require_once __DIR__ . '/../inclusion/en_tete.php';

// S'assurer que $pdo est accessible
global $pdo;

$page_title = "Tableau de bord";
$inclure_graphiques = true;

try {
    // Vérifier que $pdo existe
    if (!isset($pdo)) {
        throw new Exception("Erreur de connexion à la base de données");
    }
    
    // Statistiques générales
    $sqlStats = "SELECT 
        (SELECT COUNT(*) FROM vehicules) as total_vehicules,
        (SELECT COUNT(*) FROM vehicules WHERE statut = 'disponible') as vehicules_disponibles,
        (SELECT COUNT(*) FROM vehicules WHERE statut = 'en mission') as vehicules_mission,
        (SELECT COUNT(*) FROM vehicules WHERE statut = 'en maintenance') as vehicules_maintenance,
        (SELECT COUNT(*) FROM conducteurs WHERE bloque = 0) as total_conducteurs,
        (SELECT COUNT(*) FROM missions WHERE statut = 'en cours') as missions_en_cours,
        (SELECT COUNT(*) FROM missions WHERE statut = 'planifiee') as missions_planifiees,
        (SELECT COUNT(*) FROM missions WHERE DATE(date_heure_depart) = CURDATE()) as missions_aujourdhui";
    $stmtStats = $pdo->query($sqlStats);
    $stats = $stmtStats->fetch();
    
    // Coûts du mois
    $sqlCouts = "SELECT 
        (SELECT COALESCE(SUM(montant), 0) FROM carburant_pleins WHERE MONTH(date_plein) = MONTH(CURDATE()) AND YEAR(date_plein) = YEAR(CURDATE())) as carburant,
        (SELECT COALESCE(SUM(cout), 0) FROM maintenances WHERE MONTH(date_maintenance) = MONTH(CURDATE()) AND YEAR(date_maintenance) = YEAR(CURDATE())) as maintenance,
        (SELECT COALESCE(SUM(prime_annuelle / 12), 0) FROM assurances WHERE MONTH(date_debut) = MONTH(CURDATE()) AND YEAR(date_debut) = YEAR(CURDATE())) as assurances,
        (SELECT COALESCE(SUM(montant), 0) FROM amendes WHERE MONTH(date_amende) = MONTH(CURDATE()) AND YEAR(date_amende) = YEAR(CURDATE())) as amendes";
    $stmtCouts = $pdo->query($sqlCouts);
    $couts = $stmtCouts->fetch();
    $couts['total'] = $couts['carburant'] + $couts['maintenance'] + $couts['assurances'] + $couts['amendes'];
    
    // Missions en cours
    $sqlMissions = "SELECT m.*, v.immatriculation, c.nom, c.prenom 
                    FROM missions m
                    LEFT JOIN vehicules v ON m.vehicule_id = v.id
                    LEFT JOIN conducteurs c ON m.conducteur_id = c.id
                    WHERE m.statut = 'en cours'
                    ORDER BY m.date_heure_depart ASC";
    $stmtMissions = $pdo->query($sqlMissions);
    $missions_en_cours = $stmtMissions->fetchAll();
    
} catch (Exception $e) {
    $erreur_sql = "Erreur lors du chargement des données : " . $e->getMessage();
}?>

<div class="container-fluid">
    <!-- En-tête du tableau de bord -->
    <div class="row mb-4">
        <div class="col-12">
            <h2><i class="fas fa-tachometer-alt"></i> Tableau de bord</h2>
            <p>Bienvenue, <?php echo htmlspecialchars($_SESSION['utilisateur']['prenom'] . ' ' . $_SESSION['utilisateur']['nom']); ?> !</p>
        </div>
    </div>
    
    <?php if (isset($erreur_sql)): ?>
        <div class="alert alert-danger"><?php echo $erreur_sql; ?></div>
    <?php else: ?>
    
    <!-- Cartes statistiques -->
    <div class="row">
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total_vehicules']; ?></div>
                <div class="stat-label">Véhicules</div>
                <div class="stat-detail">
                    <span class="text-success"><?php echo $stats['vehicules_disponibles']; ?> disponibles</span>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total_conducteurs']; ?></div>
                <div class="stat-label">Conducteurs actifs</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['missions_en_cours']; ?></div>
                <div class="stat-label">Missions en cours</div>
                <div class="stat-detail">
                    <span class="text-info"><?php echo $stats['missions_planifiees']; ?> planifiées</span>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-number"><?php echo formaterCFA($couts['total']); ?></div>
                <div class="stat-label">Coûts du mois</div>
            </div>
        </div>
    </div>
    
    <!-- Graphiques -->
    <div class="row mt-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-chart-pie"></i> Statut des véhicules</h4>
                </div>
                <div class="card-body">
                    <canvas id="chart-statut-vehicules" height="250"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-chart-line"></i> Évolution consommation carburant</h4>
                </div>
                <div class="card-body">
                    <canvas id="chart-consommation" height="250"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row mt-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-chart-bar"></i> Coûts mensuels par catégorie</h4>
                </div>
                <div class="card-body">
                    <canvas id="chart-cout-mensuel" height="250"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-chart-line"></i> Missions par mois</h4>
                </div>
                <div class="card-body">
                    <canvas id="chart-missions-mois" height="250"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Alertes actives -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-bell"></i> Alertes actives</h4>
                </div>
                <div class="card-body">
                    <div id="alertes-actives-container">
                        <div class="text-center">Chargement des alertes...</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Missions en cours -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-tasks"></i> Missions en cours</h4>
                    <a href="../missions/liste_missions.php" class="btn btn-sm btn-info">Voir toutes</a>
                </div>
                <div class="card-body">
                    <?php if (empty($missions_en_cours)): ?>
                        <div class="text-center text-muted">Aucune mission en cours.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Départ</th>
                                        <th>Véhicule</th>
                                        <th>Conducteur</th>
                                        <th>Destination</th>
                                        <th>Retour prévu</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($missions_en_cours as $mission): ?>
                                    <tr>
                                        <td><?php echo formaterDate($mission['date_heure_depart'], true); ?></td>
                                        <td><?php echo htmlspecialchars($mission['immatriculation']); ?></td>
                                        <td><?php echo htmlspecialchars($mission['prenom'] . ' ' . $mission['nom']); ?></td>
                                        <td><?php echo htmlspecialchars($mission['destination']); ?></td>
                                        <td><?php echo formaterDate($mission['date_heure_retour_prevue'], true); ?></td>
                                        <td>
                                            <a href="../missions/fiche_mission.php?id=<?php echo $mission['id']; ?>" class="btn btn-sm btn-info">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="../missions/cloturer_mission.php?id=<?php echo $mission['id']; ?>" class="btn btn-sm btn-success">
                                                <i class="fas fa-check"></i> Clôturer
                                            </a>
                                        </td>
                                    32
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <?php endif; ?>
</div>

<script>
// Charger les alertes actives
function chargerAlertesActives() {
    fetch('../api_interne/recuperer_alertes_non_lues.php')
        .then(response => response.json())
        .then(data => {
            const container = document.getElementById('alertes-actives-container');
            if (container && data.alertes && data.alertes.length > 0) {
                let html = '<div class="list-group">';
                data.alertes.forEach(alerte => {
                    const typeClass = alerte.type === 'danger' ? 'list-group-item-danger' : 
                                     (alerte.type === 'warning' ? 'list-group-item-warning' : 'list-group-item-info');
                    html += `
                        <div class="list-group-item ${typeClass}">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <strong>${alerte.titre}</strong><br>
                                    <small>${alerte.message}</small>
                                </div>
                                <small>${alerte.date_creation}</small>
                            </div>
                        </div>
                    `;
                });
                html += '</div>';
                container.innerHTML = html;
            } else {
                container.innerHTML = '<div class="text-center text-muted">Aucune alerte active.</div>';
            }
        })
        .catch(error => {
            console.error('Erreur:', error);
            document.getElementById('alertes-actives-container').innerHTML = '<div class="text-center text-danger">Erreur de chargement des alertes.</div>';
        });
}

// Initialiser les graphiques et alertes
document.addEventListener('DOMContentLoaded', function() {
    chargerAlertesActives();
    setInterval(chargerAlertesActives, 30000); // Rafraîchir toutes les 30 secondes
});
</script>

<?php
require_once __DIR__ . '/../inclusion/pied_page.php';
?>