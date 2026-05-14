<?php
/**
 * Fiche détaillée d'un véhicule avec historique complet
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE, ROLE_CONDUCTEUR];
require_once __DIR__ . '/../inclusion/en_tete.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: liste_vehicules.php');
    exit();
}

// Initialiser toutes les variables
$vehicule = null;
$missions = [];
$maintenances = [];
$pleins = [];
$assurances = [];
$visites = [];
$couts = [
    'maintenance' => 0,
    'carburant' => 0,
    'assurances' => 0,
    'amendes' => 0
];

try {
    // Récupérer le véhicule
    $sql = "SELECT * FROM vehicules WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
    $vehicule = $stmt->fetch();
    
    if (!$vehicule) {
        header('Location: liste_vehicules.php');
        exit();
    }
    
    // Récupérer les missions du véhicule
    $sqlMissions = "SELECT m.*, c.nom, c.prenom 
                    FROM missions m
                    LEFT JOIN conducteurs c ON m.conducteur_id = c.id
                    WHERE m.vehicule_id = :id
                    ORDER BY m.date_heure_depart DESC
                    LIMIT 20";
    $stmtMissions = $pdo->prepare($sqlMissions);
    $stmtMissions->execute([':id' => $id]);
    $missions = $stmtMissions->fetchAll();
    if ($missions === false) $missions = [];
    
    // Récupérer les maintenances
    $sqlMaintenances = "SELECT * FROM maintenances WHERE vehicule_id = :id ORDER BY date_maintenance DESC";
    $stmtMaintenances = $pdo->prepare($sqlMaintenances);
    $stmtMaintenances->execute([':id' => $id]);
    $maintenances = $stmtMaintenances->fetchAll();
    if ($maintenances === false) $maintenances = [];
    
    // Récupérer les pleins de carburant
    $sqlPleins = "SELECT cp.*, c.nom, c.prenom 
                  FROM carburant_pleins cp
                  LEFT JOIN conducteurs c ON cp.conducteur_id = c.id
                  WHERE cp.vehicule_id = :id
                  ORDER BY cp.date_plein DESC
                  LIMIT 20";
    $stmtPleins = $pdo->prepare($sqlPleins);
    $stmtPleins->execute([':id' => $id]);
    $pleins = $stmtPleins->fetchAll();
    if ($pleins === false) $pleins = [];
    
    // Récupérer les assurances
    $sqlAssurances = "SELECT * FROM assurances WHERE vehicule_id = :id ORDER BY date_fin DESC";
    $stmtAssurances = $pdo->prepare($sqlAssurances);
    $stmtAssurances->execute([':id' => $id]);
    $assurances = $stmtAssurances->fetchAll();
    if ($assurances === false) $assurances = [];
    
    // Récupérer les visites techniques
    $sqlVisites = "SELECT * FROM visites_techniques WHERE vehicule_id = :id ORDER BY date_validite DESC";
    $stmtVisites = $pdo->prepare($sqlVisites);
    $stmtVisites->execute([':id' => $id]);
    $visites = $stmtVisites->fetchAll();
    if ($visites === false) $visites = [];
    
    // Calculer le coût total par catégorie
    $sqlCouts = "SELECT 
        (SELECT COALESCE(SUM(cout), 0) FROM maintenances WHERE vehicule_id = :id) as maintenance,
        (SELECT COALESCE(SUM(montant), 0) FROM carburant_pleins WHERE vehicule_id = :id) as carburant,
        (SELECT COALESCE(SUM(prime_annuelle), 0) FROM assurances WHERE vehicule_id = :id) as assurances,
        (SELECT COALESCE(SUM(montant), 0) FROM amendes WHERE vehicule_id = :id) as amendes";
    $stmtCouts = $pdo->prepare($sqlCouts);
    $stmtCouts->execute([':id' => $id]);
    $resultCouts = $stmtCouts->fetch();
    
    if ($resultCouts) {
        $couts = [
            'maintenance' => (float)($resultCouts['maintenance'] ?? 0),
            'carburant' => (float)($resultCouts['carburant'] ?? 0),
            'assurances' => (float)($resultCouts['assurances'] ?? 0),
            'amendes' => (float)($resultCouts['amendes'] ?? 0)
        ];
    }
    
    $page_title = "Fiche véhicule - " . $vehicule['immatriculation'];
    
} catch (PDOException $e) {
    $erreur = "Erreur lors du chargement des données: " . $e->getMessage();
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-4">
            <!-- Photo et infos principales -->
            <div class="card">
                <div class="card-body text-center">
                    <?php if (!empty($vehicule['photo'])): ?>
                        <img src="<?php echo URL_BASE; ?>ressources/images/photos_vehicules/<?php echo $vehicule['photo']; ?>" 
                             style="width: 100%; max-height: 200px; object-fit: cover; border-radius: 10px;">
                    <?php else: ?>
                        <i class="fas fa-car fa-5x text-muted"></i>
                    <?php endif; ?>
                    
                    <h3 class="mt-3"><?php echo htmlspecialchars($vehicule['immatriculation']); ?></h3>
                    <p class="text-muted"><?php echo htmlspecialchars($vehicule['marque'] . ' ' . $vehicule['modele']); ?></p>
                    
                    <span class="badge <?php 
                        echo $vehicule['statut'] == 'disponible' ? 'badge-success' : 
                            ($vehicule['statut'] == 'en mission' ? 'badge-warning' : 
                            ($vehicule['statut'] == 'en maintenance' ? 'badge-info' : 'badge-danger')); 
                    ?> badge-lg"><?php echo $vehicule['statut']; ?></span>
                </div>
            </div>
            
            <!-- Informations techniques -->
            <div class="card mt-4">
                <div class="card-header">
                    <h4>Caractéristiques</h4>
                </div>
                <div class="card-body">
                    <table class="table table-sm">
                        <tr>
                            <th>Année</th>
                            <td><?php echo $vehicule['annee']; ?></td>
                        </tr>
                        <tr>
                            <th>Carburant</th>
                            <td><?php echo $vehicule['type_carburant']; ?></td>
                        </tr>
                        <tr>
                            <th>Kilométrage</th>
                            <td><?php echo number_format($vehicule['kilometrage_actuel'], 0, ',', ' '); ?> km</td>
                        </tr>
                        <tr>
                            <th>Date d'achat</th>
                            <td><?php echo formaterDate($vehicule['date_achat']); ?></td>
                        </tr>
                        <tr>
                            <th>Prix d'achat</th>
                            <td><?php echo formaterCFA($vehicule['prix_achat']); ?></td>
                        </tr>
                        <?php if (!empty($vehicule['fournisseur'])): ?>
                        <tr>
                            <th>Fournisseur</th>
                            <td><?php echo htmlspecialchars($vehicule['fournisseur']); ?></td>
                        </tr>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
            
            <!-- Coûts -->
            <div class="card mt-4">
                <div class="card-header">
                    <h4>Coûts totaux</h4>
                </div>
                <div class="card-body">
                    <table class="table table-sm">
                        <tr>
                            <th>Maintenance</th>
                            <td class="text-danger"><?php echo formaterCFA($couts['maintenance']); ?></td>
                        </tr>
                        <tr>
                            <th>Carburant</th>
                            <td class="text-warning"><?php echo formaterCFA($couts['carburant']); ?></td>
                        </tr>
                        <tr>
                            <th>Assurances</th>
                            <td class="text-info"><?php echo formaterCFA($couts['assurances']); ?></td>
                        </tr>
                        <tr>
                            <th>Amendes</th>
                            <td class="text-danger"><?php echo formaterCFA($couts['amendes']); ?></td>
                        </tr>
                        <tr class="font-weight-bold">
                            <th>TOTAL</th>
                            <th><?php echo formaterCFA($couts['maintenance'] + $couts['carburant'] + $couts['assurances'] + $couts['amendes']); ?></th>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="col-md-8">
            <!-- Onglets -->
            <ul class="nav nav-tabs" id="vehiculeTabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active" data-toggle="tab" href="#missions">Missions</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" data-toggle="tab" href="#maintenances">Maintenances</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" data-toggle="tab" href="#carburant">Carburant</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" data-toggle="tab" href="#assurances">Assurances</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" data-toggle="tab" href="#visites">Visites techniques</a>
                </li>
            </ul>
            
            <div class="tab-content mt-3">
                <!-- Missions -->
                <div class="tab-pane fade show active" id="missions">
                    <div class="card">
                        <div class="card-body">
                            <h5>Historique des missions</h5>
                            <?php if (empty($missions)): ?>
                                <p class="text-muted">Aucune mission pour ce véhicule.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Départ</th>
                                                <th>Retour</th>
                                                <th>Conducteur</th>
                                                <th>Destination</th>
                                                <th>Statut</th>
                                                <th>Km</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($missions as $mission): ?>
                                            <tr>
                                                <td><?php echo formaterDate($mission['date_heure_depart'], true); ?></td>
                                                <td><?php echo $mission['date_heure_retour_reelle'] ? formaterDate($mission['date_heure_retour_reelle'], true) : '-'; ?></td>
                                                <td><?php echo htmlspecialchars(($mission['prenom'] ?? '') . ' ' . ($mission['nom'] ?? '')); ?></td>
                                                <td><?php echo htmlspecialchars($mission['destination']); ?></td>
                                                <td>
                                                    <span class="badge badge-<?php 
                                                        echo $mission['statut'] == 'terminee' ? 'success' : 
                                                            ($mission['statut'] == 'en cours' ? 'warning' : 
                                                            ($mission['statut'] == 'planifiee' ? 'info' : 'danger')); 
                                                    ?>"><?php echo $mission['statut']; ?></span>
                                                </td>
                                                <td><?php echo isset($mission['kilometrage_retour']) && isset($mission['kilometrage_depart']) ? number_format($mission['kilometrage_retour'] - $mission['kilometrage_depart'], 0, ',', ' ') . ' km' : '-'; ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Maintenances -->
                <div class="tab-pane fade" id="maintenances">
                    <div class="card">
                        <div class="card-body">
                            <h5>Historique des maintenances</h5>
                            <?php if (empty($maintenances)): ?>
                                <p class="text-muted">Aucune maintenance pour ce véhicule.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Type</th>
                                                <th>Titre</th>
                                                <th>Kilométrage</th>
                                                <th>Coût</th>
                                                <th>Garage</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($maintenances as $maint): ?>
                                            <tr>
                                                <td><?php echo formaterDate($maint['date_maintenance']); ?></td>
                                                <td><?php echo $maint['type']; ?></td>
                                                <td><?php echo htmlspecialchars($maint['titre']); ?></td>
                                                <td><?php echo number_format($maint['kilometrage'], 0, ',', ' '); ?> km</td>
                                                <td><?php echo formaterCFA($maint['cout']); ?></td>
                                                <td><?php echo htmlspecialchars($maint['garage'] ?? '-'); ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Carburant -->
                <div class="tab-pane fade" id="carburant">
                    <div class="card">
                        <div class="card-body">
                            <h5>Historique des pleins</h5>
                            <?php if (empty($pleins)): ?>
                                <p class="text-muted">Aucun plein enregistré pour ce véhicule.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Conducteur</th>
                                                <th>Quantité (L)</th>
                                                <th>Montant</th>
                                                <th>Kilométrage</th>
                                                <th>Conso (L/100km)</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($pleins as $plein): ?>
                                            <tr>
                                                <td><?php echo formaterDate($plein['date_plein']); ?></td>
                                                <td><?php echo htmlspecialchars(($plein['prenom'] ?? '') . ' ' . ($plein['nom'] ?? '')); ?></td>
                                                <td><?php echo number_format($plein['quantite_litres'], 2, ',', ' '); ?></td>
                                                <td><?php echo formaterCFA($plein['montant']); ?></td>
                                                <td><?php echo number_format($plein['kilometrage'], 0, ',', ' '); ?> km</td>
                                                <td><?php echo $plein['consommation_calculee'] ? number_format($plein['consommation_calculee'], 2, ',', ' ') . ' L' : '-'; ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Assurances -->
                <div class="tab-pane fade" id="assurances">
                    <div class="card">
                        <div class="card-body">
                            <h5>Assurances</h5>
                            <?php if (empty($assurances)): ?>
                                <p class="text-muted">Aucune assurance enregistrée pour ce véhicule.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Compagnie</th>
                                                <th>Police</th>
                                                <th>Type</th>
                                                <th>Début</th>
                                                <th>Fin</th>
                                                <th>Prime</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($assurances as $assurance): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($assurance['compagnie']); ?></td>
                                                <td><?php echo htmlspecialchars($assurance['numero_police']); ?></td>
                                                <td><?php echo htmlspecialchars($assurance['type_assurance']); ?></td>
                                                <td><?php echo formaterDate($assurance['date_debut']); ?></td>
                                                <td class="<?php echo strtotime($assurance['date_fin']) < time() ? 'text-danger' : ''; ?>">
                                                    <?php echo formaterDate($assurance['date_fin']); ?>
                                                </td>
                                                <td><?php echo formaterCFA($assurance['prime_annuelle']); ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Visites techniques -->
                <div class="tab-pane fade" id="visites">
                    <div class="card">
                        <div class="card-body">
                            <h5>Visites techniques</h5>
                            <?php if (empty($visites)): ?>
                                <p class="text-muted">Aucune visite technique enregistrée pour ce véhicule.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Date visite</th>
                                                <th>Validité jusqu'au</th>
                                                <th>Coût</th>
                                                <th>Centre</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($visites as $visite): ?>
                                            <tr>
                                                <td><?php echo formaterDate($visite['date_visite']); ?></td>
                                                <td class="<?php echo strtotime($visite['date_validite']) < time() ? 'text-danger' : ''; ?>">
                                                    <?php echo formaterDate($visite['date_validite']); ?>
                                                </td>
                                                <td><?php echo formaterCFA($visite['cout']); ?></td>
                                                <td><?php echo htmlspecialchars($visite['centre_agre'] ?? '-'); ?></td>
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
    </div>
</div>

<script>
$(document).ready(function(){
    $('.nav-tabs a').click(function(e){
        e.preventDefault();
        $(this).tab('show');
    });
});
</script>

<?php
require_once __DIR__ . '/../inclusion/pied_page.php';
?>