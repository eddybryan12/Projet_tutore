<?php
/**
 * Rapport de consommation par véhicule, conducteur, période
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];
require_once __DIR__ . '/../inclusion/en_tete.php';

$page_title = "Rapport de consommation";

$erreur = '';
$rapport = [];
$stats = [];

// Filtres
$type_rapport = isset($_GET['type']) ? $_GET['type'] : 'vehicule';
$vehicule_id = isset($_GET['vehicule_id']) ? (int)$_GET['vehicule_id'] : 0;
$conducteur_id = isset($_GET['conducteur_id']) ? (int)$_GET['conducteur_id'] : 0;
$date_debut = isset($_GET['date_debut']) ? $_GET['date_debut'] : date('Y-m-01');
$date_fin = isset($_GET['date_fin']) ? $_GET['date_fin'] : date('Y-m-t');

// Récupérer les listes
try {
    $stmtVehicules = $pdo->query("SELECT id, immatriculation FROM vehicules ORDER BY immatriculation");
    $vehicules = $stmtVehicules->fetchAll();
    
    $stmtConducteurs = $pdo->query("SELECT id, nom, prenom FROM conducteurs ORDER BY nom, prenom");
    $conducteurs = $stmtConducteurs->fetchAll();
    
    if ($type_rapport == 'vehicule' && $vehicule_id > 0) {
        // Rapport par véhicule
        $sql = "SELECT cp.*, c.nom, c.prenom 
                FROM carburant_pleins cp
                LEFT JOIN conducteurs c ON cp.conducteur_id = c.id
                WHERE cp.vehicule_id = :vehicule_id 
                AND cp.date_plein BETWEEN :date_debut AND :date_fin
                AND cp.consommation_calculee IS NOT NULL
                ORDER BY cp.date_plein ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':vehicule_id' => $vehicule_id,
            ':date_debut' => $date_debut,
            ':date_fin' => $date_fin
        ]);
        $rapport = $stmt->fetchAll();
        
        // Statistiques
        $stmtStats = $pdo->prepare("SELECT 
            COUNT(*) as nb_pleins,
            SUM(quantite_litres) as total_litres,
            SUM(montant) as total_montant,
            AVG(consommation_calculee) as moyenne_conso
            FROM carburant_pleins
            WHERE vehicule_id = :vehicule_id 
            AND date_plein BETWEEN :date_debut AND :date_fin
            AND consommation_calculee IS NOT NULL");
        $stmtStats->execute([
            ':vehicule_id' => $vehicule_id,
            ':date_debut' => $date_debut,
            ':date_fin' => $date_fin
        ]);
        $stats = $stmtStats->fetch();
        
        // Infos véhicule
        $stmtVeh = $pdo->prepare("SELECT * FROM vehicules WHERE id = :id");
        $stmtVeh->execute([':id' => $vehicule_id]);
        $vehicule_info = $stmtVeh->fetch();
        
    } elseif ($type_rapport == 'conducteur' && $conducteur_id > 0) {
        // Rapport par conducteur
        $sql = "SELECT cp.*, v.immatriculation 
                FROM carburant_pleins cp
                LEFT JOIN vehicules v ON cp.vehicule_id = v.id
                WHERE cp.conducteur_id = :conducteur_id 
                AND cp.date_plein BETWEEN :date_debut AND :date_fin
                AND cp.consommation_calculee IS NOT NULL
                ORDER BY cp.date_plein ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':conducteur_id' => $conducteur_id,
            ':date_debut' => $date_debut,
            ':date_fin' => $date_fin
        ]);
        $rapport = $stmt->fetchAll();
        
        // Statistiques
        $stmtStats = $pdo->prepare("SELECT 
            COUNT(*) as nb_pleins,
            SUM(quantite_litres) as total_litres,
            SUM(montant) as total_montant,
            AVG(consommation_calculee) as moyenne_conso
            FROM carburant_pleins
            WHERE conducteur_id = :conducteur_id 
            AND date_plein BETWEEN :date_debut AND :date_fin
            AND consommation_calculee IS NOT NULL");
        $stmtStats->execute([
            ':conducteur_id' => $conducteur_id,
            ':date_debut' => $date_debut,
            ':date_fin' => $date_fin
        ]);
        $stats = $stmtStats->fetch();
        
        // Infos conducteur
        $stmtCond = $pdo->prepare("SELECT * FROM conducteurs WHERE id = :id");
        $stmtCond->execute([':id' => $conducteur_id]);
        $conducteur_info = $stmtCond->fetch();
    }
    
} catch (PDOException $e) {
    $erreur = "Erreur lors de la génération du rapport.";
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-chart-line"></i> Rapport de consommation</h4>
                    <a href="liste_pleins.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Retour
                    </a>
                </div>
                <div class="card-body">
                    <!-- Filtres -->
                    <form method="GET" action="" class="mb-4">
                        <div class="row">
                            <div class="col-md-3">
                                <label>Type de rapport</label>
                                <select name="type" class="form-control" onchange="this.form.submit()">
                                    <option value="vehicule" <?php echo $type_rapport == 'vehicule' ? 'selected' : ''; ?>>Par véhicule</option>
                                    <option value="conducteur" <?php echo $type_rapport == 'conducteur' ? 'selected' : ''; ?>>Par conducteur</option>
                                </select>
                            </div>
                            
                            <?php if ($type_rapport == 'vehicule'): ?>
                            <div class="col-md-3">
                                <label>Véhicule</label>
                                <select name="vehicule_id" class="form-control">
                                    <option value="">Sélectionner un véhicule</option>
                                    <?php foreach ($vehicules as $veh): ?>
                                    <option value="<?php echo $veh['id']; ?>" <?php echo $vehicule_id == $veh['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($veh['immatriculation']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php else: ?>
                            <div class="col-md-3">
                                <label>Conducteur</label>
                                <select name="conducteur_id" class="form-control">
                                    <option value="">Sélectionner un conducteur</option>
                                    <?php foreach ($conducteurs as $cond): ?>
                                    <option value="<?php echo $cond['id']; ?>" <?php echo $conducteur_id == $cond['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cond['prenom'] . ' ' . $cond['nom']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php endif; ?>
                            
                            <div class="col-md-2">
                                <label>Date début</label>
                                <input type="date" name="date_debut" class="form-control" value="<?php echo $date_debut; ?>">
                            </div>
                            <div class="col-md-2">
                                <label>Date fin</label>
                                <input type="date" name="date_fin" class="form-control" value="<?php echo $date_fin; ?>">
                            </div>
                            <div class="col-md-2">
                                <label>&nbsp;</label>
                                <button type="submit" class="btn btn-primary btn-block">
                                    <i class="fas fa-chart-simple"></i> Générer
                                </button>
                            </div>
                        </div>
                    </form>
                    
                    <?php if ($erreur): ?>
                        <div class="alert alert-danger"><?php echo $erreur; ?></div>
                    <?php elseif ($type_rapport == 'vehicule' && $vehicule_id > 0): ?>
                        
                        <div class="alert alert-info">
                            <strong>Rapport pour le véhicule: <?php echo htmlspecialchars($vehicule_info['immatriculation'] . ' - ' . $vehicule_info['marque'] . ' ' . $vehicule_info['modele']); ?></strong><br>
                            Période: <?php echo formaterDate($date_debut); ?> au <?php echo formaterDate($date_fin); ?>
                        </div>
                        
                        <div class="row mb-4">
                            <div class="col-md-3">
                                <div class="stat-card text-center">
                                    <div class="stat-number"><?php echo $stats['nb_pleins']; ?></div>
                                    <div class="stat-label">Nombre de pleins</div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stat-card text-center">
                                    <div class="stat-number"><?php echo number_format($stats['total_litres'], 2, ',', ' '); ?> L</div>
                                    <div class="stat-label">Total carburant</div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stat-card text-center">
                                    <div class="stat-number"><?php echo formaterCFA($stats['total_montant']); ?></div>
                                    <div class="stat-label">Dépense totale</div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stat-card text-center">
                                    <div class="stat-number"><?php echo number_format($stats['moyenne_conso'], 2, ',', ' '); ?> L</div>
                                    <div class="stat-label">Consommation moyenne (L/100km)</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Conducteur</th>
                                        <th>Quantité (L)</th>
                                        <th>Montant</th>
                                        <th>Kilométrage</th>
                                        <th>Consommation (L/100km)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($rapport as $r): ?>
                                    <tr>
                                        <td><?php echo formaterDate($r['date_plein']); ?></td>
                                        <td><?php echo htmlspecialchars($r['prenom'] . ' ' . $r['nom']); ?></td>
                                        <td><?php echo number_format($r['quantite_litres'], 2, ',', ' '); ?> L</                                            <td><?php echo formaterCFA($r['montant']); ?></td>
                                            <td><?php echo number_format($r['kilometrage'], 0, ',', ' '); ?> km</td>
                                            <td><?php echo number_format($r['consommation_calculee'], 2, ',', ' '); ?> L</td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                    <?php elseif ($type_rapport == 'conducteur' && $conducteur_id > 0): ?>
                        
                        <div class="alert alert-info">
                            <strong>Rapport pour le conducteur: <?php echo htmlspecialchars($conducteur_info['prenom'] . ' ' . $conducteur_info['nom']); ?></strong><br>
                            Période: <?php echo formaterDate($date_debut); ?> au <?php echo formaterDate($date_fin); ?>
                        </div>
                        
                        <div class="row mb-4">
                            <div class="col-md-3">
                                <div class="stat-card text-center">
                                    <div class="stat-number"><?php echo $stats['nb_pleins']; ?></div>
                                    <div class="stat-label">Nombre de pleins</div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stat-card text-center">
                                    <div class="stat-number"><?php echo number_format($stats['total_litres'], 2, ',', ' '); ?> L</div>
                                    <div class="stat-label">Total carburant</div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stat-card text-center">
                                    <div class="stat-number"><?php echo formaterCFA($stats['total_montant']); ?></div>
                                    <div class="stat-label">Dépense totale</div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stat-card text-center">
                                    <div class="stat-number"><?php echo number_format($stats['moyenne_conso'], 2, ',', ' '); ?> L</div>
                                    <div class="stat-label">Consommation moyenne (L/100km)</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Véhicule</th>
                                        <th>Quantité (L)</th>
                                        <th>Montant</th>
                                        <th>Kilométrage</th>
                                        <th>Consommation (L/100km)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($rapport as $r): ?>
                                    <tr>
                                        <td><?php echo formaterDate($r['date_plein']); ?></td>
                                        <td><?php echo htmlspecialchars($r['immatriculation']); ?></td>
                                        <td><?php echo number_format($r['quantite_litres'], 2, ',', ' '); ?> L</td>
                                        <td><?php echo formaterCFA($r['montant']); ?></td>
                                        <td><?php echo number_format($r['kilometrage'], 0, ',', ' '); ?> km</td>
                                        <td><?php echo number_format($r['consommation_calculee'], 2, ',', ' '); ?> L</td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                    <?php else: ?>
                        <div class="alert alert-info text-center">
                            <i class="fas fa-info-circle"></i> Sélectionnez un véhicule ou un conducteur et une période pour générer le rapport.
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