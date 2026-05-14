<?php
/**
 * Demande de réinitialisation du mot de passe - Version avec envoi d'un nouveau mot de passe
 */

require_once __DIR__ . '/../configuration/session.php';
require_once __DIR__ . '/../configuration/base_donnees.php';
require_once __DIR__ . '/../configuration/constantes.php';
require_once __DIR__ . '/../configuration/fonctions.php';
require_once __DIR__ . '/../librairies/envoi_email.php';

$message = '';
$erreur = '';
$email_envoye = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = nettoyerString($_POST['email'] ?? '');
    
    if (empty($email)) {
        $erreur = 'Veuillez saisir votre adresse email.';
    } elseif (!validerEmail($email)) {
        $erreur = 'Adresse email invalide.';
    } else {
        try {
            // Vérifier si l'email existe
            $sql = "SELECT id, nom, prenom, email FROM utilisateurs WHERE email = :email AND actif = 1";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':email' => $email]);
            $utilisateur = $stmt->fetch();
            
            if ($utilisateur) {
                // Générer un nouveau mot de passe
                $nouveau_mot_de_passe = genererMotDePasse(10);
                $hash = password_hash($nouveau_mot_de_passe, PASSWORD_DEFAULT);
                
                // Mettre à jour le mot de passe dans la base de données
                $sqlUpdate = "UPDATE utilisateurs SET mot_de_passe = :password WHERE id = :id";
                $stmtUpdate = $pdo->prepare($sqlUpdate);
                $stmtUpdate->execute([
                    ':password' => $hash,
                    ':id' => $utilisateur['id']
                ]);
                
                // Sujet de l'email
                $sujet = "Votre nouveau mot de passe - " . NOM_APPLICATION;
                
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
                        .info { background: white; padding: 15px; border-radius: 5px; margin: 15px 0; text-align: center; }
                        .footer { text-align: center; padding: 10px; font-size: 12px; color: #666; }
                        .btn { background: #3498db; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block; }
                        .password { font-size: 24px; font-weight: bold; color: #e74c3c; letter-spacing: 2px; }
                    </style>
                </head>
                <body>
                    <div class="container">
                        <div class="header">
                            <h2>' . NOM_APPLICATION . '</h2>
                        </div>
                        <div class="content">
                            <h3>Bonjour ' . htmlspecialchars($utilisateur['prenom']) . ' ' . htmlspecialchars($utilisateur['nom']) . ',</h3>
                            <p>Vous avez demandé la réinitialisation de votre mot de passe.</p>
                            
                            <div class="info">
                                <p><strong>Votre nouveau mot de passe est :</strong></p>
                                <p class="password">' . $nouveau_mot_de_passe . '</p>
                            </div>
                            
                            <p>⚠️ <strong>Important :</strong> Pour des raisons de sécurité, nous vous recommandons de changer ce mot de passe dès votre prochaine connexion.</p>
                            
                            <p style="text-align: center; margin: 30px 0;">
                                <a href="' . URL_BASE . 'authentification/connexion.php" class="btn">🔗 Se connecter</a>
                            </p>
                            
                            <hr>
                            <p style="font-size: 12px;">Si vous n\'êtes pas à l\'origine de cette demande, veuillez contacter immédiatement l\'administrateur.</p>
                        </div>
                        <div class="footer">
                            <p>' . NOM_APPLICATION . ' - Tous droits réservés</p>
                        </div>
                    </div>
                </body>
                </html>';
                
                // Texte alternatif
                $alt_body = "Bonjour " . $utilisateur['prenom'] . " " . $utilisateur['nom'] . ",\n\n";
                $alt_body .= "Vous avez demandé la réinitialisation de votre mot de passe.\n\n";
                $alt_body .= "Votre nouveau mot de passe est : " . $nouveau_mot_de_passe . "\n\n";
                $alt_body .= "Pour des raisons de sécurité, nous vous recommandons de changer ce mot de passe dès votre prochaine connexion.\n\n";
                $alt_body .= "Lien de connexion : " . URL_BASE . "authentification/connexion.php\n\n";
                $alt_body .= NOM_APPLICATION;
                
                // Envoyer l'email
                $emailer = new EnvoiEmail();
                $resultat = $emailer->envoyerEmail($email, $sujet, $corps, $utilisateur['prenom'] . ' ' . $utilisateur['nom']);
                
                if ($resultat) {
                    $email_envoye = true;
                    $message = "Un nouveau mot de passe a été envoyé à votre adresse email.";
                    journaliserAction($utilisateur['id'], 'Réinitialisation mot de passe (nouveau mot de passe envoyé)', 'authentification', $utilisateur['id']);
                } else {
                    $erreur = "Une erreur technique s'est produite lors de l'envoi de l'email. Veuillez réessayer plus tard.";
                }
            } else {
                $email_envoye = true;
                $message = "Si un compte existe avec cette adresse email, vous recevrez un nouveau mot de passe.";
            }
        } catch (PDOException $e) {
            $erreur = "Une erreur technique s'est produite. Veuillez réessayer plus tard.";
        } catch (Exception $e) {
            $erreur = "Une erreur technique s'est produite. Veuillez réessayer plus tard.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mot de passe oublié - <?php echo NOM_APPLICATION; ?></title>
    <link rel="stylesheet" href="<?php echo URL_BASE; ?>ressources/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #2c3e50, #1a252f);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .container {
            max-width: 450px;
            width: 100%;
            margin: 20px;
        }
        .card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            overflow: hidden;
        }
        .card-header {
            background: #2c3e50;
            color: white;
            padding: 25px;
            text-align: center;
        }
        .card-header h2 {
            margin: 0;
            font-size: 22px;
        }
        .card-body {
            padding: 30px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-control {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        .btn-submit {
            width: 100%;
            padding: 12px;
            background: #2c3e50;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
        }
        .btn-submit:hover {
            background: #1a252f;
        }
        .btn-back {
            display: block;
            text-align: center;
            margin-top: 15px;
            color: #2c3e50;
            text-decoration: none;
        }
        .alert {
            padding: 12px 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-key fa-2x mb-2"></i>
                <h2>Mot de passe oublié</h2>
            </div>
            <div class="card-body">
                <?php if ($email_envoye): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?php echo $message; ?>
                    </div>
                    <a href="connexion.php" class="btn-back">Retour à la connexion</a>
                <?php else: ?>
                    <?php if ($erreur): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-circle"></i> <?php echo $erreur; ?>
                        </div>
                    <?php endif; ?>
                    
                    <p>Saisissez votre adresse email et nous vous enverrons un nouveau mot de passe.</p>
                    
                    <form method="POST" action="">
                        <div class="form-group">
                            <label>Adresse email</label>
                            <input type="email" name="email" class="form-control" placeholder="Entrez votre email" required autofocus>
                        </div>
                        <button type="submit" class="btn-submit">Envoyer un nouveau mot de passe</button>
                    </form>
                    <a href="connexion.php" class="btn-back">Retour à la connexion</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>