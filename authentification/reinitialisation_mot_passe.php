<?php
/**
 * Réinitialisation du mot de passe
 */

require_once __DIR__ . '/../configuration/session.php';
require_once __DIR__ . '/../configuration/base_donnees.php';
require_once __DIR__ . '/../configuration/constantes.php';
require_once __DIR__ . '/../configuration/fonctions.php';

$token = $_GET['token'] ?? '';
$erreur = '';
$success = '';
$valide = false;
$utilisateur_id = null;

if (empty($token)) {
    $erreur = "Token de réinitialisation invalide.";
} else {
    try {
        // Vérifier le token
        $sql = "SELECT utilisateur_id, expiration, utilise 
                FROM reinitialisation_mots_passe 
                WHERE token = :token";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':token' => $token]);
        $reinit = $stmt->fetch();
        
        if (!$reinit) {
            $erreur = "Token de réinitialisation invalide.";
        } elseif ($reinit['utilise']) {
            $erreur = "Ce lien a déjà été utilisé.";
        } elseif (strtotime($reinit['expiration']) < time()) {
            $erreur = "Ce lien a expiré. Veuillez refaire une demande.";
        } else {
            $valide = true;
            $utilisateur_id = $reinit['utilisateur_id'];
        }
    } catch (PDOException $e) {
        $erreur = "Une erreur technique s'est produite.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $valide) {
    $nouveau_mot_de_passe = $_POST['mot_de_passe'] ?? '';
    $confirmation = $_POST['confirmation'] ?? '';
    
    if (empty($nouveau_mot_de_passe) || empty($confirmation)) {
        $erreur = "Veuillez remplir tous les champs.";
    } elseif (strlen($nouveau_mot_de_passe) < 8) {
        $erreur = "Le mot de passe doit contenir au moins 8 caractères.";
    } elseif ($nouveau_mot_de_passe !== $confirmation) {
        $erreur = "Les mots de passe ne correspondent pas.";
    } else {
        try {
            // Hasher le nouveau mot de passe
            $hash = password_hash($nouveau_mot_de_passe, PASSWORD_DEFAULT);
            
            // Mettre à jour le mot de passe
            $sqlUpdate = "UPDATE utilisateurs SET mot_de_passe = :password WHERE id = :id";
            $stmtUpdate = $pdo->prepare($sqlUpdate);
            $stmtUpdate->execute([
                ':password' => $hash,
                ':id' => $utilisateur_id
            ]);
            
            // Marquer le token comme utilisé
            $sqlToken = "UPDATE reinitialisation_mots_passe SET utilise = 1 WHERE token = :token";
            $stmtToken = $pdo->prepare($sqlToken);
            $stmtToken->execute([':token' => $token]);
            
            // Journaliser
            journaliserAction($utilisateur_id, 'Mot de passe réinitialisé', 'authentification', $utilisateur_id);
            
            $success = "Votre mot de passe a été réinitialisé avec succès.";
            
            // Rediriger après 3 secondes
            header("refresh:3;url=connexion.php");
            
        } catch (PDOException $e) {
            $erreur = "Une erreur technique s'est produite.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Réinitialisation du mot de passe - <?php echo NOM_APPLICATION; ?></title>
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
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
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
        .password-requirements {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-lock fa-2x mb-2"></i>
                <h2>Réinitialisation du mot de passe</h2>
            </div>
            <div class="card-body">
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                    </div>
                    <div class="text-center">Redirection vers la page de connexion...</div>
                <?php elseif ($erreur): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $erreur; ?>
                    </div>
                    <div class="text-center">
                        <a href="mot_passe_oublie.php" class="btn-back">Refaire une demande</a>
                    </div>
                <?php elseif ($valide): ?>
                    <form method="POST" action="">
                        <div class="form-group">
                            <label>Nouveau mot de passe</label>
                            <input type="password" name="mot_de_passe" class="form-control" required>
                            <div class="password-requirements">Minimum 8 caractères</div>
                        </div>
                        <div class="form-group">
                            <label>Confirmer le mot de passe</label>
                            <input type="password" name="confirmation" class="form-control" required>
                        </div>
                        <button type="submit" class="btn-submit">Réinitialiser</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>