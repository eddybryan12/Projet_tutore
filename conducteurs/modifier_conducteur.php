<?php
/**
 * Modification d'un conducteur
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];
require_once __DIR__ . '/../inclusion/en_tete.php';

$page_title = "Modifier un conducteur";

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: liste_conducteurs.php');
    exit();
}

// Récupérer le conducteur
try {
    $sql = "SELECT * FROM conducteurs WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
    $conducteur = $stmt->fetch();
    
    if (!$conducteur) {
        header('Location: liste_conducteurs.php');
        exit();
    }
} catch (PDOException $e) {
    header('Location: liste_conducteurs.php');
    exit();
}

$erreur = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = nettoyerString($_POST['nom'] ?? '');
    $prenom = nettoyerString($_POST['prenom'] ?? '');
    $numero_permis = strtoupper(nettoyerString($_POST['numero_permis'] ?? ''));
    $categorie_permis = strtoupper(nettoyerString($_POST['categorie_permis'] ?? ''));
    $date_visite_medicale = $_POST['date_visite_medicale'] ?? '';
    $email = nettoyerString($_POST['email'] ?? '');
    $telephone = nettoyerString($_POST['telephone'] ?? '');
    $adresse = nettoyerString($_POST['adresse'] ?? '');
    $utilisateur_id = !empty($_POST['utilisateur_id']) ? (int)$_POST['utilisateur_id'] : null;
    
    // Validation
    if (empty($nom) || empty($prenom) || empty($numero_permis) || empty($categorie_permis) || empty($date_visite_medicale) || empty($email) || empty($telephone)) {
        $erreur = 'Veuillez remplir tous les champs obligatoires.';
    } elseif (!validerEmail($email)) {
        $erreur = 'Adresse email invalide.';
    } else {
        try {
            // Vérifier si le numéro de permis existe déjà (pour un autre conducteur)
            $sqlCheck = "SELECT COUNT(*) FROM conducteurs WHERE numero_permis = :numero_permis AND id != :id";
            $stmtCheck = $pdo->prepare($sqlCheck);
            $stmtCheck->execute([':numero_permis' => $numero_permis, ':id' => $id]);
            if ($stmtCheck->fetchColumn() > 0) {
                $erreur = 'Ce numéro de permis est déjà enregistré par un autre conducteur.';
            } else {
                // Mettre à jour
                $sql = "UPDATE conducteurs SET 
                        utilisateur_id = :utilisateur_id,
                        nom = :nom,
                        prenom = :prenom,
                        numero_permis = :numero_permis,
                        categorie_permis = :categorie_permis,
                        date_visite_medicale = :date_visite_medicale,
                        email = :email,
                        telephone = :telephone,
                        adresse = :adresse
                        WHERE id = :id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':utilisateur_id' => $utilisateur_id,
                    ':nom' => $nom,
                    ':prenom' => $prenom,
                    ':numero_permis' => $numero_permis,
                    ':categorie_permis' => $categorie_permis,
                    ':date_visite_medicale' => $date_visite_medicale,
                    ':email' => $email,
                    ':telephone' => $telephone,
                    ':adresse' => $adresse ?: null,
                    ':id' => $id
                ]);
                
                // Journaliser
                journaliserAction($_SESSION['utilisateur']['id'], "Modification conducteur: $nom $prenom", 'conducteurs', $id);
                
                $success = "Conducteur modifié avec succès.";
                
                // Recharger les données
                $stmt = $pdo->prepare("SELECT * FROM conducteurs WHERE id = :id");
                $stmt->execute([':id' => $id]);
                $conducteur = $stmt->fetch();
            }
        } catch (PDOException $e) {
            $erreur = "Erreur lors de la modification du conducteur.";
        }
    }
}

// Récupérer les utilisateurs pour liaison
try {
    $stmtUsers = $pdo->query("SELECT id, nom, prenom, email FROM utilisateurs WHERE role = 'conducteur' ORDER BY nom, prenom");
    $utilisateurs = $stmtUsers->fetchAll();
} catch (PDOException $e) {
    $utilisateurs = [];
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-user-edit"></i> Modifier le conducteur</h4>
                    <a href="liste_conducteurs.php" class="btn btn-secondary">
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
                                    <label>Nom *</label>
                                    <input type="text" name="nom" class="form-control" required value="<?php echo htmlspecialchars($conducteur['nom']); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Prénom *</label>
                                    <input type="text" name="prenom" class="form-control" required value="<?php echo htmlspecialchars($conducteur['prenom']); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Numéro de permis *</label>
                                    <input type="text" name="numero_permis" class="form-control" required value="<?php echo htmlspecialchars($conducteur['numero_permis']); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Catégorie de permis *</label>
                                    <input type="text" name="categorie_permis" class="form-control" required value="<?php echo htmlspecialchars($conducteur['categorie_permis']); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Date visite médicale *</label>
                                    <input type="date" name="date_visite_medicale" class="form-control" required value="<?php echo $conducteur['date_visite_medicale']; ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Lier à un compte utilisateur</label>
                                    <select name="utilisateur_id" class="form-control">
                                        <option value="">Aucun</option>
                                        <?php foreach ($utilisateurs as $user): ?>
                                        <option value="<?php echo $user['id']; ?>" <?php echo $conducteur['utilisateur_id'] == $user['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($user['prenom'] . ' ' . $user['nom'] . ' (' . $user['email'] . ')'); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Email *</label>
                                    <input type="email" name="email" class="form-control" required value="<?php echo htmlspecialchars($conducteur['email']); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Téléphone *</label>
                                    <input type="tel" name="telephone" class="form-control" required value="<?php echo htmlspecialchars($conducteur['telephone']); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Adresse</label>
                            <textarea name="adresse" class="form-control" rows="2"><?php echo htmlspecialchars($conducteur['adresse'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="form-group text-center">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Enregistrer
                            </button>
                            <a href="liste_conducteurs.php" class="btn btn-secondary">Annuler</a>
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