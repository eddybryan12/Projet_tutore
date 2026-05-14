<?php
/**
 * Contrôle d'accès RBAC (Role-Based Access Control)
 */

// Ne pas inclure session.php ici car elle est déjà incluse dans en_tete.php
// require_once __DIR__ . '/../configuration/session.php';
require_once __DIR__ . '/../configuration/constantes.php';

/**
 * Vérifie si l'utilisateur a un rôle spécifique
 */
function verifierRole($rolesAutorises) {
    if (!estConnecte()) {
        redirigerVersLogin();
        return false;
    }
    
    if (!is_array($rolesAutorises)) {
        $rolesAutorises = [$rolesAutorises];
    }
    
    $roleUtilisateur = $_SESSION['utilisateur']['role'];
    
    if (!in_array($roleUtilisateur, $rolesAutorises)) {
        accesRefuse();
        return false;
    }
    
    return true;
}

/**
 * Vérifie si l'utilisateur a une permission spécifique
 */
function verifierPermission($permission) {
    if (!estConnecte()) {
        redirigerVersLogin();
        return false;
    }
    
    $permissions = getPermissionsUtilisateur($_SESSION['utilisateur']['role']);
    
    if (!in_array($permission, $permissions)) {
        accesRefuse();
        return false;
    }
    
    return true;
}

/**
 * Récupère les permissions selon le rôle
 */
function getPermissionsUtilisateur($role) {
    $permissions = [
        ROLE_ADMINISTRATEUR => [
            'acces_total',
            'gerer_utilisateurs',
            'gerer_vehicules',
            'gerer_conducteurs',
            'gerer_missions',
            'gerer_maintenances',
            'gerer_carburant',
            'gerer_assurances',
            'gerer_visites',
            'gerer_amendes',
            'voir_rapports',
            'voir_logs',
            'gerer_sauvegardes'
        ],
        ROLE_GESTIONNAIRE => [
            'gerer_vehicules',
            'gerer_conducteurs',
            'gerer_missions',
            'gerer_maintenances',
            'gerer_carburant',
            'gerer_assurances',
            'gerer_visites',
            'gerer_amendes',
            'voir_rapports'
        ],
        ROLE_CONDUCTEUR => [
            'voir_mes_missions',
            'demander_mission',
            'signaler_incident',
            'mettre_a_jour_vehicule'
        ]
    ];
    
    return $permissions[$role] ?? [];
}

/**
 * Redirige vers la page de login
 */
function redirigerVersLogin() {
    header('Location: ' . URL_BASE . 'authentification/connexion.php');
    exit();
}

/**
 * Affiche une page d'accès refusé
 */
function accesRefuse() {
    http_response_code(403);
    require_once __DIR__ . '/en_tete.php';
    ?>
    <div class="container mt-5">
        <div class="alert alert-danger text-center">
            <i class="fas fa-ban fa-3x mb-3"></i>
            <h2>Accès refusé</h2>
            <p>Vous n'avez pas les droits nécessaires pour accéder à cette page.</p>
            <a href="<?php echo URL_BASE; ?>index.php" class="btn btn-primary">Retour à l'accueil</a>
        </div>
    </div>
    <?php
    require_once __DIR__ . '/pied_page.php';
    exit();
}

/**
 * Vérifie si l'utilisateur actuel peut modifier une ressource
 */
function peutModifierRessource($idRessource, $typeRessource, $proprietaireId = null) {
    if (!estConnecte()) {
        return false;
    }
    
    $role = $_SESSION['utilisateur']['role'];
    
    // Admin peut tout modifier
    if ($role === ROLE_ADMINISTRATEUR) {
        return true;
    }
    
    // Gestionnaire peut modifier presque tout
    if ($role === ROLE_GESTIONNAIRE) {
        return true;
    }
    
    // Conducteur ne peut modifier que ses propres ressources
    if ($role === ROLE_CONDUCTEUR && $proprietaireId !== null) {
        return $_SESSION['utilisateur']['id'] == $proprietaireId;
    }
    
    return false;
}

/**
 * Journalise une tentative d'accès non autorisé
 */
function journaliserAccesNonAutorise($page, $ip) {
    $logFile = __DIR__ . '/../logs_systeme/acces_non_autorises.log';
    $message = date('Y-m-d H:i:s') . " - IP: {$ip} - Page: {$page} - Utilisateur: " . ($_SESSION['utilisateur']['id'] ?? 'non connecté') . PHP_EOL;
    file_put_contents($logFile, $message, FILE_APPEND);
}

// Vérifier l'accès à la page courante si la variable $roles_requis est définie
if (isset($roles_requis)) {
    if (!verifierRole($roles_requis)) {
        journaliserAccesNonAutorise($_SERVER['REQUEST_URI'], $_SERVER['REMOTE_ADDR']);
        exit();
    }
}

// Vérifier la permission si la variable $permission_requise est définie
if (isset($permission_requise)) {
    if (!verifierPermission($permission_requise)) {
        journaliserAccesNonAutorise($_SERVER['REQUEST_URI'], $_SERVER['REMOTE_ADDR']);
        exit();
    }
}
?>