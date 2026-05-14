<?php
/**
 * Envoi d'alertes d'expiration par email
 */

require_once __DIR__ . '/../../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];
require_once __DIR__ . '/../../inclusion/en_tete.php';
require_once __DIR__ . '/../../librairies/envoi_email.php';

$page_title = "Envoyer des alertes d'expiration";

$message = '';
$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['type'] ?? '';
    $destinataires = $_POST['destinataires'] ?? 'admin';
    
    $emailer = new EnvoiEmail();
    $nb_envoyes = 0;
    
    try {
        if ($type == 'assurances') {
            // Récupérer les assurances expirant dans les 30 jours
            $sql = "SELECT a.*, v.immatriculation, u.email, u.nom, u.prenom 
                    FROM assurances a
                    JOIN vehicules v ON a.vehicule_id = v.id
                    CROSS JOIN utilisateurs u
                    WHERE a.date_fin BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                    AND u.role IN ('administrateur', 'gestionnaire')";
            $stmt = $pdo->query($sql);
            $alertes = $stmt->fetchAll();
            
            foreach ($alertes as $alerte) {
                if ($emailer->envoyerAlerteAssurance($alerte, ['immatriculation' => $alerte['immatriculation']], $alerte)) {
                    $nb_envoyes++;
                }
            }
            $message = "$nb_envoyes alertes d'assurance envoyées.";
            
        } elseif ($type == 'visites') {
            // Récupérer les visites techniques expirant dans les 30 jours
            $sql = "SELECT vt.*, v.immatriculation, u.email, u.nom, u.prenom 
                    FROM visites_techniques vt
                    JOIN vehicules v ON vt.vehicule_id = v.id
                    CROSS JOIN utilisateurs u
                    WHERE vt.date_validite BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                    AND u.role IN ('administrateur', 'gestionnaire')";
            $stmt = $pdo->query($sql);
            $alertes = $stmt->fetchAll();
            
            foreach ($alertes as $alerte) {
                if ($emailer->envoyerAlerteVisiteTechnique($alerte, ['immatriculation' => $alerte['immatriculation']], $alerte)) {
                    $nb_envoyes++;
                }
            }
            $message = "$nb_envoyes alertes de visite technique envoyées.";
            
        } elseif ($type == 'permis') {
            // Récupérer les conducteurs avec visite médicale expirant
            $sql = "SELECT c.*, u.email, u.nom, u.prenom 
                    FROM conducteurs c
                    CROSS JOIN utilisateurs u
                    WHERE DATE_ADD(c.date_visite_medicale, INTERVAL 5 YEAR) BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 60 DAY)
                    AND u.role IN ('administrateur', 'gestionnaire')";
            $stmt = $pdo->query($sql);
            $alertes = $stmt->fetchAll();
            
            foreach ($alertes as $alerte) {
                $visite = ['date_visite_medicale' => $alerte['date_visite_medicale']];
                if ($emailer->envoyerAlerteVisiteTechnique($visite, ['immatriculation' => 'N/A'], $alerte)) {
                    $nb_envoyes++;
                }
            }
            $message = "$nb_envoyes alertes de permis envoyées.";
        } else {
            $erreur = "Type d'alerte non reconnu.";
        }
    } catch (Exception $e) {
        $erreur = "Erreur lors de l'envoi des alertes.";
    }
}

// Récupérer les compteurs
$nb_assurances = $pdo->query("SELECT COUNT(*) as total FROM assurances WHERE date_fin BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)")->fetch()['total'];
$nb_visites = $pdo->query("SELECT COUNT(*) as total FROM visites_techniques WHERE date_validite BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)")->fetch()['total'];
$nb_permis = $pdo->query("SELECT COUNT(*) as total FROM conducteurs WHERE DATE_ADD(date_visite_medicale, INTERVAL 5 YEAR) BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 60 DAY)")->fetch()['total'];
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-envelope"></i> Envoyer des alertes d'expiration</h4>
                    <a href="../assurances/liste_assurances.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Retour
                    </a>
                </div>
                <div class="card-body">
                    <?php if ($erreur): ?>
                        <div class="alert alert-danger"><?php echo $erreur; ?></div>
                    <?php endif; ?>
                    
                    <?php if ($message): ?>
                        <div class="alert alert-success"><?php echo $message; ?></div>
                    <?php endif; ?>
                    
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        Cette fonction permet d'envoyer des emails d'alerte aux administrateurs et gestionnaires.
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="stat-card text-center">
                                <div class="stat-number"><?php echo $nb_assurances; ?></div>
                                <div class="stat-label">Assurances expirant bientôt</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="stat-card text-center">
                                <div class="stat-number"><?php echo $nb_visites; ?></div>
                                <div class="stat-label">Visites techniques expirant</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="stat-card text-center">
                                <div class="stat-number"><?php echo $nb_permis; ?></div>
                                <div class="stat-label">Permis expirant bientôt</div>
                            </div>
                        </div>
                    </div>
                    
                    <form method="POST" action="" class="mt-4">
                        <div class="form-group">
                            <label>Type d'alerte *</label>
                            <select name="type" class="form-control" required>
                                <option value="">Sélectionner</option>
                                <option value="assurances">Alertes assurances</option>
                                <option value="visites">Alertes visites techniques</option>
                                <option value="permis">Alertes permis conducteurs</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Destinataires</label>
                            <select name="destinataires" class="form-control">
                                <option value="admin">Administrateurs et gestionnaires</option>
                            </select>
                            <small class="text-muted">Les emails sont envoyés aux comptes ayant les rôles Administrateur ou Gestionnaire</small>
                        </div>
                        
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle"></i>
                            Assurez-vous que la configuration SMTP est correcte dans le fichier librairies/envoi_email.php
                        </div>
                        
                        <div class="form-group text-center">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-paper-plane"></i> Envoyer les alertes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../../inclusion/pied_page.php';
?>