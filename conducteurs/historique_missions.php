<?php
/**
 * Historique des missions par conducteur
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE, ROLE_CONDUCTEUR];
require_once __DIR__ . '/../inclusion/en_tete.php';

$conducteur_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Si conducteur connecté et pas d'ID spécifié, prendre son ID
if ($conducteur_id <= 0 && aRole(ROLE_CONDUCTEUR)) {
    // Récupérer l'ID du conducteur lié à l'utilisateur
    $sql = "SELECT id FROM conducteurs WHERE utilisateur_id = :user_id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':user_id' => $_SESSION['utilisateur']['id']]);
    $conducteur = $stmt->fetch();
    if ($conducteur) {
        $conducteur_id = $conducteur['id'];
    }
}

if ($conducteur_id <= 0) {
    header('Location: liste_conducteurs.php');
    exit();
}

// Récupérer le conducteur
try {
    $sql = "SELECT * FROM conducteurs WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $conducteur_id]);
    $conducteur = $stmt->fetch();
    
    if (!$conducteur) {
        header('Location: liste_conducteurs.php');
        exit();
    }
    
    // Vérifier les droits
    if (aRole(ROLE_CONDUCTEUR) && $conducteur['utilisateur_id'] != $_SESSION['utilisateur']['id']) {
        header('Location: ' . URL_BASE . 'index.php');
        exit();
    }
    
    // Récupérer les missions
    $sqlMissions = "SELECT m.*, v.immatriculation, v.marque, v.modele 
                    FROM missions m
                    LEFT JOIN vehicules v ON m.vehicule_id = v.id
                    WHERE m.conducteur_id = :id
                    ORDER BY m.date_heure_depart DESC";
    $stmtMissions = $pdo->prepare($sqlMissions);
    $stmtMissions->execute([':id' => $conducteur_id]);
    $missions = $stmtMissions->fetchAll();
    
    // Statistiques
    $stats = [
        'total' => count($missions),
        'terminees' => 0,
        'en_cours' => 0,
        'planifiees' => 0,
        'annulees' => 0,
        'total_km' => 0
    ];
    
    foreach ($missions as $mission) {
        $stats[$mission['statut'] . 's']++;
        if ($mission['kilometrage_retour'] && $mission['kilometrage_depart']) {
            $stats['total_km'] += ($mission['kilometrage_retour'] - $mission['kilometrage_depart']);
        }
    }
    
} catch (PDOException $e) {
    $missions = [];
    $erreur = "Erreur lors du chargement des données.";
}

$page_title = "Historique des missions - " . $conducteur['prenom'] . ' ' . $conducteur['nom'];
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-3">
            <div class="card">
                <div class="card-body text-center">
                    <h4><?php echo htmlspecialchars($conducteur['prenom'] . ' ' . $conducteur['nom']); ?></h4>
                    <p class="text-muted">Permis: <?php echo htmlspecialchars($conducteur['numero_permis']); ?></p>
                    <p><?php echo htmlspecialchars($conducteur['email']); ?><br><?php echo htmlspecialchars($conducteur['telephone']); ?></p>
                </div>
            </div>
            
            <div class="card mt-4">
                <div class="card-header">
                    <h4>Statistiques</h4>
                </div>
                <div class="card-body">
                    <table class="table table-sm">
                        <tr>
                            <th>Total missions</th>
                            <td class="text-right"><?php echo $stats['total']; ?></td>
                        </tr>
                        <tr>
                            <th>Terminées</th>
                            <td class="text-right text-success"><?php echo $stats['terminees']; ?></td>
                        </tr>
                        <tr>
                            <th>En cours</th>
                            <td class="text-right text-warning"><?php echo $stats['en_cours']; ?></td>
                        </tr>
                        <tr>
                            <th>Planifiées</th>
                            <td class="text-right text-info"><?php echo $stats['planifiees']; ?></td>
                        </tr>
                        <tr>
                            <th>Annulées</th>
                            <td class="text-right text-danger"><?php echo $stats['annulees']; ?></td>
                        </tr>
                        <tr class="font-weight-bold">
                            <th>Total km parcourus</th>
                            <td class="text-right"><?php echo number_format($stats['total_km'], 0, ',', ' '); ?> km</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="col-md-9">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-history"></i> Historique des missions</h4>
                    <a href="liste_conducteurs.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Retour
                    </a>
                </div>
                <div class="card-body">
                    <?php if (isset($erreur)): ?>
                        <div class="alert alert-danger"><?php echo $erreur; ?></div>
                    <?php elseif (empty($missions)): ?>
                        <div class="alert alert-info">Aucune mission pour ce conducteur.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Date départ</th>
                                        <th>Véhicule</th>
                                        <th>Destination</th>
                                        <th>Kilométrage</th>
                                        <th>Statut</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($missions as $mission): ?>
                                    <tr>
                                        <td><?php echo formaterDate($mission['date_heure_depart'], true); ?></td>
                                        <td>
                                            <?php echo htmlspecialchars($mission['immatriculation']); ?><br>
                                            <small><?php echo htmlspecialchars($mission['marque'] . ' ' . $mission['modele']); ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($mission['destination']); ?></td>
                                        <td>
                                            Départ: <?php echo number_format($mission['kilometrage_depart'], 0, ',', ' '); ?> km<br>
                                            Retour: <?php echo $mission['kilometrage_retour'] ? number_format($mission['kilometrage_retour'], 0, ',', ' ') . ' km' : '-'; ?>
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
require_once __DIR__ . '/../inclusion/pied_page.php';
?>