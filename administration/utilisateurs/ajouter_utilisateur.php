<?php
/**
 * Ajout d'un utilisateur avec envoi d'email
 */

require_once __DIR__ . '/../../inclusion/controle_acces.php';
$roles_requis = ROLE_ADMINISTRATEUR;
require_once __DIR__ . '/../../inclusion/en_tete.php';
require_once __DIR__ . '/../../librairies/envoi_email.php';

$page_title = "Ajouter un utilisateur";

$erreur = '';
$success = '';
$redirect = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = nettoyerString($_POST['nom'] ?? '');
    $prenom = nettoyerString($_POST['prenom'] ?? '');
    $email = nettoyerString($_POST['email'] ?? '');
    $telephone = nettoyerString($_POST['telephone'] ?? '');
    $role = nettoyerString($_POST['role'] ?? '');
    $actif = isset($_POST['actif']) ? 1 : 0;
    
    // Validation
    if (empty($nom) || empty($prenom) || empty($email) || empty($role)) {
        $erreur = 'Veuillez remplir tous les champs obligatoires.';
    } elseif (!validerEmail($email)) {
        $erreur = 'Adresse email invalide.';
    } elseif (!in_array($role, [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE, ROLE_CONDUCTEUR])) {
        $erreur = 'Rôle invalide.';
    } else {
        try {
            // Vérifier si l'email existe déjà
            $sqlCheck = "SELECT COUNT(*) FROM utilisateurs WHERE email = :email";
            $stmtCheck = $pdo->prepare($sqlCheck);
            $stmtCheck->execute([':email' => $email]);
            if ($stmtCheck->fetchColumn() > 0) {
                $erreur = 'Cet email est déjà utilisé.';
            } else {
                // Générer un mot de passe temporaire
                $mot_de_passe_temporaire = genererMotDePasse(10);
                $hash = password_hash($mot_de_passe_temporaire, PASSWORD_DEFAULT);
                
                // Gérer la photo de profil
                $photo_profil = null;
                if (isset($_FILES['photo_profil']) && $_FILES['photo_profil']['error'] === UPLOAD_ERR_OK) {
                    $upload = telechargerFichier($_FILES['photo_profil'], CHEMIN_PHOTOS_PROFIL, ['jpg', 'jpeg', 'png']);
                    if ($upload['succes']) {
                        $photo_profil = $upload['nom_fichier'];
                    }
                }
                
                // Insérer l'utilisateur
                $sql = "INSERT INTO utilisateurs (nom, prenom, email, telephone, mot_de_passe, role, photo_profil, actif) 
                        VALUES (:nom, :prenom, :email, :telephone, :password, :role, :photo, :actif)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':nom' => $nom,
                    ':prenom' => $prenom,
                    ':email' => $email,
                    ':telephone' => $telephone ?: null,
                    ':password' => $hash,
                    ':role' => $role,
                    ':photo' => $photo_profil,
                    ':actif' => $actif
                ]);
                
                $utilisateur_id = $pdo->lastInsertId();
                
                // Journaliser
                journaliserAction($_SESSION['utilisateur']['id'], "Ajout utilisateur: $email", 'utilisateurs', $utilisateur_id);
                
                // === ENVOI DE L'EMAIL ===
                $email_envoye = false;
                $email_erreur = '';
                
                // Sujet de l'email
                $sujet = "Bienvenue sur " . NOM_APPLICATION . " - Vos identifiants de connexion";
                
                // Corps de l'email en HTML
                $corps = '
                <!DOCTYPE html>
                <html>
                <head>
                    <meta charset="UTF-8">
                    <style>
                        body { font-family: Arial, sans-serif; line-height: 1.6; }
                        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                        .header { background: #2c3e50; color: white; padding: 20px; text-align: center; }
                        .content { padding: 20px; background: #f9f9f9; }
                        .info { background: white; padding: 15px; border-radius: 5px; margin: 15px 0; }
                        .footer { text-align: center; padding: 10px; font-size: 12px; color: #666; }
                        .btn { background: #3498db; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block; }
                        .label { font-weight: bold; color: #2c3e50; }
                    </style>
                </head>
                <body>
                    <div class="container">
                        <div class="header">
                            <h2>' . NOM_APPLICATION . '</h2>
                        </div>
                        <div class="content">
                            <h3>Bonjour ' . htmlspecialchars($prenom) . ' ' . htmlspecialchars($nom) . ',</h3>
                            <p>Un compte a été créé pour vous sur notre plateforme de gestion de parc automobile.</p>
                            
                            <div class="info">
                                <p><strong>Vos identifiants de connexion :</strong></p>
                                <p>🔐 <span class="label">Email :</span> <strong>' . htmlspecialchars($email) . '</strong></p>
                                <p>🔑 <span class="label">Mot de passe temporaire :</span> <strong style="color: #e74c3c;">' . $mot_de_passe_temporaire . '</strong></p>
                            </div>
                            
                            <p><strong>Informations du compte :</strong></p>
                            <ul>
                                <li>👤 <span class="label">Rôle :</span> ' . ucfirst($role) . '</li>
                                <li>📅 <span class="label">Date de création :</span> ' . date('d/m/Y H:i') . '</li>
                            </ul>
                            
                            <p>⚠️ <strong>Important :</strong> Ce mot de passe est temporaire. Nous vous recommandons de le changer dès votre première connexion.</p>
                            
                            <p style="text-align: center; margin: 30px 0;">
                                <a href="' . URL_BASE . 'authentification/connexion.php" class="btn">🔗 Se connecter</a>
                            </p>
                            
                            <hr>
                            <p style="font-size: 12px;">Si vous n\'êtes pas à l\'origine de cette création, veuillez contacter l\'administrateur.</p>
                        </div>
                        <div class="footer">
                            <p>' . NOM_APPLICATION . ' - Tous droits réservés</p>
                        </div>
                    </div>
                </body>
                </html>';
                
                // Texte alternatif pour les clients email sans HTML
                $alt_body = "Bonjour $prenom $nom,\n\n";
                $alt_body .= "Un compte a été créé pour vous sur " . NOM_APPLICATION . ".\n\n";
                $alt_body .= "Vos identifiants de connexion :\n";
                $alt_body .= "Email : $email\n";
                $alt_body .= "Mot de passe temporaire : $mot_de_passe_temporaire\n\n";
                $alt_body .= "Rôle : " . ucfirst($role) . "\n";
                $alt_body .= "Date de création : " . date('d/m/Y H:i') . "\n\n";
                $alt_body .= "Ce mot de passe est temporaire. Veuillez le changer dès votre première connexion.\n\n";
                $alt_body .= "Lien de connexion : " . URL_BASE . "authentification/connexion.php\n\n";
                $alt_body .= NOM_APPLICATION;
                
                // Envoyer l'email
                try {
                    $emailer = new EnvoiEmail();
                    $email_envoye = $emailer->envoyerEmail($email, $sujet, $corps, "$prenom $nom");
                    
                    if ($email_envoye) {
                        $success = "Utilisateur ajouté avec succès. Un email contenant le mot de passe temporaire a été envoyé à <strong>$email</strong>";
                    } else {
                        $success = "Utilisateur ajouté avec succès. Mot de passe temporaire: <strong>$mot_de_passe_temporaire</strong><br>
                                   ⚠️ L'envoi de l'email a échoué. Veuillez noter ce mot de passe et le communiquer à l'utilisateur.";
                    }
                } catch (Exception $e) {
                    $success = "Utilisateur ajouté avec succès. Mot de passe temporaire: <strong>$mot_de_passe_temporaire</strong><br>
                               ⚠️ L'envoi de l'email a échoué. Veuillez noter ce mot de passe et le communiquer à l'utilisateur.";
                }
                
                $redirect = true;
            }
        } catch (PDOException $e) {
            $erreur = "Erreur lors de l'ajout de l'utilisateur.";
        }
    }
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-user-plus"></i> Ajouter un utilisateur</h4>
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
                        <?php if ($redirect): ?>
                        <script>setTimeout(function(){ window.location.href = "liste_utilisateurs.php"; }, 5000);</script>
                        <?php endif; ?>
                    <?php else: ?>
                    
                    <form method="POST" action="" enctype="multipart/form-data">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Nom *</label>
                                    <input type="text" name="nom" class="form-control" required value="<?php echo htmlspecialchars($_POST['nom'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Prénom *</label>
                                    <input type="text" name="prenom" class="form-control" required value="<?php echo htmlspecialchars($_POST['prenom'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Email *</label>
                                    <input type="email" name="email" class="form-control" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Téléphone</label>
                                    <input type="tel" name="telephone" class="form-control" value="<?php echo htmlspecialchars($_POST['telephone'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Rôle *</label>
                                    <select name="role" class="form-control" required>
                                        <option value="">Sélectionner un rôle</option>
                                        <option value="administrateur" <?php echo ($_POST['role'] ?? '') == 'administrateur' ? 'selected' : ''; ?>>Administrateur</option>
                                        <option value="gestionnaire" <?php echo ($_POST['role'] ?? '') == 'gestionnaire' ? 'selected' : ''; ?>>Gestionnaire</option>
                                        <option value="conducteur" <?php echo ($_POST['role'] ?? '') == 'conducteur' ? 'selected' : ''; ?>>Conducteur</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Photo de profil</label>
                                    <input type="file" name="photo_profil" class="form-control" accept="image/*">
                                    <small class="text-muted">Format: JPG, PNG. Max: 2MB</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="checkbox-inline">
                                <input type="checkbox" name="actif" <?php echo (!isset($_POST['actif']) || $_POST['actif']) ? 'checked' : ''; ?>> 
                                Activer le compte immédiatement
                            </label>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> 
                            Un mot de passe temporaire sera généré automatiquement et envoyé par email à l'utilisateur.
                        </div>
                        
                        <div class="form-group text-center">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Créer et envoyer l'email
                            </button>
                            <a href="liste_utilisateurs.php" class="btn btn-secondary">Annuler</a>
                        </div>
                    </form>
                    
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../../inclusion/pied_page.php';
?>