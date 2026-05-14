<?php
/**
 * Gestion des sessions PHP
 */

// Démarrer la session si elle n'est pas déjà active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Vérifie si l'utilisateur est connecté
 */
function estConnecte() {
    return isset($_SESSION['utilisateur']) && isset($_SESSION['utilisateur']['id']);
}

/**
 * Vérifie si l'utilisateur a un rôle spécifique
 */
function aRole($role) {
    return estConnecte() && $_SESSION['utilisateur']['role'] === $role;
}

/**
 * Déconnecte l'utilisateur
 */
function deconnecterUtilisateur() {
    $_SESSION = array();
    
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    session_destroy();
}
?>