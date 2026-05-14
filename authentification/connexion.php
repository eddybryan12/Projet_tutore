<?php
/**
 * Page de connexion des utilisateurs
 */

require_once __DIR__ . '/../configuration/session.php';
require_once __DIR__ . '/../configuration/base_donnees.php';
require_once __DIR__ . '/../configuration/constantes.php';
require_once __DIR__ . '/../configuration/fonctions.php';

// Si déjà connecté, rediriger
if (estConnecte()) {
    header('Location: ' . URL_BASE . 'index.php');
    exit();
}

$erreur = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = nettoyerString($_POST['email'] ?? '');
    $mot_de_passe = $_POST['mot_de_passe'] ?? '';
    
    if (empty($email) || empty($mot_de_passe)) {
        $erreur = 'Veuillez remplir tous les champs.';
    } else {
        try {
            $sql = "SELECT id, nom, prenom, email, mot_de_passe, role, photo_profil, actif 
                    FROM utilisateurs 
                    WHERE email = :email";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':email' => $email]);
            $utilisateur = $stmt->fetch();
            
            if ($utilisateur && password_verify($mot_de_passe, $utilisateur['mot_de_passe'])) {
                if (!$utilisateur['actif']) {
                    $erreur = 'Votre compte est désactivé. Veuillez contacter l\'administrateur.';
                } else {
                    // Mettre à jour la date du dernier accès
                    $sqlUpdate = "UPDATE utilisateurs SET dernier_acces = NOW() WHERE id = :id";
                    $stmtUpdate = $pdo->prepare($sqlUpdate);
                    $stmtUpdate->execute([':id' => $utilisateur['id']]);
                    
                    // Créer la session
                    $_SESSION['utilisateur'] = [
                        'id' => $utilisateur['id'],
                        'nom' => $utilisateur['nom'],
                        'prenom' => $utilisateur['prenom'],
                        'email' => $utilisateur['email'],
                        'role' => $utilisateur['role'],
                        'photo_profil' => $utilisateur['photo_profil']
                    ];
                    
                    // Journaliser la connexion
                    journaliserAction($utilisateur['id'], 'Connexion réussie', 'authentification', $utilisateur['id']);
                    
                    // Redirection selon le rôle
                    header('Location: ' . URL_BASE . 'index.php');
                    exit();
                }
            } else {
                $erreur = 'Email ou mot de passe incorrect.';
                journaliserAction(null, 'Tentative de connexion échouée', 'authentification', null, null, ['email' => $email]);
            }
        } catch (PDOException $e) {
            $erreur = 'Erreur technique. Veuillez réessayer plus tard.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - <?php echo NOM_APPLICATION; ?></title>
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
        .login-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            overflow: hidden;
            max-width: 400px;
            width: 100%;
            margin: 20px;
        }
        .login-header {
            background: #2c3e50;
            color: white;
            padding: 30px;
            text-align: center;
        }
        .login-header h1 {
            font-size: 24px;
            margin: 0;
        }
        .login-header p {
            margin: 10px 0 0;
            opacity: 0.8;
        }
        .login-body {
            padding: 30px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #333;
        }
        .form-control {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        .form-control:focus {
            outline: none;
            border-color: #2c3e50;
            box-shadow: 0 0 0 3px rgba(44,62,80,0.1);
        }
        .btn-login {
            width: 100%;
            padding: 12px;
            background: #2c3e50;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
        }
        .btn-login:hover {
            background: #1a252f;
        }
        .alert {
            padding: 12px 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .login-footer {
            text-align: center;
            padding: 20px;
            border-top: 1px solid #eee;
            font-size: 14px;
        }
        .login-footer a {
            color: #2c3e50;
            text-decoration: none;
        }
        .login-footer a:hover {
            text-decoration: underline;
        }
        .input-icon {
            position: relative;
        }
        .input-icon i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #999;
        }
        .input-icon .form-control {
            padding-left: 35px;
        }
        .sidebar-logo {
    text-align: center;
    padding: 20px 0 10px 0;
    border-bottom: 1px solid rgba(255,255,255,0.1);
}

.sidebar-logo img {
    width: 70px;
    height: 70px;
    object-fit: contain;
    border-radius: 50%;
    background: white;
    padding: 8px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.2);
    transition: transform 0.3s ease;
}

.sidebar-logo img:hover {
    transform: scale(1.05);
}

/* Ajustement du header sidebar */
.sidebar-header {
    text-align: center;
    padding: 15px 20px;
    border-bottom: 1px solid rgba(255,255,255,0.1);
}

.sidebar-header h3 {
    font-size: 1.2rem;
    margin: 0;
    color: white;
}

.sidebar-header p {
    font-size: 0.7rem;
    margin: 5px 0 0 0;
    color: #3498db;
}
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <div class="sidebar-logo">
            <img src="<?php echo URL_BASE; ?>ressources/images/iuc_logo.png" alt="Logo IUC AUTO">
        </div>
            <h1><?php echo NOM_APPLICATION; ?></h1>
            <p>Système de gestion de parc automobile</p>
        </div>
        
        <div class="login-body">
            <?php if ($erreur): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $erreur; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label>Email</label>
                    <div class="input-icon">
                        
                        <input type="email" name="email" class="form-control" placeholder="Entrez votre email" required autofocus>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Mot de passe</label>
                    <div class="input-icon">
                        
                        <input type="password" name="mot_de_passe" class="form-control" placeholder="Entrez votre mot de passe" required>
                    </div>
                </div>
                
                <button type="submit" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i> Se connecter
                </button>
            </form>
        </div>
        
        <div class="login-footer">
            <a href="mot_passe_oublie.php">Mot de passe oublié ?</a>
        </div>
    </div>
</body>
</html>