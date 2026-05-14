<?php
/**
 * Clôture d'une mission (mise à jour km retour, durée, carburant réel)
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];
require_once __DIR__ . '/../inclusion/en_tete.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: liste_missions.php');
    exit();
}

// Récupérer la mission
try {
    $sql = "SELECT m.*, v.immatriculation, c.nom, c.prenom 
            FROM missions m
            LEFT JOIN vehicules v ON m.vehicule_id = v.id
            LEFT JOIN conducteurs c ON m.conducteur_id = c.id
            WHERE m.id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
    $mission = $stmt->fetch();
    
    if (!$mission || $mission['statut'] != 'en cours') {
        header('Location: liste_missions.php');
        exit();
    }
} catch (PDOException $e) {
    header('Location: liste_missions.php');
    exit();
}

$erreur = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kilometrage_retour = (int)($_POST['kilometrage_retour'] ?? 0);
    $date_heure_retour_reelle = $_POST['date_heure_retour_reelle'] ?? date('Y-m-d H:i:s');
    
    if ($kilometrage_retour <= 0) {
        $erreur = 'Veuillez saisir le kilométrage de retour.';
    } elseif ($kilometrage_retour < $mission['kilometrage_depart']) {
        $erreur = 'Le kilométrage de retour ne peut pas être inférieur au kilométrage de départ.';
    } else {
        try {
            // Calculer la distance parcourue
            $distance = $kilometrage_retour - $mission['kilometrage_depart'];
            
            // Mettre à jour la mission
            $sql = "UPDATE missions SET 
                    kilometrage_retour = :km_retour,
                    date_heure_retour_reelle = :date_retour,
                    statut = 'terminee'
                    WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':km_retour' => $kilometrage_retour,
                ':date_retour' => $date_heure_retour_reelle,
                ':id' => $id
            ]);
            
            // Le trigger after_mission_cloture mettra à jour le véhicule
            
            // Journaliser
            journaliserAction($_SESSION['utilisateur']['id'], "Clôture mission #$id - Distance: $distance km", 'missions', $id);
            
            $success = "Mission clôturée avec succès. Distance parcourue: " . number_format($distance, 0, ',', ' ') . " km";
            header("refresh:2;url=liste_missions.php");
            
        } catch (PDOException $e) {
            $erreur = "Erreur lors de la clôture de la mission.";
        }
    }
}

$page_title = "Clôturer la mission #$id";
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-6 mx-auto">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-check-circle"></i> Clôturer la mission</h4>
                    <a href="liste_missions.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Retour
                    </a>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <strong>Mission #<?php echo $id; ?></strong><br>
                        Véhicule: <?php echo htmlspecialchars($mission['immatriculation']); ?><br>
                        Conducteur: <?php echo htmlspecialchars($mission['prenom'] . ' ' . $mission['nom']); ?><br>
                        Destination: <?php echo htmlspecialchars($mission['destination']); ?><br>
                        Départ: <?php echo formaterDate($mission['date_heure_depart'], true); ?><br>
                        Km départ: <?php echo number_format($mission['kilometrage_depart'], 0, ',', ' '); ?> km
                    </div>
                    
                    <?php if ($erreur): ?>
                        <div class="alert alert-danger"><?php echo $erreur; ?></div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                    <?php else: ?>
                    
                    <form method="POST" action="">
                        <div class="form-group">
                            <label>Kilométrage au retour *</label>
                            <input type="number" name="kilometrage_retour" class="form-control" required placeholder="Kilométrage actuel du véhicule">
                        </div>
                        
                        <div class="form-group">
                            <label>Date et heure de retour réelle</label>
                            <input type="datetime-local" name="date_heure_retour_reelle" class="form-control" value="<?php echo date('Y-m-d\TH:i'); ?>">
                        </div>
                        
                        <div class="alert alert-warning">
                            <i class="fas fa-info-circle"></i> 
                            La clôture de la mission mettra automatiquement à jour le kilométrage du véhicule et le rendra disponible.
                        </div>
                        
                        <div class="form-group text-center">
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-check"></i> Clôturer la mission
                            </button>
                            <a href="liste_missions.php" class="btn btn-secondary">Annuler</a>
                        </div>
                    </form>
                    
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../inclusion/pied_page.php';
?>