<?php
/**
 * En-tête du site avec navbar selon le rôle
 */

// Charger les fichiers nécessaires
require_once __DIR__ . '/../configuration/session.php';
require_once __DIR__ . '/../configuration/base_donnees.php';
require_once __DIR__ . '/../configuration/constantes.php';
require_once __DIR__ . '/../configuration/fonctions.php';

global $pdo;

// Si l'utilisateur n'est pas connecté, ne pas afficher la navbar
if (!estConnecte()) {
    return;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?><?php echo NOM_APPLICATION; ?></title>
    
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="<?php echo URL_BASE; ?>ressources/css/bootstrap.min.css">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Style personnalisé -->
    <link rel="stylesheet" href="<?php echo URL_BASE; ?>ressources/css/style_personnalise.css">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        /* Styles pour le menu utilisateur - INTÉGRÉS DIRECTEMENT */
        
        /* Conteneur principal du dropdown */
        .user-dropdown {
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
            position: relative;
            padding: 6px 15px;
            border-radius: 50px;
            background: #f0f2f5;
            transition: all 0.3s ease;
        }
        
        .user-dropdown:hover {
            background: #e0e5ec;
        }
        
        /* Wrapper de l'avatar */
        .user-avatar-wrapper {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: linear-gradient(135deg, #2c3e50, #3498db);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2px;
        }
        
        /* Photo de profil */
        .user-avatar {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid white;
        }
        
        /* Informations utilisateur */
        .user-info {
            display: flex;
            flex-direction: column;
            line-height: 1.3;
        }
        
        .user-name {
            font-size: 14px;
            font-weight: 600;
            color: #2c3e50;
        }
        
        .user-role {
            font-size: 10px;
            color: #7f8c8d;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        /* Flèche */
        .user-dropdown .fa-chevron-down {
            font-size: 12px;
            color: #95a5a6;
            transition: transform 0.3s ease;
        }
        
        .user-dropdown:hover .fa-chevron-down {
            transform: rotate(180deg);
        }
        
        /* Menu déroulant */
        .user-dropdown-menu {
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
            min-width: 250px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all 0.3s ease;
            z-index: 1000;
            margin-top: 10px;
            border: 1px solid #ecf0f1;
        }
        
        .user-dropdown:hover .user-dropdown-menu {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
        
        /* Flèche du menu */
        .user-dropdown-menu::before {
            content: '';
            position: absolute;
            top: -8px;
            right: 20px;
            width: 0;
            height: 0;
            border-left: 8px solid transparent;
            border-right: 8px solid transparent;
            border-bottom: 8px solid white;
        }
        
        /* Liens du menu */
        .user-dropdown-menu a {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 12px 18px;
            color: #2c3e50;
            text-decoration: none;
            font-size: 14px;
            transition: all 0.3s ease;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .user-dropdown-menu a:last-child {
            border-bottom: none;
        }
        
        .user-dropdown-menu a:hover {
            background: #f8f9fa;
            padding-left: 24px;
        }
        
        .user-dropdown-menu a i {
            width: 22px;
            font-size: 16px;
            color: #3498db;
        }
        
        .user-dropdown-menu a:hover i {
            color: #e74c3c;
        }
        
        /* Texte du menu */
        .menu-text {
            display: flex;
            flex-direction: column;
        }
        
        .menu-title {
            font-size: 14px;
            font-weight: 600;
            color: #2c3e50;
        }
        
        .menu-desc {
            font-size: 11px;
            color: #95a5a6;
        }
        
        .menu-divider-light {
            height: 1px;
            background: #ecf0f1;
            margin: 5px 0;
        }
        
        /* Responsive mobile */
        @media (max-width: 768px) {
            .user-info {
                display: none;
            }
            
            .user-dropdown {
                padding: 5px 10px;
            }
            
            .user-dropdown-menu {
                right: -10px;
                min-width: 220px;
            }
        }
        /* Styles pour le logo dans la sidebar */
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
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <!-- Logo IUC -->
        <div class="sidebar-logo">
            <img src="<?php echo URL_BASE; ?>ressources/images/iuc_logo.png" alt="Logo IUC AUTO">
        </div>
        <div class="sidebar-header">
            <h3>IUC AUTO</h3>
            <p>Gestion de parc automobile</p>
        </div>
        <ul class="sidebar-menu">
            <?php if (aRole(ROLE_ADMINISTRATEUR) || aRole(ROLE_GESTIONNAIRE)): ?>
            <li>
                <a href="<?php echo URL_BASE; ?>tableau_bord/admin_dashboard.php">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Tableau de bord</span>
                </a>
            </li>
            <?php endif; ?>
            
            <li>
                <a href="<?php echo URL_BASE; ?>vehicules/liste_vehicules.php">
                    <i class="fas fa-car"></i>
                    <span>Véhicules</span>
                </a>
            </li>
            
            <li>
                <a href="<?php echo URL_BASE; ?>conducteurs/liste_conducteurs.php">
                    <i class="fas fa-users"></i>
                    <span>Conducteurs</span>
                </a>
            </li>
            
            <li>
                <a href="<?php echo URL_BASE; ?>missions/liste_missions.php">
                    <i class="fas fa-tasks"></i>
                    <span>Missions</span>
                </a>
            </li>
            
            <li>
                <a href="<?php echo URL_BASE; ?>maintenances/liste_maintenances.php">
                    <i class="fas fa-wrench"></i>
                    <span>Maintenances</span>
                </a>
            </li>
            
            <li>
                <a href="<?php echo URL_BASE; ?>carburant/liste_pleins.php">
                    <i class="fas fa-gas-pump"></i>
                    <span>Carburant</span>
                </a>
            </li>
            
            <li>
                <a href="<?php echo URL_BASE; ?>assurances_documents/assurances/liste_assurances.php">
                    <i class="fas fa-file-contract"></i>
                    <span>Assurances</span>
                </a>
            </li>
            
            <li>
                <a href="<?php echo URL_BASE; ?>assurances_documents/visites_techniques/liste_visites.php">
                    <i class="fas fa-clipboard-list"></i>
                    <span>Visites techniques</span>
                </a>
            </li>
            
            <li>
                <a href="<?php echo URL_BASE; ?>amendes/liste_amendes.php">
                    <i class="fas fa-gavel"></i>
                    <span>Amendes</span>
                </a>
            </li>
            
            <?php if (aRole(ROLE_ADMINISTRATEUR)): ?>
            <li class="menu-divider"></li>
            <li>
                <a href="<?php echo URL_BASE; ?>administration/utilisateurs/liste_utilisateurs.php">
                    <i class="fas fa-user-shield"></i>
                    <span>Utilisateurs</span>
                </a>
            </li>
            <li>
                <a href="<?php echo URL_BASE; ?>administration/journaux/consulter_journaux.php">
                    <i class="fas fa-history"></i>
                    <span>Journaux système</span>
                </a>
            </li>
            <li>
                <a href="<?php echo URL_BASE; ?>rapports/rapport_activite_mensuel.php">
                    <i class="fas fa-chart-line"></i>
                    <span>Rapports</span>
                </a>
            </li>
            <?php endif; ?>
            
            <?php if (aRole(ROLE_CONDUCTEUR)): ?>
            <li class="menu-divider"></li>
            <li>
                <a href="<?php echo URL_BASE; ?>conducteur_espace/mes_missions.php">
                    <i class="fas fa-tasks"></i>
                    <span>Mes missions</span>
                </a>
            </li>
            <li>
                <a href="<?php echo URL_BASE; ?>conducteur_espace/demander_autorisation_sortie.php">
                    <i class="fas fa-paper-plane"></i>
                    <span>Demander sortie</span>
                </a>
            </li>
            <li>
                <a href="<?php echo URL_BASE; ?>conducteur_espace/signaler_incident.php">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span>Signaler incident</span>
                </a>
            </li>
            <?php endif; ?>
        </ul>
    </div>
    
    <!-- Main content -->
    <div class="main-content">
        <!-- Top navbar -->
        <div class="navbar-top">
            <button class="btn-menu-toggle" id="menuToggle">
                <!-- <i class="fas fa-bars"></i> -->
            </button>
            
            <div class="navbar-right">
                <div class="notifications-dropdown">
                    <i class="fas fa-bell"></i>
                    <span class="badge-notif" id="notifications-badge">0</span>
                </div>
                
                <!-- Menu utilisateur -->
                <div class="user-dropdown">
                    <div class="user-avatar-wrapper">
                        <img src="<?php echo URL_BASE; ?>ressources/images/photos_profil/<?php echo $_SESSION['utilisateur']['photo_profil'] ?? 'default.png'; ?>" alt="Photo profil" class="user-avatar">
                    </div>
                    <div class="user-info">
                        <span class="user-name"><?php echo htmlspecialchars($_SESSION['utilisateur']['prenom'] . ' ' . $_SESSION['utilisateur']['nom']); ?></span>
                        <span class="user-role"><?php echo ucfirst($_SESSION['utilisateur']['role']); ?></span>
                    </div>
                    <i class="fas fa-chevron-down"></i>
                    
                    <div class="user-dropdown-menu">
                        <a href="<?php echo URL_BASE; ?>administration/utilisateurs/profil_utilisateur.php">
                            <i class="fas fa-user-circle"></i>
                            <div class="menu-text">
                                <span class="menu-title">Mon profil</span>
                                <span class="menu-desc">Voir et modifier vos informations</span>
                            </div>
                        </a>
                        <div class="menu-divider-light"></div>
                        <a href="<?php echo URL_BASE; ?>authentification/deconnexion.php">
                            <i class="fas fa-sign-out-alt"></i>
                            <div class="menu-text">
                                <span class="menu-title">Déconnexion</span>
                                <span class="menu-desc">Quitter l'application</span>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Contenu de la page -->
        <div class="page-content">
<?php
// Pas de balise de fermeture PHP pour éviter les espaces