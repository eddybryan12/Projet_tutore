<?php
/**
 * Calcul estimation carburant vs réel pour une mission
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];
require_once __DIR__ . '/../inclusion/en_tete.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: liste_missions.php');
    exit();
}

try {
    // Récupérer la mission
    $sql = "SELECT m.*, v.immatriculation, v.marque, v.modele, v.type_carburant,
            c.nom, c.prenom
            FROM missions m
            LEFT JOIN vehicules v ON m.vehicule_id = v.id
            LEFT JOIN conducteurs c ON m.conducteur_id = c.id
            WHERE m.id = :id AND m.statut = 'terminee'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
    $mission = $stmt->fetch();
    
    if (!$mission) {
        header('Location: liste_missions.php');
        exit();
    }
    
    // Calculer la distance parcourue
    $distance = $mission['kilometrage_retour'] - $mission['kilometrage_depart'];
    
    // Récupérer la consommation moyenne du véhicule (derniers pleins)
    $sqlConso = "SELECT AVG(consommation_calculee) as moyenne_conso 
                 FROM carburant_pleins 
                 WHERE vehicule_id = :vehicule_id 
                 AND consommation_calculee IS NOT NULL
                 ORDER BY date_plein DESC
                 LIMIT 5";
    $stmtConso = $pdo->prepare($sqlConso);
    $stmtConso->execute([':vehicule_id' => $mission['vehicule_id']]);
    $consoData = $stmtConso->fetch();
    $consommation_moyenne = $consoData['moyenne_conso'] ?? 8; // Valeur par défaut 8L/100km
    
    // Estimation carburant
    $estimation_litres = ($distance * $consommation_moyenne) / 100;
    
    // Récupérer les pleins effectués pendant la mission
    $sqlPleins = "SELECT SUM(quantite_litres) as total_litres, SUM(montant) as total_montant
                  FROM carburant_pleins
                  WHERE vehicule_id = :vehicule_id
                  AND date_plein BETWEEN DATE(:date_depart) AND DATE(:date_retour)";
    $stmtPleins = $pdo->prepare($sqlPleins);
    $stmtPleins->execute([
        ':vehicule_id' => $mission['vehicule_id'],
        ':date_depart' => $mission['date_heure_depart'],
        ':date_retour' => $mission['date_heure_retour_reelle'] ?? $mission['date_heure_retour_prevue']
    ]);
    $pleins = $stmtPleins->fetch();
    
    $reel_litres = $pleins['total_litres'] ?? 0;
    $reel_montant = $pleins['total_montant'] ?? 0;
    
    // Calculer l'écart
    $ecart_litres = $reel_litres - $estimation_litres;
    $pourcentage_ecart = $estimation_litres > 0 ? ($ecart_litres / $estimation_litres * 100) : 0;
    
    $page_title = "Calcul carburant - Mission #$id";
    
} catch (PDOException $e) {
    $erreur = "Erreur lors du calcul.";
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-gas-pump"></i> Analyse carburant - Mission #<?php echo $id; ?></h4>
                    <a href="liste_missions.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Retour
                    </a>
                </div>
                <div class="card-body">
                    <?php if (isset($erreur)): ?>
                        <div class="alert alert-danger"><?php echo $erreur; ?></div>
                    <?php else: ?>
                    
                    <div class="alert alert-info">
                        <strong>Mission du <?php echo formaterDate($mission['date_heure_depart'], true); ?></strong><br>
                        Véhicule: <?php echo htmlspecialchars($mission['immatriculation'] . ' - ' . $mission['marque'] . ' ' . $mission['modele']); ?><br>
                        Conducteur: <?php echo htmlspecialchars($mission['prenom'] . ' ' . $mission['nom']); ?><br>
                        Distance parcourue: <?php echo number_format($distance, 0, ',', ' '); ?> km
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="stat-card text-center">
                                <div class="stat-number"><?php echo number_format($estimation_litres, 2, ',', ' '); ?> L</div>
                                <div class="stat-label">Estimation carburant</div>
                                <small>Basé sur conso moyenne: <?php echo number_format($consommation_moyenne, 2, ',', ' '); ?> L/100km</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="stat-card text-center">
                                <div class="stat-number"><?php echo number_format($reel_litres, 2, ',', ' '); ?> L</div>
                                <div class="stat-label">Carburant réel consommé</div>
                                <small>Montant: <?php echo formaterCFA($reel_montant); ?></small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="alert <?php echo abs($pourcentage_ecart) > 20 ? 'alert-warning' : 'alert-success'; ?> text-center mt-3">
                        <strong>Écart:</strong> 
                        <?php if ($ecart_litres > 0): ?>
                            +<?php echo number_format($ecart_litres, 2, ',', ' '); ?> L (<?php echo number_format($pourcentage_ecart, 1, ',', ' '); ?>% de plus que l'estimation)
                        <?php elseif ($ecart_litres < 0): ?>
                            <?php echo number_format($ecart_litres, 2, ',', ' '); ?> L (<?php echo number_format(abs($pourcentage_ecart), 1, ',', ' '); ?>% de moins que l'estimation)
                        <?php else: ?>
                            Conforme à l'estimation
                        <?php endif; ?>
                    </div>
                    
                    <?php if (abs($pourcentage_ecart) > 20): ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i>
                        Une consommation anormale a été détectée. Vérifiez l'état du véhicule ou la saisie des pleins.
                    </div>
                    <?php endif; ?>
                    
                    <div class="text-center mt-3">
                        <a href="../carburant/ajouter_plein.php?vehicule_id=<?php echo $mission['vehicule_id']; ?>" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Ajouter un plein
                        </a>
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