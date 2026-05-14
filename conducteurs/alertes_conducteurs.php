<?php
/**
 * Alertes concernant les conducteurs (expiration permis / visite médicale)
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];
require_once __DIR__ . '/../inclusion/en_tete.php';

$page_title = "Alertes conducteurs";

try {
    // Conducteurs avec visite médicale expirant dans les 60 jours
    $sql = "SELECT c.*,
            DATE_ADD(c.date_visite_medicale, INTERVAL 5 YEAR) as date_expiration,
            DATEDIFF(DATE_ADD(c.date_visite_medicale, INTERVAL 5 YEAR), CURDATE()) as jours_restants
            FROM conducteurs c
            WHERE DATE_ADD(c.date_visite_medicale, INTERVAL 5 YEAR) <= DATE_ADD(CURDATE(), INTERVAL 60 DAY)
            ORDER BY jours_restants ASC";
    $stmt = $pdo->query($sql);
    $alertes_medical = $stmt->fetchAll();
    
    // Conducteurs bloqués
    $sqlBloques = "SELECT * FROM conducteurs WHERE bloque = 1 ORDER BY nom, prenom";
    $stmtBloques = $pdo->query($sqlBloques);
    $conducteurs_bloques = $stmtBloques->fetchAll();
    
    // Conducteurs avec missions en cours
    $sqlMissions = "SELECT DISTINCT c.*, COUNT(m.id) as nb_missions
                    FROM conducteurs c
                    JOIN missions m ON c.id = m.conducteur_id
                    WHERE m.statut = 'en cours'
                    GROUP BY c.id";
    $stmtMissions = $pdo->query($sqlMissions);
    $conducteurs_mission = $stmtMissions->fetchAll();
    
} catch (PDOException $e) {
    $alertes_medical = [];
    $conducteurs_bloques = [];
    $conducteurs_mission = [];
    $erreur = "Erreur lors du chargement des alertes.";
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-bell"></i> Alertes conducteurs</h4>
                    <a href="liste_conducteurs.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Retour
                    </a>
                </div>
                <div class="card-body">
                    <?php if (isset($erreur)): ?>
                        <div class="alert alert-danger"><?php echo $erreur; ?></div>
                    <?php endif; ?>
                    
                    <!-- Expiration visite médicale -->
                    <h5 class="mt-3">
                        <i class="fas fa-stethoscope"></i> Visites médicales expirant prochainement
                        <span class="badge badge-warning"><?php echo count($alertes_medical); ?></span>
                    </h5>
                    <div class="table-responsive mt-2">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Conducteur</th>
                                    <th>Date visite médicale</th>
                                    <th>Expiration</th>
                                    <th>Jours restants</th>
                                    <th>Statut</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($alertes_medical)): ?>
                                <tr>
                                    <td colspan="6" class="text-center">Aucune alerte d'expiration</td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach ($alertes_medical as $alerte): ?>
                                    <tr class="<?php echo $alerte['jours_restants'] <= 0 ? 'table-danger' : ($alerte['jours_restants'] <= 30 ? 'table-warning' : ''); ?>">
                                        <td><?php echo htmlspecialchars($alerte['prenom'] . ' ' . $alerte['nom']); ?></td>
                                        <td><?php echo formaterDate($alerte['date_visite_medicale']); ?></td>
                                        <td><?php echo formaterDate($alerte['date_expiration']); ?></td>
                                        <td>
                                            <?php if ($alerte['jours_restants'] <= 0): ?>
                                                <span class="text-danger">Expiré</span>
                                            <?php else: ?>
                                                <?php echo $alerte['jours_restants']; ?> jours
                                            <?php endif; ?>
                                         </td>
                                        <td>
                                            <?php if ($alerte['bloque']): ?>
                                                <span class="badge badge-danger">Bloqué</span>
                                            <?php else: ?>
                                                <span class="badge badge-success">Actif</span>
                                            <?php endif; ?>
                                         </td>
                                        <td>
                                            <a href="modifier_conducteur.php?id=<?php echo $alerte['id']; ?>" class="btn btn-sm btn-warning">
                                                <i class="fas-edit"></i> Modifier
                                            </a>
                                         </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Conducteurs bloqués -->
                    <h5 class="mt-4">
                        <i class="fas fa-lock"></i> Conducteurs bloqués
                        <span class="badge badge-danger"><?php echo count($conducteurs_bloques); ?></span>
                    </h5>
                    <div class="table-responsive mt-2">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Conducteur</th>
                                    <th>Permis</th>
                                    <th>Email</th>
                                    <th>Téléphone</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($conducteurs_bloques)): ?>
                                <tr>
                                    <td colspan="5" class="text-center">Aucun conducteur bloqué</td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach ($conducteurs_bloques as $bloque): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($bloque['prenom'] . ' ' . $bloque['nom']); ?></td>
                                        <td><?php echo htmlspecialchars($bloque['numero_permis']); ?></td>
                                        <td><?php echo htmlspecialchars($bloque['email']); ?></td>
                                        <td><?php echo htmlspecialchars($bloque['telephone']); ?></td>
                                        <td>
                                            <a href="bloquer_conducteur.php?id=<?php echo $bloque['id']; ?>&debloquer=1" class="btn btn-sm btn-success">
                                                <i class="fas fa-unlock"></i> Débloquer
                                            </a>
                                         </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Conducteurs en mission -->
                    <h5 class="mt-4">
                        <i class="fas fa-tasks"></i> Conducteurs en mission
                        <span class="badge badge-info"><?php echo count($conducteurs_mission); ?></span>
                    </h5>
                    <div class="table-responsive mt-2">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Conducteur</th>
                                    <th>Missions en cours</th>
                                    <th>Téléphone</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($conducteurs_mission)): ?>
                                <tr>
                                    <td colspan="4" class="text-center">Aucun conducteur en mission</td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach ($conducteurs_mission as $mission): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($mission['prenom'] . ' ' . $mission['nom']); ?></td>
                                        <td><?php echo $mission['nb_missions']; ?> mission(s)</td>
                                        <td><?php echo htmlspecialchars($mission['telephone']); ?></td>
                                        <td>
                                            <a href="historique_missions.php?id=<?php echo $mission['id']; ?>" class="btn btn-sm btn-info">
                                                <i class="fas fa-eye"></i> Voir
                                            </a>
                                         </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../inclusion/pied_page.php';
?>