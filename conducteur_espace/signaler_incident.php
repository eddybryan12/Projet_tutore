<?php
/**
 * Signalement d'incident par un conducteur
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = ROLE_CONDUCTEUR;
require_once __DIR__ . '/../inclusion/en_tete.php';

$page_title = "Signaler un incident";

$mission_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$erreur = '';
$success = '';

// Récupérer les missions du conducteur
$conducteur_id = null;
$sql = "SELECT id FROM conducteurs WHERE utilisateur_id = :user_id";
$stmt = $pdo->prepare($sql);
$stmt->execute([':user_id' => $_SESSION['utilisateur']['id']]);
$conducteur = $stmt->fetch();
if ($conducteur) {
    $conducteur_id = $conducteur['id'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre = nettoyerString($_POST['titre'] ?? '');
    $description = nettoyerString($_POST['description'] ?? '');
    $gravite = nettoyerString($_POST['gravite'] ?? 'moyenne');
    $mission_id = (int)($_POST['mission_id'] ?? 0);
    
    if (empty($titre) || empty($description)) {
        $erreur = 'Veuillez remplir tous les champs obligatoires.';
    } else {
        try {
            // Créer une table des incidents si elle n'existe pas
            $sql = "CREATE TABLE IF NOT EXISTS incidents (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                mission_id BIGINT UNSIGNED NULL,
                conducteur_id BIGINT UNSIGNED NOT NULL,
                titre VARCHAR(200) NOT NULL,
                description TEXT NOT NULL,
                gravite ENUM('faible', 'moyenne', 'elevee', 'critique') DEFAULT 'moyenne',
                statut ENUM('signale', 'en_traitement', 'resolu') DEFAULT 'signale',
                date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                INDEX idx_incidents_mission (mission_id),
                INDEX idx_incidents_conducteur (conducteur_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
            $pdo->exec($sql);
            
            // Insérer l'incident
            $sqlInsert = "INSERT INTO incidents (mission_id, conducteur_id, titre, description, gravite) 
                          VALUES (:mission_id, :conducteur_id, :titre, :description, :gravite)";
            $stmt = $pdo->prepare($sqlInsert);
            $stmt->execute([
                ':mission_id' => $mission_id ?: null,
                ':conducteur_id' => $conducteur_id,
                ':titre' => $titre,
                ':description' => $description,
                ':gravite' => $gravite
            ]);
            
            // Journaliser
            journaliserAction($_SESSION['utilisateur']['id'], "Signalement incident: $titre", 'incidents', $pdo->lastInsertId());
            
            $success = "Incident signalé avec succès. Un gestionnaire va prendre en charge votre signalement.";
            header("refresh:3;url=mes_missions.php");
            
        } catch (PDOException $e) {
            $erreur = "Erreur lors de l'enregistrement du signalement.";
        }
    }
}

// Récupérer les missions pour le sélecteur
try {
    if ($conducteur_id) {
        $sqlMissions = "SELECT m.id, m.destination, v.immatriculation 
                        FROM missions m
                        JOIN vehicules v ON m.vehicule_id = v.id
                        WHERE m.conducteur_id = :conducteur_id AND m.statut IN ('en cours', 'planifiee')
                        ORDER BY m.date_heure_depart DESC";
        $stmt = $pdo->prepare($sqlMissions);
        $stmt->execute([':conducteur_id' => $conducteur_id]);
        $missions = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    $missions = [];
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-exclamation-triangle"></i> Signaler un incident</h4>
                    <a href="mes_missions.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Retour
                    </a>
                </div>
                <div class="card-body">
                    <div class="alert alert-warning">
                        <i class="fas fa-info-circle"></i> 
                        Utilisez ce formulaire pour signaler tout incident lié à votre mission (panne, accident, problème avec le véhicule, etc.)
                    </div>
                    
                    <?php if ($erreur): ?>
                        <div class="alert alert-danger"><?php echo $erreur; ?></div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                    <?php else: ?>
                    
                    <form method="POST" action="">
                        <div class="form-group">
                            <label>Mission concernée</label>
                            <select name="mission_id" class="form-control">
                                <option value="">Non lié à une mission spécifique</option>
                                <?php foreach ($missions as $mission): ?>
                                <option value="<?php echo $mission['id']; ?>" <?php echo $mission_id == $mission['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($mission['immatriculation'] . ' - ' . $mission['destination']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Titre de l'incident *</label>
                            <input type="text" name="titre" class="form-control" required placeholder="Ex: Panne moteur, Accident, Problème électrique...">
                        </div>
                        
                        <div class="form-group">
                            <label>Description détaillée *</label>
                            <textarea name="description" class="form-control" rows="5" required placeholder="Décrivez précisément l'incident, les circonstances, les dégâts éventuels..."></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label>Niveau de gravité</label>
                            <select name="gravite" class="form-control">
                                <option value="faible">Faible (incident mineur)</option>
                                <option value="moyenne" selected>Moyenne (nécessite attention)</option>
                                <option value="elevee">Élevée (impact sur la mission)</option>
                                <option value="critique">Critique (danger immédiat)</option>
                            </select>
                        </div>
                        
                        <div class="form-group text-center">
                            <button type="submit" class="btn btn-danger">
                                <i class="fas fa-exclamation-triangle"></i> Signaler l'incident
                            </button>
                            <a href="mes_missions.php" class="btn btn-secondary">Annuler</a>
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