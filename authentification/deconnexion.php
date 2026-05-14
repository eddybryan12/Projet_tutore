<?php
/**
 * Déconnexion de l'utilisateur
 */

require_once __DIR__ . '/../configuration/session.php';
require_once __DIR__ . '/../configuration/base_donnees.php';
require_once __DIR__ . '/../configuration/fonctions.php';

// Journaliser la déconnexion
if (estConnecte()) {
    journaliserAction($_SESSION['utilisateur']['id'], 'Déconnexion', 'authentification', $_SESSION['utilisateur']['id']);
}

// Détruire la session
deconnecterUtilisateur();

// Rediriger vers la page de connexion
header('Location: connexion.php?message=deconnecte');
exit();
?>