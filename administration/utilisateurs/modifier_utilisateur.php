<?php
/**
 * Modification d'un utilisateur
 */

require_once __DIR__ . '/../../inclusion/controle_acces.php';
$roles_requis = ROLE_ADMINISTRATEUR;
require_once __DIR__ . '/../../inclusion/en_tete.php';

$page_title = "Modifier un utilisateur";

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: liste_utilisateurs.php');
    exit();
}

// Récupérer l'utilisateur
try {
    $sql = "SELECT * FROM utilisateurs WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
    $utilisateur = $stmt->fetch();
    
    if (!$utilisateur) {
        header('Location: liste_utilisateurs.php');
        exit();
    }
} catch (PDOException $e) {
    header('Location: liste_utilisateurs.php');
    exit();
}

$erreur = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = nettoyerString($_POST['nom'] ?? '');
    $prenom = nettoyerString($_POST['prenom'] ?? '');
    $email = nettoyerString($_POST['email'] ?? '');
    $telephone = nettoyerString($_POST['telephone'] ?? '');
    $role = nettoyerString($_POST['role'] ?? '');
    $actif = isset($_POST['actif']) ? 1 : 0;
    $nouveau_mot_de_passe = $_POST['nouveau_mot_de_passe'] ?? '';
    
    // Validation
    if (empty($nom) || empty($prenom) || empty($email) || empty($role)) {
        $erreur = 'Veuillez remplir tous les champs obligatoires.';
    } elseif (!validerEmail($email)) {
        $erreur = 'Adresse email invalide.';
    } elseif (!in_array($role, [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE, ROLE_CONDUCTEUR])) {
        $erreur = 'Rôle invalide.';
    } else {
        try {
            // Vérifier si l'email existe déjà (pour un autre utilisateur)
            $sqlCheck = "SELECT COUNT(*) FROM utilisateurs WHERE email = :email AND id != :id";
            $stmtCheck = $pdo->prepare($sqlCheck);
            $stmtCheck->execute([':email' => $email, ':id' => $id]);
            if ($stmtCheck->fetchColumn() > 0) {
                $erreur = 'Cet email est déjà utilisé par un autre utilisateur.';
            } else {
                // Gérer la photo de profil
                $photo_profil = $utilisateur['photo_profil'];
                if (isset($_FILES['photo_profil']) && $_FILES['photo_profil']['error'] === UPLOAD_ERR_OK) {
                    $upload = telechargerFichier($_FILES['photo_profil'], CHEMIN_PHOTOS_PROFIL, ['jpg', 'jpeg', 'png']);
                    if ($upload['succes']) {
                        // Supprimer l'ancienne photo
                        if ($photo_profil && file_exists(CHEMIN_PHOTOS_PROFIL . $photo_profil)) {
                            unlink(CHEMIN_PHOTOS_PROFIL . $photo_profil);
                        }
                        $photo_profil = $upload['nom_fichier'];
                    }
                }
                
                // Préparer la requête de mise à jour
                $sql = "UPDATE utilisateurs SET 
                        nom = :nom, 
                        prenom = :prenom, 
                        email = :email, 
                        telephone = :telephone, 
                        role = :role, 
                        photo_profil = :photo, 
                        actif = :actif";
                
                $params = [
                    ':nom' => $nom,
                    ':prenom' => $prenom,
                    ':email' => $email,
                    ':telephone' => $telephone ?: null,
                    ':role' => $role,
                    ':photo' => $photo_profil,
                    ':actif' => $actif,
                    ':id' => $id
                ];
                
                // Si nouveau mot de passe
                if (!empty($nouveau_mot_de_passe)) {
                    if (strlen($nouveau_mot_de_passe) < 8) {
                        $erreur = 'Le mot de passe doit contenir au moins 8 caractères.';
                    } else {
                        $sql .= ", mot_de_passe = :password";
                        $params[':password'] = password_hash($nouveau_mot_de_passe, PASSWORD_DEFAULT);
                    }
                }
                
                if (empty($erreur)) {
                    $sql .= " WHERE id = :id";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    
                    // Journaliser
                    journaliserAction($_SESSION['utilisateur']['id'], "Modification utilisateur: $email", 'utilisateurs', $id);
                    
                    $success = "Utilisateur modifié avec succès.";
                    
                    if (!empty($nouveau_mot_de_passe)) {
                        $success .= " Nouveau mot de passe: <strong>$nouveau_mot_de_passe</strong>";
                    }
                    
                    // Recharger les données
                    $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = :id");
                    $stmt->execute([':id' => $id]);
                    $utilisateur = $stmt->fetch();
                }
            }
        } catch (PDOException $e) {
            $erreur = "Erreur lors de la modification de l'utilisateur.";
        }
    }
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-user-edit"></i> Modifier l'utilisateur</h4>
                    <a href="liste_utilisateurs.php" class="btn btn-secondary">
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
                                    <label>Nom *</label>
                                    <input type="text" name="nom" class="form-control" required value="<?php echo htmlspecialchars($utilisateur['nom']); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Prénom *</label>
                                    <input type="text" name="prenom" class="form-control" required value="<?php echo htmlspecialchars($utilisateur['prenom']); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Email *</label>
                                    <input type="email" name="email" class="form-control" required value="<?php echo htmlspecialchars($utilisateur['email']); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Téléphone</label>
                                    <input type="tel" name="telephone" class="form-control" value="<?php echo htmlspecialchars($utilisateur['telephone'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Rôle *</label>
                                    <select name="role" class="form-control" required>
                                        <option value="administrateur" <?php echo $utilisateur['role'] == 'administrateur' ? 'selected' : ''; ?>>Administrateur</option>
                                        <option value="gestionnaire" <?php echo $utilisateur['role'] == 'gestionnaire' ? 'selected' : ''; ?>>Gestionnaire</option>
                                        <option value="conducteur" <?php echo $utilisateur['role'] == 'conducteur' ? 'selected' : ''; ?>>Conducteur</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Photo de profil</label>
                                    <?php if ($utilisateur['photo_profil']): ?>
                                        <div class="mb-2">
                                            <img src="<?php echo URL_BASE; ?>ressources/images/photos_profil/<?php echo $utilisateur['photo_profil']; ?>" style="width: 50px; height: 50px; border-radius: 50%;">
                                        </div>
                                    <?php endif; ?>
                                    <input type="file" name="photo_profil" class="form-control" accept="image/*">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="checkbox-inline">
                                <input type="checkbox" name="actif" <?php echo $utilisateur['actif'] ? 'checked' : ''; ?>> 
                                Compte actif
                            </label>
                        </div>
                        
                        <div class="form-group">
                            <label>Nouveau mot de passe (laisser vide pour ne pas changer)</label>
                            <input type="password" name="nouveau_mot_de_passe" class="form-control">
                            <small class="text-muted">Minimum 8 caractères</small>
                        </div>
                        
                        <div class="form-group text-center">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Enregistrer
                            </button>
                            <a href="liste_utilisateurs.php" class="btn btn-secondary">Annuler</a>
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