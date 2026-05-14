<?php
/**
 * Modification d'une mission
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
    $sql = "SELECT m.*, c.nom as conducteur_nom, c.prenom as conducteur_prenom, v.immatriculation 
            FROM missions m
            LEFT JOIN conducteurs c ON m.conducteur_id = c.id
            LEFT JOIN vehicules v ON m.vehicule_id = v.id
            WHERE m.id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
    $mission = $stmt->fetch();
    
    if (!$mission) {
        header('Location: liste_missions.php');
        exit();
    }
    
    // Récupérer les listes
    $stmtConducteurs = $pdo->query("SELECT id, nom, prenom FROM conducteurs WHERE bloque = 0 ORDER BY nom, prenom");
    $conducteurs = $stmtConducteurs->fetchAll();
    
    $stmtVehicules = $pdo->query("SELECT id, immatriculation, marque, modele, kilometrage_actuel FROM vehicules WHERE statut IN ('disponible', 'en mission') ORDER BY immatriculation");
    $vehicules = $stmtVehicules->fetchAll();
    
} catch (PDOException $e) {
    header('Location: liste_missions.php');
    exit();
}

$erreur = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vehicule_id = (int)($_POST['vehicule_id'] ?? 0);
    $conducteur_id = (int)($_POST['conducteur_id'] ?? 0);
    $date_heure_depart = $_POST['date_heure_depart'] ?? '';
    $date_heure_retour_prevue = $_POST['date_heure_retour_prevue'] ?? '';
    $destination = nettoyerString($_POST['destination'] ?? '');
    $motif = nettoyerString($_POST['motif'] ?? '');
    $kilometrage_depart = (int)($_POST['kilometrage_depart'] ?? 0);
    $statut = nettoyerString($_POST['statut'] ?? '');
    
    // Validation
    if ($vehicule_id <= 0 || $conducteur_id <= 0 || empty($date_heure_depart) || empty($date_heure_retour_prevue) || empty($destination) || empty($motif) || $kilometrage_depart <= 0) {
        $erreur = 'Veuillez remplir tous les champs obligatoires.';
    } elseif (strtotime($date_heure_retour_prevue) <= strtotime($date_heure_depart)) {
        $erreur = 'La date de retour prévue doit être postérieure à la date de départ.';
    } else {
        try {
            // Vérifier la disponibilité du véhicule (exclure cette mission)
            $sqlCheck = "SELECT COUNT(*) FROM missions 
                         WHERE vehicule_id = :vehicule_id 
                         AND id != :id
                         AND statut IN ('planifiee', 'en cours')
                         AND ((date_heure_depart <= :retour_prevue AND date_heure_retour_prevue >= :depart))";
            $stmtCheck = $pdo->prepare($sqlCheck);
            $stmtCheck->execute([
                ':vehicule_id' => $vehicule_id,
                ':id' => $id,
                ':retour_prevue' => $date_heure_retour_prevue,
                ':depart' => $date_heure_depart
            ]);
            
            if ($stmtCheck->fetchColumn() > 0) {
                $erreur = 'Ce véhicule n\'est pas disponible sur cette période.';
            } else {
                // Mettre à jour la mission
                $sql = "UPDATE missions SET 
                        vehicule_id = :vehicule_id,
                        conducteur_id = :conducteur_id,
                        date_heure_depart = :depart,
                        date_heure_retour_prevue = :retour_prevue,
                        destination = :destination,
                        motif = :motif,
                        kilometrage_depart = :km_depart,
                        statut = :statut
                        WHERE id = :id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':vehicule_id' => $vehicule_id,
                    ':conducteur_id' => $conducteur_id,
                    ':depart' => $date_heure_depart,
                    ':retour_prevue' => $date_heure_retour_prevue,
                    ':destination' => $destination,
                    ':motif' => $motif,
                    ':km_depart' => $kilometrage_depart,
                    ':statut' => $statut,
                    ':id' => $id
                ]);
                
                // Journaliser
                journaliserAction($_SESSION['utilisateur']['id'], "Modification mission #$id", 'missions', $id);
                
                $success = "Mission modifiée avec succès.";
                
                // Recharger les données
                $stmt = $pdo->prepare("SELECT * FROM missions WHERE id = :id");
                $stmt->execute([':id' => $id]);
                $mission = $stmt->fetch();
            }
        } catch (PDOException $e) {
            $erreur = "Erreur lors de la modification.";
        }
    }
}

$page_title = "Modifier la mission #$id";
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-edit"></i> Modifier la mission</h4>
                    <a href="liste_missions.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Retour
                    </a>
                </div>
                <div class="card-body">
                    <?php if ($erreur): ?>
                        <div class="alert alert-danger"><?php echo $erreur; ?></div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Véhicule *</label>
                                    <select name="vehicule_id" class="form-control" required>
                                        <option value="">Sélectionner un véhicule</option>
                                        <?php foreach ($vehicules as $vehicule): ?>
                                        <option value="<?php echo $vehicule['id']; ?>" <?php echo $mission['vehicule_id'] == $vehicule['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($vehicule['immatriculation'] . ' - ' . $vehicule['marque'] . ' ' . $vehicule['modele']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Conducteur *</label>
                                    <select name="conducteur_id" class="form-control" required>
                                        <option value="">Sélectionner un conducteur</option>
                                        <?php foreach ($conducteurs as $conducteur): ?>
                                        <option value="<?php echo $conducteur['id']; ?>" <?php echo $mission['conducteur_id'] == $conducteur['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($conducteur['prenom'] . ' ' . $conducteur['nom']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Date et heure de départ *</label>
                                    <input type="datetime-local" name="date_heure_depart" class="form-control" required value="<?php echo date('Y-m-d\TH:i', strtotime($mission['date_heure_depart'])); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Date et heure de retour prévue *</label>
                                    <input type="datetime-local" name="date_heure_retour_prevue" class="form-control" required value="<?php echo date('Y-m-d\TH:i', strtotime($mission['date_heure_retour_prevue'])); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Destination *</label>
                            <input type="text" name="destination" class="form-control" required value="<?php echo htmlspecialchars($mission['destination']); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>Motif *</label>
                            <textarea name="motif" class="form-control" rows="3" required><?php echo htmlspecialchars($mission['motif']); ?></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Kilométrage au départ *</label>
                                    <input type="number" name="kilometrage_depart" class="form-control" required value="<?php echo $mission['kilometrage_depart']; ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Statut</label>
                                    <select name="statut" class="form-control">
                                        <option value="planifiee" <?php echo $mission['statut'] == 'planifiee' ? 'selected' : ''; ?>>Planifiée</option>
                                        <option value="en cours" <?php echo $mission['statut'] == 'en cours' ? 'selected' : ''; ?>>En cours</option>
                                        <option value="terminee" <?php echo $mission['statut'] == 'terminee' ? 'selected' : ''; ?>>Terminée</option>
                                        <option value="annulee" <?php echo $mission['statut'] == 'annulee' ? 'selected' : ''; ?>>Annulée</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group text-center">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Enregistrer
                            </button>
                            <a href="liste_missions.php" class="btn btn-secondary">Annuler</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../inclusion/pied_page.php';
?>