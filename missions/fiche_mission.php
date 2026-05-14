<?php
/**
 * Fiche détaillée d'une mission
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE, ROLE_CONDUCTEUR];
require_once __DIR__ . '/../inclusion/en_tete.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: liste_missions.php');
    exit();
}

try {
    // Récupérer la mission avec toutes les infos
    $sql = "SELECT m.*, 
            v.immatriculation, v.marque, v.modele, v.type_carburant,
            c.nom as conducteur_nom, c.prenom as conducteur_prenom, c.telephone as conducteur_tel, c.numero_permis,
            u.nom as admin_nom, u.prenom as admin_prenom
            FROM missions m
            LEFT JOIN vehicules v ON m.vehicule_id = v.id
            LEFT JOIN conducteurs c ON m.conducteur_id = c.id
            LEFT JOIN utilisateurs u ON m.autorisation_donnee_par = u.id
            WHERE m.id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
    $mission = $stmt->fetch();
    
    if (!$mission) {
        header('Location: liste_missions.php');
        exit();
    }
    
    // Vérifier les droits d'accès pour les conducteurs
    if (aRole(ROLE_CONDUCTEUR)) {
        $sqlCond = "SELECT id FROM conducteurs WHERE utilisateur_id = :user_id";
        $stmtCond = $pdo->prepare($sqlCond);
        $stmtCond->execute([':user_id' => $_SESSION['utilisateur']['id']]);
        $cond = $stmtCond->fetch();
        if ($cond && $mission['conducteur_id'] != $cond['id']) {
            header('Location: ' . URL_BASE . 'index.php');
            exit();
        }
    }
    
    $page_title = "Fiche mission #$id";
    
} catch (PDOException $e) {
    header('Location: liste_missions.php');
    exit();
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-info-circle"></i> Fiche mission #<?php echo str_pad($id, 6, '0', STR_PAD_LEFT); ?></h4>
                    <div>
                        <a href="liste_missions.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Retour
                        </a>
                        <a href="imprimer_bon_mission.php?id=<?php echo $id; ?>" class="btn btn-danger">
                            <i class="fas fa-print"></i> Imprimer
                        </a>
                        <?php if (aRole(ROLE_ADMINISTRATEUR) || aRole(ROLE_GESTIONNAIRE)): ?>
                        <a href="modifier_mission.php?id=<?php echo $id; ?>" class="btn btn-warning">
                            <i class="fas fa-edit"></i> Modifier
                        </a>
                        <?php if ($mission['statut'] == 'en cours'): ?>
                        <a href="cloturer_mission.php?id=<?php echo $id; ?>" class="btn btn-success">
                            <i class="fas fa-check-circle"></i> Clôturer
                        </a>
                        <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Statut -->
                    <div class="alert alert-<?php 
                        echo $mission['statut'] == 'terminee' ? 'success' : 
                            ($mission['statut'] == 'en cours' ? 'warning' : 
                            ($mission['statut'] == 'planifiee' ? 'info' : 'danger')); 
                    ?>">
                        <strong>Statut :</strong> <?php echo strtoupper($mission['statut']); ?>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <h5><i class="fas fa-car"></i> Informations véhicule</h5>
                            <table class="table table-sm table-bordered">
                                <tr>
                                    <th style="width: 40%;">Immatriculation</th>
                                    <td><?php echo htmlspecialchars($mission['immatriculation']); ?>                                </tr>
                                <tr>
                                    <th>Marque/Modèle</th>
                                    <td><?php echo htmlspecialchars($mission['marque'] . ' ' . $mission['modele']); ?></td>
                                </tr>
                                <tr>
                                    <th>Carburant</th>
                                    <td><?php echo $mission['type_carburant']; ?></td>
                                </tr>
                                <tr>
                                    <th>Km départ</th>
                                    <td><?php echo number_format($mission['kilometrage_depart'], 0, ',', ' '); ?> km</td>
                                </tr>
                                <?php if ($mission['kilometrage_retour']): ?>
                                <tr>
                                    <th>Km retour</th>
                                    <td><?php echo number_format($mission['kilometrage_retour'], 0, ',', ' '); ?> km</td>
                                </tr>
                                <tr>
                                    <th>Distance parcourue</th>
                                    <td><strong><?php echo number_format($mission['kilometrage_retour'] - $mission['kilometrage_depart'], 0, ',', ' '); ?> km</strong></td>
                                </tr>
                                <?php endif; ?>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h5><i class="fas fa-user"></i> Informations conducteur</h5>
                            <table class="table table-sm table-bordered">
                                <tr>
                                    <th style="width: 40%;">Nom complet</th>
                                    <td><?php echo htmlspecialchars($mission['conducteur_prenom'] . ' ' . $mission['conducteur_nom']); ?></td>
                                </tr>
                                <tr>
                                    <th>N° Permis</th>
                                    <td><?php echo htmlspecialchars($mission['numero_permis']); ?></td>
                                </tr>
                                <tr>
                                    <th>Téléphone</th>
                                    <td><?php echo htmlspecialchars($mission['conducteur_tel']); ?></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    
                    <h5 class="mt-3"><i class="fas fa-map-marker-alt"></i> Détails de la mission</h5>
                    <table class="table table-bordered">
                        <tr>
                            <th style="width: 200px;">Date et heure de départ</th>
                            <td><?php echo date('d/m/Y H:i', strtotime($mission['date_heure_depart'])); ?></td>
                        </tr>
                        <tr>
                            <th>Date et heure de retour prévue</th>
                            <td><?php echo date('d/m/Y H:i', strtotime($mission['date_heure_retour_prevue'])); ?></td>
                        </tr>
                        <?php if ($mission['date_heure_retour_reelle']): ?>
                        <tr>
                            <th>Date et heure de retour réelle</th>
                            <td><?php echo date('d/m/Y H:i', strtotime($mission['date_heure_retour_reelle'])); ?></td>
                        </tr>
                        <?php endif; ?>
                        <tr>
                            <th>Destination</th>
                            <td><?php echo htmlspecialchars($mission['destination']); ?></td>
                        </tr>
                        <tr>
                            <th>Motif</th>
                            <td><?php echo nl2br(htmlspecialchars($mission['motif'])); ?></td>
                        </tr>
                        <?php if ($mission['autorisation_donnee_par']): ?>
                        <tr>
                            <th>Approuvé par</th>
                            <td><?php echo htmlspecialchars($mission['admin_prenom'] . ' ' . $mission['admin_nom']); ?></td>
                        </tr>
                        <?php endif; ?>
                    </table>
                    
                    <?php if ($mission['statut'] == 'terminee'): ?>
                    <div class="mt-3 text-center">
                        <a href="calcul_carburant_mission.php?id=<?php echo $id; ?>" class="btn btn-primary">
                            <i class="fas fa-gas-pump"></i> Voir analyse carburant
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