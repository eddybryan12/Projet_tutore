<?php
/**
 * Espace conducteur - Mes missions
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = ROLE_CONDUCTEUR;
require_once __DIR__ . '/../inclusion/en_tete.php';

$page_title = "Mes missions";

// Récupérer l'ID du conducteur connecté
$conducteur_id = null;
$sql = "SELECT id FROM conducteurs WHERE utilisateur_id = :user_id";
$stmt = $pdo->prepare($sql);
$stmt->execute([':user_id' => $_SESSION['utilisateur']['id']]);
$conducteur = $stmt->fetch();
if ($conducteur) {
    $conducteur_id = $conducteur['id'];
} else {
    $erreur = "Vous n'êtes pas enregistré comme conducteur.";
}

try {
    if ($conducteur_id) {
        // Missions en cours
        $sqlEnCours = "SELECT m.*, v.immatriculation, v.marque, v.modele 
                       FROM missions m
                       LEFT JOIN vehicules v ON m.vehicule_id = v.id
                       WHERE m.conducteur_id = :conducteur_id AND m.statut = 'en cours'
                       ORDER BY m.date_heure_depart ASC";
        $stmt = $pdo->prepare($sqlEnCours);
        $stmt->execute([':conducteur_id' => $conducteur_id]);
        $missions_en_cours = $stmt->fetchAll();
        
        // Missions planifiées
        $sqlPlanifiees = "SELECT m.*, v.immatriculation, v.marque, v.modele 
                          FROM missions m
                          LEFT JOIN vehicules v ON m.vehicule_id = v.id
                          WHERE m.conducteur_id = :conducteur_id AND m.statut = 'planifiee'
                          ORDER BY m.date_heure_depart ASC";
        $stmt = $pdo->prepare($sqlPlanifiees);
        $stmt->execute([':conducteur_id' => $conducteur_id]);
        $missions_planifiees = $stmt->fetchAll();
        
        // Historique (dernières missions terminées)
        $sqlHistorique = "SELECT m.*, v.immatriculation, v.marque, v.modele 
                          FROM missions m
                          LEFT JOIN vehicules v ON m.vehicule_id = v.id
                          WHERE m.conducteur_id = :conducteur_id AND m.statut = 'terminee'
                          ORDER BY m.date_heure_retour_reelle DESC
                          LIMIT 10";
        $stmt = $pdo->prepare($sqlHistorique);
        $stmt->execute([':conducteur_id' => $conducteur_id]);
        $missions_historique = $stmt->fetchAll();
        
        // Demandes en attente
        $sqlDemandes = "SELECT m.*, v.immatriculation, v.marque, v.modele 
                        FROM missions m
                        LEFT JOIN vehicules v ON m.vehicule_id = v.id
                        WHERE m.conducteur_id = :conducteur_id 
                        AND m.demande_par_conducteur_id IS NOT NULL
                        AND m.statut = 'planifiee'
                        ORDER BY m.date_creation DESC";
        $stmt = $pdo->prepare($sqlDemandes);
        $stmt->execute([':conducteur_id' => $conducteur_id]);
        $demandes = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    $erreur_sql = "Erreur lors du chargement des missions.";
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-tasks"></i> Mes missions</h4>
                    <a href="demander_autorisation_sortie.php" class="btn btn-success">
                        <i class="fas fa-paper-plane"></i> Demander une mission
                    </a>
                </div>
                <div class="card-body">
                    <?php if (isset($erreur)): ?>
                        <div class="alert alert-danger"><?php echo $erreur; ?></div>
                    <?php elseif (isset($erreur_sql)): ?>
                        <div class="alert alert-danger"><?php echo $erreur_sql; ?></div>
                    <?php else: ?>
                    
                    <!-- Demandes en attente -->
                    <?php if (!empty($demandes)): ?>
                    <div class="alert alert-info">
                        <h5><i class="fas fa-clock"></i> Demandes en attente d'approbation</h5>
                        <div class="table-responsive mt-2">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Date demande</th>
                                        <th>Véhicule</th>
                                        <th>Destination</th>
                                        <th>Départ prévu</th>
                                        <th>Retour prévu</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($demandes as $demande): ?>
                                    <tr>
                                        <td><?php echo formaterDate($demande['date_creation'], true); ?></td>
                                        <td><?php echo htmlspecialchars($demande['immatriculation']); ?></td>
                                        <td><?php echo htmlspecialchars($demande['destination']); ?></td>
                                        <td><?php echo formaterDate($demande['date_heure_depart'], true); ?></td>
                                        <td><?php echo formaterDate($demande['date_heure_retour_prevue'], true); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Missions en cours -->
                    <h5><i class="fas fa-play-circle text-warning"></i> Missions en cours</h5>
                    <?php if (empty($missions_en_cours)): ?>
                        <div class="alert alert-secondary">Aucune mission en cours.</div>
                    <?php else: ?>
                        <?php foreach ($missions_en_cours as $mission): ?>
                        <div class="card mb-3 border-warning">
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-8">
                                        <strong>Véhicule:</strong> <?php echo htmlspecialchars($mission['immatriculation'] . ' - ' . $mission['marque'] . ' ' . $mission['modele']); ?><br>
                                        <strong>Destination:</strong> <?php echo htmlspecialchars($mission['destination']); ?><br>
                                        <strong>Départ:</strong> <?php echo formaterDate($mission['date_heure_depart'], true); ?><br>
                                        <strong>Retour prévu:</strong> <?php echo formaterDate($mission['date_heure_retour_prevue'], true); ?>
                                    </div>
                                    <div class="col-md-4 text-end">
                                        <a href="../missions/fiche_mission.php?id=<?php echo $mission['id']; ?>" class="btn btn-info">Voir détails</a>
                                        <a href="mettre_a_jour_etat_vehicule.php?id=<?php echo $mission['id']; ?>" class="btn btn-primary">Mettre à jour état</a>
                                        <a href="signaler_incident.php?id=<?php echo $mission['id']; ?>" class="btn btn-danger">Signaler incident</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    
                    <!-- Missions planifiées -->
                    <h5 class="mt-4"><i class="fas fa-calendar-alt text-info"></i> Missions planifiées</h5>
                    <?php if (empty($missions_planifiees)): ?>
                        <div class="alert alert-secondary">Aucune mission planifiée.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Date départ</th>
                                        <th>Véhicule</th>
                                        <th>Destination</th>
                                        <th>Retour prévu</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($missions_planifiees as $mission): ?>
                                    <tr>
                                        <td><?php echo formaterDate($mission['date_heure_depart'], true); ?></td>
                                        <td><?php echo htmlspecialchars($mission['immatriculation']); ?></td>
                                        <td><?php echo htmlspecialchars($mission['destination']); ?></td>
                                        <td><?php echo formaterDate($mission['date_heure_retour_prevue'], true); ?></td>
                                        <td>
                                            <a href="../missions/fiche_mission.php?id=<?php echo $mission['id']; ?>" class="btn btn-sm btn-info">Détails</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Historique -->
                    <h5 class="mt-4"><i class="fas fa-history"></i> Dernières missions terminées</h5>
                    <?php if (empty($missions_historique)): ?>
                        <div class="alert alert-secondary">Aucun historique.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Véhicule</th>
                                        <th>Destination</th>
                                        <th>Km parcourus</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($missions_historique as $mission): ?>
                                    <tr>
                                        <td><?php echo formaterDate($mission['date_heure_depart'], true); ?></td>
                                        <td><?php echo htmlspecialchars($mission['immatriculation']); ?></td>
                                        <td><?php echo htmlspecialchars($mission['destination']); ?></td>
                                        <td><?php echo number_format(($mission['kilometrage_retour'] - $mission['kilometrage_depart']), 0, ',', ' '); ?> km</td>
                                        <td>
                                            <a href="../missions/fiche_mission.php?id=<?php echo $mission['id']; ?>" class="btn btn-sm btn-info">Voir</a>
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