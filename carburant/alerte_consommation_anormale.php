<?php
/**
 * Détection des consommations anormales (>20%)
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];
require_once __DIR__ . '/../inclusion/en_tete.php';

$page_title = "Alertes consommation anormale";

$erreur = '';
$alertes = [];

try {
    // Récupérer tous les pleins avec alerte consommation
    $sql = "SELECT cp.*, v.immatriculation, v.marque, v.modele, c.nom, c.prenom 
            FROM carburant_pleins cp
            LEFT JOIN vehicules v ON cp.vehicule_id = v.id
            LEFT JOIN conducteurs c ON cp.conducteur_id = c.id
            WHERE cp.alerte_consommation = 1
            ORDER BY cp.date_plein DESC";
    $stmt = $pdo->query($sql);
    $alertes = $stmt->fetchAll();
    
    // Statistiques
    $sqlStats = "SELECT COUNT(*) as total, AVG(consommation_calculee) as moyenne_conso
                 FROM carburant_pleins WHERE alerte_consommation = 1";
    $stmtStats = $pdo->query($sqlStats);
    $stats = $stmtStats->fetch();
    
} catch (PDOException $e) {
    $erreur = "Erreur lors de la récupération des alertes.";
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-exclamation-triangle"></i> Alertes consommation anormale</h4>
                    <a href="liste_pleins.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Retour
                    </a>
                </div>
                <div class="card-body">
                    <?php if ($erreur): ?>
                        <div class="alert alert-danger"><?php echo $erreur; ?></div>
                    <?php else: ?>
                    
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="stat-card text-center">
                                <div class="stat-number"><?php echo $stats['total']; ?></div>
                                <div class="stat-label">Alertes actives</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="stat-card text-center">
                                <div class="stat-number"><?php echo number_format($stats['moyenne_conso'], 2, ',', ' '); ?> L</div>
                                <div class="stat-label">Consommation moyenne (L/100km)</div>
                            </div>
                        </div>
                    </div>
                    
                    <?php if (empty($alertes)): ?>
                        <div class="alert alert-success text-center">
                            <i class="fas fa-check-circle"></i> Aucune alerte de consommation anormale.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Véhicule</th>
                                        <th>Conducteur</th>
                                        <th>Quantité (L)</th>
                                        <th>Montant</th>
                                        <th>Km parcourus</th>
                                        <th>Consommation</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($alertes as $alerte): ?>
                                    <?php
                                    // Calculer la distance depuis le dernier plein
                                    $sqlPrev = "SELECT kilometrage FROM carburant_pleins 
                                                WHERE vehicule_id = :vehicule_id AND id < :id 
                                                ORDER BY date_plein DESC, kilometrage DESC LIMIT 1";
                                    $stmtPrev = $pdo->prepare($sqlPrev);
                                    $stmtPrev->execute([
                                        ':vehicule_id' => $alerte['vehicule_id'],
                                        ':id' => $alerte['id']
                                    ]);
                                    $prev = $stmtPrev->fetch();
                                    $distance = $prev ? ($alerte['kilometrage'] - $prev['kilometrage']) : 0;
                                    ?>
                                    <tr class="table-warning">
                                        <td><?php echo formaterDate($alerte['date_plein']); ?></td>
                                        <td>
                                            <?php echo htmlspecialchars($alerte['immatriculation']); ?><br>
                                            <small><?php echo htmlspecialchars($alerte['marque'] . ' ' . $alerte['modele']); ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($alerte['prenom'] . ' ' . $alerte['nom']); ?></td>
                                        <td><?php echo number_format($alerte['quantite_litres'], 2, ',', ' '); ?> L</td>
                                        <td><?php echo formaterCFA($alerte['montant']); ?></td>
                                        <td><?php echo number_format($distance, 0, ',', ' '); ?> km</td>
                                        <td>
                                            <span class="badge badge-danger">
                                                <?php echo number_format($alerte['consommation_calculee'], 2, ',', ' '); ?> L/100km
                                            </span>
                                        </td>
                                        <td>
                                            <a href="modifier_plein.php?id=<?php echo $alerte['id']; ?>" class="btn btn-sm btn-warning">
                                                <i class="fas fa-edit"></i> Vérifier
                                            </a>
                                            <a href="../vehicules/fiche_vehicule.php?id=<?php echo $alerte['vehicule_id']; ?>" class="btn btn-sm btn-info">
                                                <i class="fas fa-car"></i> Véhicule
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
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