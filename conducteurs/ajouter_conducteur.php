<?php
/**
 * Ajout d'un conducteur avec envoi d'email
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];
require_once __DIR__ . '/../inclusion/en_tete.php';
require_once __DIR__ . '/../librairies/envoi_email.php';

$page_title = "Ajouter un conducteur";

$erreur = '';
$success = '';
$redirect = false;
$mot_de_passe_temporaire = '';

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
    $creer_compte_utilisateur = isset($_POST['creer_compte_utilisateur']) ? true : false;
    
    // Validation
    if (empty($nom) || empty($prenom) || empty($numero_permis) || empty($categorie_permis) || empty($date_visite_medicale) || empty($email) || empty($telephone)) {
        $erreur = 'Veuillez remplir tous les champs obligatoires.';
    } elseif (!validerEmail($email)) {
        $erreur = 'Adresse email invalide.';
    } else {
        try {
            // Vérifier si le numéro de permis existe déjà
            $sqlCheck = "SELECT COUNT(*) FROM conducteurs WHERE numero_permis = :numero_permis";
            $stmtCheck = $pdo->prepare($sqlCheck);
            $stmtCheck->execute([':numero_permis' => $numero_permis]);
            if ($stmtCheck->fetchColumn() > 0) {
                $erreur = 'Ce numéro de permis est déjà enregistré.';
            } else {
                $utilisateur_created_id = null;
                $mot_de_passe_temporaire = '';
                
                // Si on doit créer un compte utilisateur
                if ($creer_compte_utilisateur) {
                    // Vérifier si l'email existe déjà dans utilisateurs
                    $sqlCheckUser = "SELECT COUNT(*) FROM utilisateurs WHERE email = :email";
                    $stmtCheckUser = $pdo->prepare($sqlCheckUser);
                    $stmtCheckUser->execute([':email' => $email]);
                    if ($stmtCheckUser->fetchColumn() > 0) {
                        $erreur = 'Cet email est déjà utilisé par un compte utilisateur.';
                    } else {
                        // Générer un mot de passe temporaire
                        $mot_de_passe_temporaire = genererMotDePasse(10);
                        $hash = password_hash($mot_de_passe_temporaire, PASSWORD_DEFAULT);
                        
                        // Créer l'utilisateur
                        $sqlUser = "INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role, actif, date_creation) 
                                   VALUES (:nom, :prenom, :email, :password, 'conducteur', 1, NOW())";
                        $stmtUser = $pdo->prepare($sqlUser);
                        $stmtUser->execute([
                            ':nom' => $nom,
                            ':prenom' => $prenom,
                            ':email' => $email,
                            ':password' => $hash
                        ]);
                        $utilisateur_created_id = $pdo->lastInsertId();
                    }
                }
                
                if (empty($erreur)) {
                    // Insérer le conducteur
                    $sql = "INSERT INTO conducteurs (utilisateur_id, nom, prenom, numero_permis, categorie_permis, date_visite_medicale, email, telephone, adresse) 
                            VALUES (:utilisateur_id, :nom, :prenom, :numero_permis, :categorie_permis, :date_visite_medicale, :email, :telephone, :adresse)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        ':utilisateur_id' => $utilisateur_created_id ?: $utilisateur_id,
                        ':nom' => $nom,
                        ':prenom' => $prenom,
                        ':numero_permis' => $numero_permis,
                        ':categorie_permis' => $categorie_permis,
                        ':date_visite_medicale' => $date_visite_medicale,
                        ':email' => $email,
                        ':telephone' => $telephone,
                        ':adresse' => $adresse ?: null
                    ]);
                    
                    $conducteur_id = $pdo->lastInsertId();
                    
                    // Journaliser
                    journaliserAction($_SESSION['utilisateur']['id'], "Ajout conducteur: $nom $prenom", 'conducteurs', $conducteur_id);
                    
                    // === ENVOI DE L'EMAIL ===
                    if ($creer_compte_utilisateur && $utilisateur_created_id) {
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
                                    <p>Un compte conducteur a été créé pour vous sur notre plateforme de gestion de parc automobile.</p>
                                    
                                    <div class="info">
                                        <p><strong>Vos identifiants de connexion :</strong></p>
                                        <p>🔐 <span class="label">Email :</span> <strong>' . htmlspecialchars($email) . '</strong></p>
                                        <p>🔑 <span class="label">Mot de passe temporaire :</span> <strong style="color: #e74c3c;">' . $mot_de_passe_temporaire . '</strong></p>
                                    </div>
                                    
                                    <p><strong>Informations du compte :</strong></p>
                                    <ul>
                                        <li>👤 <span class="label">Rôle :</span> Conducteur</li>
                                        <li>📅 <span class="label">Date de création :</span> ' . date('d/m/Y H:i') . '</li>
                                        <li>🚗 <span class="label">N° Permis :</span> ' . htmlspecialchars($numero_permis) . '</li>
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
                        
                        // Texte alternatif
                        $alt_body = "Bonjour $prenom $nom,\n\n";
                        $alt_body .= "Un compte conducteur a été créé pour vous sur " . NOM_APPLICATION . ".\n\n";
                        $alt_body .= "Vos identifiants de connexion :\n";
                        $alt_body .= "Email : $email\n";
                        $alt_body .= "Mot de passe temporaire : $mot_de_passe_temporaire\n\n";
                        $alt_body .= "Rôle : Conducteur\n";
                        $alt_body .= "N° Permis : $numero_permis\n";
                        $alt_body .= "Date de création : " . date('d/m/Y H:i') . "\n\n";
                        $alt_body .= "Ce mot de passe est temporaire. Veuillez le changer dès votre première connexion.\n\n";
                        $alt_body .= "Lien de connexion : " . URL_BASE . "authentification/connexion.php\n\n";
                        $alt_body .= NOM_APPLICATION;
                        
                        // Envoyer l'email
                        try {
                            $emailer = new EnvoiEmail();
                            $email_envoye = $emailer->envoyerEmail($email, $sujet, $corps, "$prenom $nom");
                            
                            if ($email_envoye) {
                                $success = "Conducteur ajouté avec succès. Un email contenant le mot de passe temporaire a été envoyé à <strong>$email</strong>";
                            } else {
                                $success = "Conducteur ajouté avec succès. Mot de passe temporaire: <strong>$mot_de_passe_temporaire</strong><br>
                                           ⚠️ L'envoi de l'email a échoué. Veuillez noter ce mot de passe et le communiquer au conducteur.";
                            }
                        } catch (Exception $e) {
                            $success = "Conducteur ajouté avec succès. Mot de passe temporaire: <strong>$mot_de_passe_temporaire</strong><br>
                                       ⚠️ L'envoi de l'email a échoué. Veuillez noter ce mot de passe et le communiquer au conducteur.";
                        }
                    } else {
                        $success = "Conducteur ajouté avec succès. Aucun compte utilisateur n'a été créé pour ce conducteur.";
                    }
                    
                    $redirect = true;
                }
            }
        } catch (PDOException $e) {
            $erreur = "Erreur lors de l'ajout du conducteur.";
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
                    <h4><i class="fas fa-user-plus"></i> Ajouter un conducteur</h4>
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
                        <?php if ($redirect): ?>
                        <script>setTimeout(function(){ window.location.href = "liste_conducteurs.php"; }, 5000);</script>
                        <?php endif; ?>
                    <?php else: ?>
                    
                    <form method="POST" action="">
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
                                    <label>Numéro de permis *</label>
                                    <input type="text" name="numero_permis" class="form-control" required value="<?php echo htmlspecialchars($_POST['numero_permis'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Catégorie de permis *</label>
                                    <input type="text" name="categorie_permis" class="form-control" required value="<?php echo htmlspecialchars($_POST['categorie_permis'] ?? ''); ?>" placeholder="A, B, C, D...">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Date visite médicale *</label>
                                    <input type="date" name="date_visite_medicale" class="form-control" required value="<?php echo htmlspecialchars($_POST['date_visite_medicale'] ?? ''); ?>">
                                    <small class="text-muted">Valable 5 ans</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Lier à un compte utilisateur existant</label>
                                    <select name="utilisateur_id" class="form-control">
                                        <option value="">Aucun (compte séparé)</option>
                                        <?php foreach ($utilisateurs as $user): ?>
                                        <option value="<?php echo $user['id']; ?>" <?php echo ($_POST['utilisateur_id'] ?? '') == $user['id'] ? 'selected' : ''; ?>>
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
                                    <input type="email" name="email" class="form-control" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Téléphone *</label>
                                    <input type="tel" name="telephone" class="form-control" required value="<?php echo htmlspecialchars($_POST['telephone'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Adresse</label>
                            <textarea name="adresse" class="form-control" rows="2"><?php echo htmlspecialchars($_POST['adresse'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label class="checkbox-inline">
                                <input type="checkbox" name="creer_compte_utilisateur" value="1" <?php echo isset($_POST['creer_compte_utilisateur']) ? 'checked' : ''; ?>> 
                                Créer automatiquement un compte utilisateur pour ce conducteur (envoi d'email)
                            </label>
                            <small class="text-muted d-block">Si coché, un compte utilisateur sera créé avec le rôle "conducteur" et les identifiants seront envoyés par email.</small>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> 
                            Un mot de passe temporaire sera généré automatiquement et envoyé par email au conducteur si la case ci-dessus est cochée.
                        </div>
                        
                        <div class="form-group text-center">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Enregistrer
                            </button>
                            <a href="liste_conducteurs.php" class="btn btn-secondary">Annuler</a>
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