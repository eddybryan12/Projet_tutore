<?php
/**
 * Profil utilisateur avec photo et dernier accès
 */

require_once __DIR__ . '/../../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE, ROLE_CONDUCTEUR];
require_once __DIR__ . '/../../inclusion/en_tete.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : $_SESSION['utilisateur']['id'];

// Vérifier les droits
if ($id != $_SESSION['utilisateur']['id'] && !aRole(ROLE_ADMINISTRATEUR)) {
    header('Location: ' . URL_BASE . 'index.php');
    exit();
}

try {
    $sql = "SELECT * FROM utilisateurs WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
    $utilisateur = $stmt->fetch();
    
    if (!$utilisateur) {
        header('Location: ' . URL_BASE . 'index.php');
        exit();
    }
    
    // Récupérer les dernières actions
    $sqlLogs = "SELECT action, date_action FROM logs_systeme WHERE utilisateur_id = :id ORDER BY date_action DESC LIMIT 10";
    $stmtLogs = $pdo->prepare($sqlLogs);
    $stmtLogs->execute([':id' => $id]);
    $logs = $stmtLogs->fetchAll();
    
} catch (PDOException $e) {
    $erreur = "Erreur lors du chargement du profil.";
}

$page_title = "Profil de " . $utilisateur['prenom'] . ' ' . $utilisateur['nom'];
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-4">
            <div class="card text-center">
                <div class="card-body">
                    <img src="<?php echo URL_BASE; ?>ressources/images/photos_profil/<?php echo $utilisateur['photo_profil'] ?? 'default.png'; ?>" 
                         style="width: 150px; height: 150px; border-radius: 50%; object-fit: cover; margin-bottom: 20px;">
                    <h3><?php echo htmlspecialchars($utilisateur['prenom'] . ' ' . $utilisateur['nom']); ?></h3>
                    <p class="text-muted">
                        <?php
                        switch ($utilisateur['role']) {
                            case 'administrateur': echo '<i class="fas fa-shield-alt"></i> Administrateur'; break;
                            case 'gestionnaire': echo '<i class="fas fa-chart-line"></i> Gestionnaire'; break;
                            default: echo '<i class="fas fa-car"></i> Conducteur';
                        }
                        ?>
                    </p>
                    <p>
                        <?php if ($utilisateur['actif']): ?>
                            <span class="badge badge-success">Compte actif</span>
                        <?php else: ?>
                            <span class="badge badge-danger">Compte inactif</span>
                        <?php endif; ?>
                    </p>
                    
                    <?php if ($id == $_SESSION['utilisateur']['id']): ?>
                    <a href="modifier_utilisateur.php?id=<?php echo $id; ?>" class="btn btn-warning btn-sm">
                        <i class="fas fa-edit"></i> Modifier mon profil
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h4>Informations personnelles</h4>
                </div>
                <div class="card-body">
                    <table class="table">
                        <tr>
                            <th style="width: 150px;">Email</th>
                            <td><?php echo htmlspecialchars($utilisateur['email']); ?></td>
                        </tr>
                        <tr>
                            <th>Téléphone</th>
                            <td><?php echo htmlspecialchars($utilisateur['telephone'] ?: 'Non renseigné'); ?></td>
                        </tr>
                        <tr>
                            <th>Date de création</th>
                            <td><?php echo formaterDate($utilisateur['date_creation'], true); ?></td>
                        </tr>
                        <tr>
                            <th>Dernier accès</th>
                            <td><?php echo $utilisateur['dernier_acces'] ? formaterDate($utilisateur['dernier_acces'], true) : 'Jamais connecté'; ?></td>
                        </tr>
                    </table>
                </div>
            </div>
            
            <div class="card mt-4">
                <div class="card-header">
                    <h4>Dernières activités</h4>
                </div>
                <div class="card-body">
                    <?php if (empty($logs)): ?>
                        <p class="text-muted">Aucune activité récente.</p>
                    <?php else: ?>
                        <div class="timeline">
                            <?php foreach ($logs as $log): ?>
                            <div class="timeline-item">
                                <div class="timeline-time"><?php echo formaterDate($log['date_action'], true); ?></div>
                                <div class="timeline-content"><?php echo htmlspecialchars($log['action']); ?></div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.timeline-item {
    padding: 10px 0;
    border-bottom: 1px solid #eee;
}
.timeline-time {
    font-size: 11px;
    color: #666;
}
.timeline-content {
    margin-top: 5px;
}
</style>

<?php
require_once __DIR__ . '/../../inclusion/pied_page.php';
?>