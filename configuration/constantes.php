<?php
/**
 * Constantes globales de l'application
 */

// Rôles utilisateurs
define('ROLE_ADMINISTRATEUR', 'administrateur');
define('ROLE_GESTIONNAIRE', 'gestionnaire');
define('ROLE_CONDUCTEUR', 'conducteur');

// Statuts des véhicules
define('STATUT_VEHICULE_DISPONIBLE', 'disponible');
define('STATUT_VEHICULE_MAINTENANCE', 'en maintenance');
define('STATUT_VEHICULE_MISSION', 'en mission');
define('STATUT_VEHICULE_HORS_SERVICE', 'hors service');

// Statuts des missions
define('STATUT_MISSION_PLANIFIEE', 'planifiee');
define('STATUT_MISSION_EN_COURS', 'en cours');
define('STATUT_MISSION_TERMINEE', 'terminee');
define('STATUT_MISSION_ANNULEE', 'annulee');

// Types de carburant
define('CARBURANT_ESSENCE', 'Essence');
define('CARBURANT_DIESEL', 'Diesel');
define('CARBURANT_ELECTRIQUE', 'Electrique');
define('CARBURANT_HYBRIDE', 'Hybride');

// Types de maintenance
define('MAINTENANCE_PREVENTIVE', 'preventive');
define('MAINTENANCE_CURATIVE', 'curative');

// Statuts des amendes
define('AMENDE_PAYEE', 'payee');
define('AMENDE_IMPAYEE', 'impayee');

// Responsabilités amendes
define('RESPONSABILITE_CONDUCTEUR', 'conducteur');
define('RESPONSABILITE_INSTITUTION', 'institution');

// Seuils et alertes
define('ALERTE_CONSOMMATION_ANORMALE', 20); // Pourcentage
define('ALERTE_JOURS_AVANT_EXPIRATION', 30);
define('ALERTE_VIDANGE_KM', 5000);
define('DELAI_MISSION_MAX_HEURES', 72);

// Pages par défaut
define('PAGE_PAR_DEFAUT', 'index.php');
define('PAGE_LOGIN', 'authentification/connexion.php');

// Chemins d'accès - À adapter selon votre installation
define('CHEMIN_RACINE', dirname(__DIR__));
define('CHEMIN_UPLOADS', CHEMIN_RACINE . '/ressources/uploads/');
define('CHEMIN_PHOTOS_PROFIL', CHEMIN_RACINE . '/ressources/images/photos_profil/');
define('CHEMIN_PHOTOS_VEHICULES', CHEMIN_RACINE . '/ressources/images/photos_vehicules/');

// URL_BASE - À modifier selon votre configuration
// Pour XAMPP avec le dossier Parc_Automobile à la racine de htdocs:
define('URL_BASE', '/Parc_Automobile/');

// Pour une installation en local sans sous-dossier:
// define('URL_BASE', '/');

// Paramètres d'application
define('NOM_APPLICATION', 'Gestion de Parc Automobile - IUC Auto');
define('VERSION_APPLICATION', '1.0.0');
?>