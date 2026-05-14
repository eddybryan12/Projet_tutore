<?php
/**
 * Modification d'une amende
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];
require_once __DIR__ . '/../inclusion/en_tete.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: liste_amendes.php');
    exit();
}

// Récupérer l'amende
try {
    $sql = "SELECT a.*, v.immatriculation, c.nom, c.prenom 
            FROM amendes a
            LEFT JOIN vehicules v ON a.vehicule_id = v.id
            LEFT JOIN conducteurs c ON a.conducteur_id = c.id
            WHERE a.id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
    $amende = $stmt->fetch();
    
    if (!$amende) {
        header('Location: liste_amendes.php');
        exit();
    }
    
    // Récupérer les listes
    $stmtVehicules = $pdo->query("SELECT id, immatriculation, marque, modele FROM vehicules ORDER BY immatriculation");
    $vehicules = $stmtVehicules->fetchAll();
    
    $stmtConducteurs = $pdo->query("SELECT id, nom, prenom FROM conducteurs ORDER BY nom, prenom");
    $conducteurs = $stmtConducteurs->fetchAll();
    
} catch (PDOException $e) {
    header('Location: liste_amendes.php');
    exit();
}

$erreur = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vehicule_id = (int)($_POST['vehicule_id'] ?? 0);
    $conducteur_id = (int)($_POST['conducteur_id'] ?? 0);
    $date_amende = $_POST['date_amende'] ?? '';
    $motif = nettoyerString($_POST['motif'] ?? '');
    $montant = (float)($_POST['montant'] ?? 0);
    $autorite_emettrice = nettoyerString($_POST['autorite_emettrice'] ?? '');
    $responsabilite = nettoyerString($_POST['responsabilite'] ?? '');
    $statut = nettoyerString($_POST['statut'] ?? '');
    
    // Validation
    if ($vehicule_id <= 0 || $conducteur_id <= 0 || empty($date_amende) || empty($motif) || $montant <= 0) {
        $erreur = 'Veuillez remplir tous les champs obligatoires.';
    } else {
        try {
            // Gérer le justificatif
            $justificatif = $amende['justificatif'];
            if (isset($_FILES['justificatif']) && $_FILES['justificatif']['error'] === UPLOAD_ERR_OK) {
                $upload = telechargerFichier($_FILES['justificatif'], CHEMIN_UPLOADS . 'justificatifs_amendes/', ['pdf', 'jpg', 'jpeg', 'png']);
                if ($upload['succes']) {
                    if ($justificatif && file_exists(CHEMIN_UPLOADS . 'justificatifs_amendes/' . $justificatif)) {
                        unlink(CHEMIN_UPLOADS . 'justificatifs_amendes/' . $justificatif);
                    }
                    $justificatif = $upload['nom_fichier'];
                }
            }
            
            // Mettre à jour
            $sql = "UPDATE amendes SET 
                    vehicule_id = :vehicule_id,
                    conducteur_id = :conducteur_id,
                    date_amende = :date_amende,
                    motif = :motif,
                    montant = :montant,
                    autorite_emettrice = :autorite,
                    responsabilite = :responsabilite,
                    statut = :statut,
                    justificatif = :justificatif
                    WHERE id = :id";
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
                ':justificatif' => $justificatif,
                ':id' => $id
            ]);
            
            // Journaliser
            journaliserAction($_SESSION['utilisateur']['id'], "Modification amende #$id", 'amendes', $id);
            
            $success = "Amende modifiée avec succès.";
            
        } catch (PDOException $e) {
            $erreur = "Erreur lors de la modification.";
        }
    }
}

$page_title = "Modifier l'amende";
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-edit"></i> Modifier l'amende</h4>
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
                    <?php endif; ?>
                    
                    <form method="POST" action="" enctype="multipart/form-data">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Véhicule *</label>
                                    <select name="vehicule_id" class="form-control" required>
                                        <option value="">Sélectionner un véhicule</option>
                                        <?php foreach ($vehicules as $vehicule): ?>
                                        <option value="<?php echo $vehicule['id']; ?>" <?php echo $amende['vehicule_id'] == $vehicule['id'] ? 'selected' : ''; ?>>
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
                                        <option value="<?php echo $conducteur['id']; ?>" <?php echo $amende['conducteur_id'] == $conducteur['id'] ? 'selected' : ''; ?>>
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
                                    <input type="date" name="date_amende" class="form-control" required value="<?php echo $amende['date_amende']; ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Autorité émettrice</label>
                                    <input type="text" name="autorite_emettrice" class="form-control" value="<?php echo htmlspecialchars($amende['autorite_emettrice'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Motif *</label>
                            <textarea name="motif" class="form-control" rows="3" required><?php echo htmlspecialchars($amende['motif']); ?></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Montant (FCFA) *</label>
                                    <input type="number" step="500" name="montant" class="form-control" required value="<?php echo $amende['montant']; ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Responsabilité *</label>
                                    <select name="responsabilite" class="form-control" required>
                                        <option value="conducteur" <?php echo $amende['responsabilite'] == 'conducteur' ? 'selected' : ''; ?>>Conducteur</option>
                                        <option value="institution" <?php echo $amende['responsabilite'] == 'institution' ? 'selected' : ''; ?>>Institution</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Statut *</label>
                                    <select name="statut" class="form-control" required>
                                        <option value="impayee" <?php echo $amende['statut'] == 'impayee' ? 'selected' : ''; ?>>Impayée</option>
                                        <option value="payee" <?php echo $amende['statut'] == 'payee' ? 'selected' : ''; ?>>Payée</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Justificatif actuel</label>
                                    <?php if ($amende['justificatif']): ?>
                                        <div class="mb-2">
                                            <a href="<?php echo URL_BASE; ?>ressources/uploads/justificatifs_amendes/<?php echo $amende['justificatif']; ?>" target="_blank" class="btn btn-sm btn-success">
                                                <i class="fas fa-file-pdf"></i> Voir le justificatif
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                    <input type="file" name="justificatif" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group text-center">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Enregistrer
                            </button>
                            <a href="liste_amendes.php" class="btn btn-secondary">Annuler</a>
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