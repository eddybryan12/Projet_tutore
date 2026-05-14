<?php
/**
 * Historique des amendes par conducteur / véhicule
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];
require_once __DIR__ . '/../inclusion/en_tete.php';

$page_title = "Historique des amendes";

$conducteur_id = isset($_GET['conducteur_id']) ? (int)$_GET['conducteur_id'] : 0;
$vehicule_id = isset($_GET['vehicule_id']) ? (int)$_GET['vehicule_id'] : 0;

$titre = "";
$amendes = [];
$stats = [];

try {
    if ($conducteur_id > 0) {
        // Récupérer le conducteur
        $sqlCond = "SELECT * FROM conducteurs WHERE id = :id";
        $stmtCond = $pdo->prepare($sqlCond);
        $stmtCond->execute([':id' => $conducteur_id]);
        $conducteur = $stmtCond->fetch();
        
        if (!$conducteur) {
            header('Location: liste_amendes.php');
            exit();
        }
        
        $titre = "Conducteur: " . $conducteur['prenom'] . ' ' . $conducteur['nom'];
        
        // Récupérer les amendes du conducteur
        $sql = "SELECT a.*, v.immatriculation 
                FROM amendes a
                LEFT JOIN vehicules v ON a.vehicule_id = v.id
                WHERE a.conducteur_id = :id
                ORDER BY a.date_amende DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $conducteur_id]);
        $amendes = $stmt->fetchAll();
        
        // Statistiques
        $stmtStats = $pdo->prepare("SELECT 
            COUNT(*) as nombre,
            SUM(montant) as total,
            SUM(CASE WHEN statut = 'payee' THEN montant ELSE 0 END) as paye,
            SUM(CASE WHEN statut = 'impayee' THEN montant ELSE 0 END) as impaye,
            SUM(CASE WHEN responsabilite = 'conducteur' THEN montant ELSE 0 END) as a_charge
            FROM amendes WHERE conducteur_id = :id");
        $stmtStats->execute([':id' => $conducteur_id]);
        $stats = $stmtStats->fetch();
        
    } elseif ($vehicule_id > 0) {
        // Récupérer le véhicule
        $sqlVeh = "SELECT * FROM vehicules WHERE id = :id";
        $stmtVeh = $pdo->prepare($sqlVeh);
        $stmtVeh->execute([':id' => $vehicule_id]);
        $vehicule = $stmtVeh->fetch();
        
        if (!$vehicule) {
            header('Location: liste_amendes.php');
            exit();
        }
        
        $titre = "Véhicule: " . $vehicule['immatriculation'] . ' - ' . $vehicule['marque'] . ' ' . $vehicule['modele'];
        
        // Récupérer les amendes du véhicule
        $sql = "SELECT a.*, c.nom, c.prenom 
                FROM amendes a
                LEFT JOIN conducteurs c ON a.conducteur_id = c.id
                WHERE a.vehicule_id = :id
                ORDER BY a.date_amende DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $vehicule_id]);
        $amendes = $stmt->fetchAll();
        
        // Statistiques
        $stmtStats = $pdo->prepare("SELECT 
            COUNT(*) as nombre,
            SUM(montant) as total,
            SUM(CASE WHEN statut = 'payee' THEN montant ELSE 0 END) as paye,
            SUM(CASE WHEN statut = 'impayee' THEN montant ELSE 0 END) as impaye,
            SUM(CASE WHEN responsabilite = 'institution' THEN montant ELSE 0 END) as a_charge
            FROM amendes WHERE vehicule_id = :id");
        $stmtStats->execute([':id' => $vehicule_id]);
        $stats = $stmtStats->fetch();
        
    } else {
        header('Location: liste_amendes.php');
        exit();
    }
    
} catch (PDOException $e) {
    $erreur = "Erreur lors du chargement des données.";
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-history"></i> Historique des amendes</h4>
                    <a href="liste_amendes.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Retour
                    </a>
                </div>
                <div class="card-body">
                    <?php if (isset($erreur)): ?>
                        <div class="alert alert-danger"><?php echo $erreur; ?></div>
                    <?php else: ?>
                    
                    <div class="alert alert-info">
                        <strong><?php echo $titre; ?></strong>
                    </div>
                    
                    <!-- Statistiques -->
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="stat-card text-center">
                                <div class="stat-number"><?php echo $stats['nombre']; ?></div>
                                <div class="stat-label">Nombre d'amendes</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stat-card text-center">
                                <div class="stat-number"><?php echo formaterCFA($stats['total']); ?></div>
                                <div class="stat-label">Montant total</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stat-card text-center" style="border-left: 4px solid #27ae60;">
                                <div class="stat-number"><?php echo formaterCFA($stats['paye']); ?></div>
                                <div class="stat-label">Payé</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stat-card text-center" style="border-left: 4px solid #e74c3c;">
                                <div class="stat-number"><?php echo formaterCFA($stats['impaye']); ?></div>
                                <div class="stat-label">Impayé</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="alert alert-warning">
                        <strong>À charge:</strong> <?php echo formaterCFA($stats['a_charge']); ?>
                    </div>
                    
                    <!-- Liste des amendes -->
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <?php if ($conducteur_id > 0): ?>
                                    <th>Véhicule</th>
                                    <?php else: ?>
                                    <th>Conducteur</th>
                                    <?php endif; ?>
                                    <th>Motif</th>
                                    <th>Montant</th>
                                    <th>Statut</th>
                                    <th>Responsabilité</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($amendes)): ?>
                                <tr>
                                    <td colspan="7" class="text-center">Aucune amende trouvée</td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach ($amendes as $amende): ?>
                                    <tr class="<?php echo $amende['statut'] == 'impayee' ? 'table-danger' : ''; ?>">
                                        <td><?php echo formaterDate($amende['date_amende']); ?></td>
                                        <?php if ($conducteur_id > 0): ?>
                                        <td><?php echo htmlspecialchars($amende['immatriculation']); ?></td>
                                        <?php else: ?>
                                        <td><?php echo htmlspecialchars($amende['prenom'] . ' ' . $amende['nom']); ?></td>
                                        <?php endif; ?>
                                        <td><?php echo htmlspecialchars(substr($amende['motif'], 0, 50)) . (strlen($amende['motif']) > 50 ? '...' : ''); ?></td>
                                        <td><?php echo formaterCFA($amende['montant']); ?></td>
                                        <td>
                                            <?php if ($amende['statut'] == 'payee'): ?>
                                                <span class="badge badge-success">Payée</span>
                                            <?php else: ?>
                                                <span class="badge badge-danger">Impayée</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($amende['responsabilite'] == 'conducteur'): ?>
                                                <span class="badge badge-warning">Conducteur</span>
                                            <?php else: ?>
                                                <span class="badge badge-info">Institution</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="modifier_amende.php?id=<?php echo $amende['id']; ?>" class="btn btn-sm btn-warning">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="generer_recu_amende.php?id=<?php echo $amende['id']; ?>" class="btn btn-sm btn-primary">
                                                <i class="fas fa-print"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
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