<?php
/**
 * Tableau de bord gestionnaire (version simplifiée)
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];
require_once __DIR__ . '/../inclusion/en_tete.php';

$page_title = "Tableau de bord - Gestionnaire";
$inclure_graphiques = true;

try {
    // Statistiques générales
    $sqlStats = "SELECT 
        (SELECT COUNT(*) FROM vehicules WHERE statut = 'disponible') as vehicules_disponibles,
        (SELECT COUNT(*) FROM vehicules WHERE statut = 'en maintenance') as vehicules_maintenance,
        (SELECT COUNT(*) FROM missions WHERE statut = 'en cours') as missions_en_cours,
        (SELECT COUNT(*) FROM missions WHERE statut = 'planifiee') as missions_planifiees,
        (SELECT COUNT(*) FROM maintenances WHERE MONTH(date_maintenance) = MONTH(CURDATE())) as maintenances_mois,
        (SELECT COALESCE(SUM(cout), 0) FROM maintenances WHERE MONTH(date_maintenance) = MONTH(CURDATE())) as cout_maintenance_mois";
    $stmtStats = $pdo->query($sqlStats);
    $stats = $stmtStats->fetch();
    
    // Missions du jour
    $sqlMissions = "SELECT m.*, v.immatriculation, c.nom, c.prenom 
                    FROM missions m
                    LEFT JOIN vehicules v ON m.vehicule_id = v.id
                    LEFT JOIN conducteurs c ON m.conducteur_id = c.id
                    WHERE DATE(m.date_heure_depart) = CURDATE()
                    ORDER BY m.date_heure_depart ASC";
    $stmtMissions = $pdo->query($sqlMissions);
    $missions_aujourdhui = $stmtMissions->fetchAll();
    
    // Demandes de mission en attente (si champ existe)
    try {
        $sqlDemandes = "SELECT m.*, v.immatriculation, c.nom, c.prenom 
                        FROM missions m
                        LEFT JOIN vehicules v ON m.vehicule_id = v.id
                        LEFT JOIN conducteurs c ON m.conducteur_id = c.id
                        WHERE m.demande_par_conducteur_id IS NOT NULL AND m.statut = 'planifiee'
                        ORDER BY m.date_creation ASC";
        $stmtDemandes = $pdo->query($sqlDemandes);
        $demandes_attente = $stmtDemandes->fetchAll();
    } catch (PDOException $e) {
        $demandes_attente = [];
    }
    
} catch (PDOException $e) {
    $erreur_sql = "Erreur lors du chargement des données.";
}
?>

<div class="container-fluid">
    <!-- En-tête -->
    <div class="row mb-4">
        <div class="col-12">
            <h2><i class="fas fa-tachometer-alt"></i> Tableau de bord - Gestionnaire</h2>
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
                <div class="stat-number"><?php echo $stats['vehicules_disponibles']; ?></div>
                <div class="stat-label">Véhicules disponibles</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['vehicules_maintenance']; ?></div>
                <div class="stat-label">En maintenance</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['missions_en_cours']; ?></div>
                <div class="stat-label">Missions en cours</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['maintenances_mois']; ?></div>
                <div class="stat-label">Maintenances ce mois</div>
                <div class="stat-detail"><?php echo formaterCFA($stats['cout_maintenance_mois']); ?></div>
            </div>
        </div>
    </div>
    
    <!-- Demandes en attente -->
    <?php if (!empty($demandes_attente)): ?>
    <div class="row mt-4">
        <div class="col-12">
            <div class="card border-warning">
                <div class="card-header bg-warning">
                    <h4><i class="fas fa-clock"></i> Demandes de mission en attente</h4>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Date demande</th>
                                    <th>Conducteur</th>
                                    <th>Véhicule demandé</th>
                                    <th>Destination</th>
                                    <th>Départ prévu</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($demandes_attente as $demande): ?>
                                <tr>
                                    <td><?php echo formaterDate($demande['date_creation'], true); ?></td>
                                    <td><?php echo htmlspecialchars($demande['prenom'] . ' ' . $demande['nom']); ?></td>
                                    <td><?php echo htmlspecialchars($demande['immatriculation']); ?></td>
                                    <td><?php echo htmlspecialchars($demande['destination']); ?></td>
                                    <td><?php echo formaterDate($demande['date_heure_depart'], true); ?></td>
                                    <td>
                                        <a href="../missions/approuver_demande.php?id=<?php echo $demande['id']; ?>&action=approuver" class="btn btn-sm btn-success">
                                            <i class="fas fa-check"></i> Approuver
                                        </a>
                                        <a href="../missions/approuver_demande.php?id=<?php echo $demande['id']; ?>&action=rejeter" class="btn btn-sm btn-danger" onclick="return confirm('Rejeter cette demande ?')">
                                            <i class="fas fa-times"></i> Rejeter
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Missions du jour -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-calendar-day"></i> Missions du jour</h4>
                    <a href="../missions/liste_missions.php" class="btn btn-sm btn-info">Voir toutes</a>
                </div>
                <div class="card-body">
                    <?php if (empty($missions_aujourdhui)): ?>
                        <div class="text-center text-muted">Aucune mission programmée aujourd'hui.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Heure départ</th>
                                        <th>Véhicule</th>
                                        <th>Conducteur</th>
                                        <th>Destination</th>
                                        <th>Retour prévu</th>
                                        <th>Statut</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($missions_aujourdhui as $mission): ?>
                                    <tr>
                                        <td><?php echo date('H:i', strtotime($mission['date_heure_depart'])); ?></tr>
                                        <td><?php echo htmlspecialchars($mission['immatriculation']); ?></td>
                                        <td><?php echo htmlspecialchars($mission['prenom'] . ' ' . $mission['nom']); ?></td>
                                        <td><?php echo htmlspecialchars($mission['destination']); ?></td>
                                        <td><?php echo date('H:i', strtotime($mission['date_heure_retour_prevue'])); ?></td>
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
                                            <?php if ($mission['statut'] == 'planifiee'): ?>
                                            <a href="../missions/modifier_mission.php?id=<?php echo $mission['id']; ?>" class="btn btn-sm btn-warning">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <?php endif; ?>
                                            <?php if ($mission['statut'] == 'en cours'): ?>
                                            <a href="../missions/cloturer_mission.php?id=<?php echo $mission['id']; ?>" class="btn btn-sm btn-success">
                                                <i class="fas fa-check"></i> Clôturer
                                            </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Liens rapides -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-bolt"></i> Actions rapides</h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 text-center">
                            <a href="../vehicules/ajouter_vehicule.php" class="btn btn-primary btn-block">
                                <i class="fas fa-plus"></i> Nouveau véhicule
                            </a>
                        </div>
                        <div class="col-md-3 text-center">
                            <a href="../conducteurs/ajouter_conducteur.php" class="btn btn-primary btn-block">
                                <i class="fas fa-user-plus"></i> Nouveau conducteur
                            </a>
                        </div>
                        <div class="col-md-3 text-center">
                            <a href="../missions/ajouter_mission.php" class="btn btn-primary btn-block">
                                <i class="fas fa-tasks"></i> Nouvelle mission
                            </a>
                        </div>
                        <div class="col-md-3 text-center">
                            <a href="../carburant/ajouter_plein.php" class="btn btn-primary btn-block">
                                <i class="fas fa-gas-pump"></i> Ajouter un plein
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php endif; ?>
</div>

<?php
require_once __DIR__ . '/../inclusion/pied_page.php';
?>