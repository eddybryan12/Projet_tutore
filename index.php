<?php
/**
 * Point d'entrée principal de l'application
 * Redirige vers le dashboard approprié selon le rôle de l'utilisateur connecté
 */

require_once 'configuration/session.php';
require_once 'configuration/base_donnees.php';
require_once 'configuration/constantes.php';
require_once 'configuration/fonctions.php';

// Vérifier si l'utilisateur est connecté
if (!estConnecte()) {
    header('Location: authentification/connexion.php');
    exit();
}

// Rediriger vers le dashboard selon le rôle
$role = $_SESSION['utilisateur']['role'];

switch ($role) {
    case ROLE_ADMINISTRATEUR:
        header('Location: tableau_bord/admin_dashboard.php');
        break;
    case ROLE_GESTIONNAIRE:
        header('Location: tableau_bord/gestionnaire_dashboard.php');
        break;
    case ROLE_CONDUCTEUR:
        header('Location: conducteur_espace/mes_missions.php');
        break;
    default:
        header('Location: authentification/connexion.php');
        break;
}
exit();
?>