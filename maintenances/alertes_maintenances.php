<?php
/**
 * Alertes des échéances de maintenance
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];
require_once __DIR__ . '/../inclusion/en_tete.php';

$page_title = "Alertes maintenances";

$erreur = '';
$alertes_km = [];
$alertes_date = [];

try {
    // Alertes basées sur le kilométrage
    $sqlKm = "SELECT m.*, v.immatriculation, v.marque, v.modele, v.kilometrage_actuel
              FROM maintenances m
              JOIN vehicules v ON m.vehicule_id = v.id
              WHERE m.prochaine_echeance_km IS NOT NULL 
              AND v.kilometrage_actuel >= (m.prochaine_echeance_km - 5000)
              AND v.kilometrage_actuel < m.prochaine_echeance_km
              ORDER BY (m.prochaine_echeance_km - v.kilometrage_actuel) ASC";
    $stmtKm = $pdo->query($sqlKm);
    $alertes_km = $stmtKm->fetchAll();
    
    // Alertes basées sur la date
    $sqlDate = "SELECT m.*, v.immatriculation, v.marque, v.modele
                FROM maintenances m
                JOIN vehicules v ON m.vehicule_id = v.id
                WHERE m.prochaine_echeance_date IS NOT NULL 
                AND m.prochaine_echeance_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                AND m.prochaine_echeance_date > CURDATE()
                ORDER BY m.prochaine_echeance_date ASC";
    $stmtDate = $pdo->query($sqlDate);
    $alertes_date = $stmtDate->fetchAll();
    
    // Maintenances déjà dépassées (km)
    $sqlDepasseKm = "SELECT m.*, v.immatriculation, v.marque, v.modele, v.kilometrage_actuel
                     FROM maintenances m
                     JOIN vehicules v ON m.vehicule_id = v.id
                     WHERE m.prochaine_echeance_km IS NOT NULL 
                     AND v.kilometrage_actuel >= m.prochaine_echeance_km
                     ORDER BY v.kilometrage_actuel DESC";
    $stmtDepasseKm = $pdo->query($sqlDepasseKm);
    $depasse_km = $stmtDepasseKm->fetchAll();
    
    // Maintenances déjà dépassées (date)
    $sqlDepasseDate = "SELECT m.*, v.immatriculation, v.marque, v.modele
                       FROM maintenances m
                       JOIN vehicules v ON m.vehicule_id = v.id
                       WHERE m.prochaine_echeance_date IS NOT NULL 
                       AND m.prochaine_echeance_date <= CURDATE()
                       ORDER BY m.prochaine_echeance_date ASC";
    $stmtDepasseDate = $pdo->query($sqlDepasseDate);
    $depasse_date = $stmtDepasseDate->fetchAll();
    
} catch (PDOException $e) {
    $erreur = "Erreur lors de la récupération des alertes.";
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-bell"></i> Alertes maintenances</h4>
                    <a href="liste_maintenances.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Retour
                    </a>
                </div>
                <div class="card-body">
                    <?php if ($erreur): ?>
                        <div class="alert alert-danger"><?php echo $erreur; ?></div>
                    <?php endif; ?>
                    
                    <!-- Alertes dépassées KM -->
                    <?php if (!empty($depasse_km)): ?>
                    <div class="alert alert-danger">
                        <h5><i class="fas fa-exclamation-triangle"></i> Maintenances dépassées (kilométrage)</h5>
                        <div class="table-responsive mt-2">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Véhicule</th>
                                        <th>Type</th>
                                        <th>Maintenance</th>
                                        <th>Échéance (km)</th>
                                        <th>Km actuel</th>
                                        <th>Dépassement</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($depasse_km as $alerte): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($alerte['immatriculation']); ?></td>
                                        <td><?php echo $alerte['type']; ?></td>
                                        <td><?php echo htmlspecialchars($alerte['titre']); ?></td>
                                        <td><?php echo number_format($alerte['prochaine_echeance_km'], 0, ',', ' '); ?> km</td>
                                        <td class="text-danger"><?php echo number_format($alerte['kilometrage_actuel'], 0, ',', ' '); ?> km</td>
                                        <td class="text-danger">+<?php echo number_format($alerte['kilometrage_actuel'] - $alerte['prochaine_echeance_km'], 0, ',', ' '); ?> km</td>
                                        <td>
                                            <a href="../vehicules/fiche_vehicule.php?id=<?php echo $alerte['vehicule_id']; ?>" class="btn btn-sm btn-warning">Voir</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Alertes dépassées Date -->
                    <?php if (!empty($depasse_date)): ?>
                    <div class="alert alert-danger">
                        <h5><i class="fas fa-exclamation-triangle"></i> Maintenances dépassées (date)</h5>
                        <div class="table-responsive mt-2">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Véhicule</th>
                                        <th>Type</th>
                                        <th>Maintenance</th>
                                        <th>Échéance</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($depasse_date as $alerte): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($alerte['immatriculation']); ?></td>
                                        <td><?php echo $alerte['type']; ?></td>
                                        <td><?php echo htmlspecialchars($alerte['titre']); ?></td>
                                        <td class="text-danger"><?php echo formaterDate($alerte['prochaine_echeance_date']); ?></td>
                                        <td>
                                            <a href="../vehicules/fiche_vehicule.php?id=<?php echo $alerte['vehicule_id']; ?>" class="btn btn-sm btn-warning">Voir</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Alertes KM proches -->
                    <?php if (!empty($alertes_km)): ?>
                    <h5 class="mt-3"><i class="fas fa-road"></i> Maintenances proches (kilométrage)</h5>
                    <div class="table-responsive mt-2">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Véhicule</th>
                                    <th>Type</th>
                                    <th>Maintenance</th>
                                    <th>Échéance (km)</th>
                                    <th>Km actuel</th>
                                    <th>Reste</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($alertes_km as $alerte): ?>
                                <?php $reste = $alerte['prochaine_echeance_km'] - $alerte['kilometrage_actuel']; ?>
                                <tr class="<?php echo $reste <= 1000 ? 'table-warning' : ''; ?>">
                                    <td><?php echo htmlspecialchars($alerte['immatriculation']); ?></td>
                                    <td><?php echo $alerte['type']; ?></td>
                                    <td><?php echo htmlspecialchars($alerte['titre']); ?></td>
                                    <td><?php echo number_format($alerte['prochaine_echeance_km'], 0, ',', ' '); ?> km</td>
                                    <td><?php echo number_format($alerte['kilometrage_actuel'], 0, ',', ' '); ?> km</td>
                                    <td class="<?php echo $reste <= 1000 ? 'text-danger' : 'text-warning'; ?>">
                                        <?php echo number_format($reste, 0, ',', ' '); ?> km
                                    </td>
                                    <td>
                                        <a href="../vehicules/fiche_vehicule.php?id=<?php echo $alerte['vehicule_id']; ?>" class="btn btn-sm btn-info">Voir</a>
                                        <a href="modifier_maintenance.php?id=<?php echo $alerte['id']; ?>" class="btn btn-sm btn-warning">Modifier</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Alertes Date proches -->
                    <?php if (!empty($alertes_date)): ?>
                    <h5 class="mt-3"><i class="fas fa-calendar-alt"></i> Maintenances proches (date)</h5>
                    <div class="table-responsive mt-2">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Véhicule</th>
                                    <th>Type</th>
                                    <th>Maintenance</th>
                                    <th>Échéance</th>
                                    <th>Jours restants</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($alertes_date as $alerte): ?>
                                <?php $reste = (strtotime($alerte['prochaine_echeance_date']) - time()) / 86400; ?>
                                <tr class="<?php echo $reste <= 7 ? 'table-warning' : ''; ?>">
                                    <td><?php echo htmlspecialchars($alerte['immatriculation']); ?></td>
                                    <td><?php echo $alerte['type']; ?></td>
                                    <td><?php echo htmlspecialchars($alerte['titre']); ?></td>
                                    <td><?php echo formaterDate($alerte['prochaine_echeance_date']); ?></td>
                                    <td class="<?php echo $reste <= 7 ? 'text-danger' : 'text-warning'; ?>">
                                        <?php echo ceil($reste); ?> jours
                                    </td>
                                    <td>
                                        <a href="../vehicules/fiche_vehicule.php?id=<?php echo $alerte['vehicule_id']; ?>" class="btn btn-sm btn-info">Voir</a>
                                        <a href="modifier_maintenance.php?id=<?php echo $alerte['id']; ?>" class="btn btn-sm btn-warning">Modifier</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (empty($alertes_km) && empty($alertes_date) && empty($depasse_km) && empty($depasse_date)): ?>
                    <div class="alert alert-success text-center">
                        <i class="fas fa-check-circle"></i> Aucune alerte de maintenance. Toutes les échéances sont respectées.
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