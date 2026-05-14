<?php
/**
 * Ajout d'une amende
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];
require_once __DIR__ . '/../inclusion/en_tete.php';

$page_title = "Ajouter une amende";

$erreur = '';
$success = '';
$redirect = false;

// Récupérer les véhicules et conducteurs
try {
    $stmtVehicules = $pdo->query("SELECT id, immatriculation, marque, modele FROM vehicules ORDER BY immatriculation");
    $vehicules = $stmtVehicules->fetchAll();
    
    $stmtConducteurs = $pdo->query("SELECT id, nom, prenom FROM conducteurs ORDER BY nom, prenom");
    $conducteurs = $stmtConducteurs->fetchAll();
} catch (PDOException $e) {
    $vehicules = [];
    $conducteurs = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vehicule_id = (int)($_POST['vehicule_id'] ?? 0);
    $conducteur_id = (int)($_POST['conducteur_id'] ?? 0);
    $date_amende = $_POST['date_amende'] ?? '';
    $motif = nettoyerString($_POST['motif'] ?? '');
    $montant = (float)($_POST['montant'] ?? 0);
    $autorite_emettrice = nettoyerString($_POST['autorite_emettrice'] ?? '');
    $responsabilite = nettoyerString($_POST['responsabilite'] ?? 'conducteur');
    $statut = nettoyerString($_POST['statut'] ?? 'impayee');
    
    // Validation
    if ($vehicule_id <= 0 || $conducteur_id <= 0 || empty($date_amende) || empty($motif) || $montant <= 0) {
        $erreur = 'Veuillez remplir tous les champs obligatoires.';
    } else {
        try {
            // Gérer le justificatif
            $justificatif = null;
            if (isset($_FILES['justificatif']) && $_FILES['justificatif']['error'] === UPLOAD_ERR_OK) {
                $upload = telechargerFichier($_FILES['justificatif'], CHEMIN_UPLOADS . 'justificatifs_amendes/', ['pdf', 'jpg', 'jpeg', 'png']);
                if ($upload['succes']) {
                    $justificatif = $upload['nom_fichier'];
                }
            }
            
            // Insérer
            $sql = "INSERT INTO amendes (vehicule_id, conducteur_id, date_amende, motif, montant, autorite_emettrice, responsabilite, statut, justificatif) 
                    VALUES (:vehicule_id, :conducteur_id, :date_amende, :motif, :montant, :autorite, :responsabilite, :statut, :justificatif)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':vehicule_id' => $vehicule_id,
                ':conducteur_id' => $conducteur_id,
                ':date_amende' => $date_amende,
                ':motif' => $motif,
                ':montant' => $montant,
                ':autorite' => $autorite_emettrice ?: null,
                ':responsabilite' => $responsabilite,
                ':statut' => $statut,
                ':justificatif' => $justificatif
            ]);
            
            // Journaliser
            journaliserAction($_SESSION['utilisateur']['id'], "Ajout amende: $motif", 'amendes', $pdo->lastInsertId());
            
            $success = "Amende ajoutée avec succès.";
            $redirect = true;
            
        } catch (PDOException $e) {
            $erreur = "Erreur lors de l'ajout de l'amende.";
        }
    }
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-plus-circle"></i> Ajouter une amende</h4>
                    <a href="liste_amendes.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Retour
                    </a>
                </div>
                <div class="card-body">
                    <?php if ($erreur): ?>
                        <div class="alert alert-danger"><?php echo $erreur; ?></div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php if ($redirect): ?>
                        <script>setTimeout(function(){ window.location.href = "liste_amendes.php"; }, 2000);</script>
                        <?php endif; ?>
                    <?php else: ?>
                    
                    <form method="POST" action="" enctype="multipart/form-data">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Véhicule *</label>
                                    <select name="vehicule_id" class="form-control" required>
                                        <option value="">Sélectionner un véhicule</option>
                                        <?php foreach ($vehicules as $vehicule): ?>
                                        <option value="<?php echo $vehicule['id']; ?>">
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
                                        <option value="<?php echo $conducteur['id']; ?>">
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
                                    <label>Date de l'amende *</label>
                                    <input type="date" name="date_amende" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Autorité émettrice</label>
                                    <input type="text" name="autorite_emettrice" class="form-control" placeholder="Ex: Gendarmerie, Police...">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Motif *</label>
                            <textarea name="motif" class="form-control" rows="3" required placeholder="Décrivez le motif de l'amende..."></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Montant (FCFA) *</label>
                                    <input type="number" step="500" name="montant" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Responsabilité *</label>
                                    <select name="responsabilite" class="form-control" required>
                                        <option value="conducteur">Conducteur</option>
                                        <option value="institution">Institution</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Statut *</label>
                                    <select name="statut" class="form-control" required>
                                        <option value="impayee">Impayée</option>
                                        <option value="payee">Payée</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Justificatif (PDF, image)</label>
                                    <input type="file" name="justificatif" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                                </div>
                            </div>
                        </div>
                        
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle"></i>
                            Si la responsabilité est "Conducteur", le montant pourra être déduit de son salaire.
                        </div>
                        
                        <div class="form-group text-center">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Enregistrer
                            </button>
                            <a href="liste_amendes.php" class="btn btn-secondary">Annuler</a>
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