<?php
/**
 * Alertes d'expiration des assurances (30 jours avant expiration)
 */

require_once __DIR__ . '/../../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];
require_once __DIR__ . '/../../inclusion/en_tete.php';

$page_title = "Alertes expiration assurances";

$erreur = '';
$alertes = [];

try {
    // Assurances expirant dans les 30 jours
    $sql = "SELECT a.*, v.immatriculation, v.marque, v.modele 
            FROM assurances a
            LEFT JOIN vehicules v ON a.vehicule_id = v.id
            WHERE a.date_fin BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
            ORDER BY a.date_fin ASC";
    $stmt = $pdo->query($sql);
    $alertes = $stmt->fetchAll();
    
    // Assurances déjà expirées
    $sqlExpirees = "SELECT a.*, v.immatriculation, v.marque, v.modele 
                    FROM assurances a
                    LEFT JOIN vehicules v ON a.vehicule_id = v.id
                    WHERE a.date_fin < CURDATE()
                    ORDER BY a.date_fin DESC";
    $stmtExpirees = $pdo->query($sqlExpirees);
    $expirees = $stmtExpirees->fetchAll();
    
} catch (PDOException $e) {
    $erreur = "Erreur lors de la récupération des alertes.";
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-bell"></i> Alertes expiration assurances</h4>
                    <a href="liste_assurances.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Retour
                    </a>
                </div>
                <div class="card-body">
                    <?php if ($erreur): ?>
                        <div class="alert alert-danger"><?php echo $erreur; ?></div>
                    <?php endif; ?>
                    
                    <!-- Assurances déjà expirées -->
                    <?php if (!empty($expirees)): ?>
                    <div class="alert alert-danger">
                        <h5><i class="fas fa-exclamation-triangle"></i> Assurances expirées</h5>
                        <div class="table-responsive mt-2">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Véhicule</th>
                                        <th>Compagnie</th>
                                        <th>Police</th>
                                        <th>Date fin</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($expirees as $alerte): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($alerte['immatriculation']); ?></td>
                                        <td><?php echo htmlspecialchars($alerte['compagnie']); ?></td>
                                        <td><?php echo htmlspecialchars($alerte['numero_police']); ?></td>
                                        <td><?php echo formaterDate($alerte['date_fin']); ?></td>
                                        <td>
                                            <a href="modifier_assurance.php?id=<?php echo $alerte['id']; ?>" class="btn btn-sm btn-warning">
                                                <i class="fas fa-edit"></i> Renouveler
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Assurances expirant prochainement -->
                    <h5 class="mt-3">Assurances expirant dans les 30 jours</h5>
                    <?php if (empty($alertes)): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i> Aucune assurance n'expire dans les 30 prochains jours.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Véhicule</th>
                                        <th>Compagnie</th>
                                        <th>Police</th>
                                        <th>Type</th>
                                        <th>Date fin</th>
                                        <th>Jours restants</th>
                                        <th>Prime</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($alertes as $alerte): ?>
                                    <?php $jours_restants = (strtotime($alerte['date_fin']) - time()) / 86400; ?>
                                    <tr class="<?php echo $jours_restants <= 7 ? 'table-warning' : ''; ?>">
                                        <td><?php echo htmlspecialchars($alerte['immatriculation']); ?></td>
                                        <td><?php echo htmlspecialchars($alerte['compagnie']); ?></td>
                                        <td><?php echo htmlspecialchars($alerte['numero_police']); ?></td>
                                        <td><?php echo htmlspecialchars($alerte['type_assurance']); ?></td>
                                        <td><?php echo formaterDate($alerte['date_fin']); ?></td>
                                        <td class="text-danger"><?php echo ceil($jours_restants); ?> jours</td>
                                        <td><?php echo formaterCFA($alerte['prime_annuelle']); ?></td>
                                        <td>
                                            <a href="modifier_assurance.php?id=<?php echo $alerte['id']; ?>" class="btn btn-sm btn-warning">
                                                <i class="fas fa-edit"></i> Renouveler
                                            </a>
                                            <a href="<?php echo URL_BASE; ?>vehicules/fiche_vehicule.php?id=<?php echo $alerte['vehicule_id']; ?>" class="btn btn-sm btn-info">
                                                <i class="fas fa-car"></i> Véhicule
                                            </a>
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
</div>

<?php
require_once __DIR__ . '/../../inclusion/pied_page.php';
?>