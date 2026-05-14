<?php
/**
 * API AJAX - Récupération des données pour les graphiques
 */

require_once __DIR__ . '/../configuration/base_donnees.php';
require_once __DIR__ . '/../configuration/session.php';
require_once __DIR__ . '/../configuration/fonctions.php';
require_once __DIR__ . '/../librairies/graphiques_helper.php';

header('Content-Type: application/json');

if (!estConnecte()) {
    echo json_encode(['error' => 'Non authentifié']);
    exit();
}

$type = isset($_GET['type']) ? $_GET['type'] : '';

$graphiques = new GraphiquesHelper();

switch ($type) {
    case 'statut_vehicules':
        echo json_encode($graphiques->getStatutVehicules());
        break;
    case 'consommation':
        echo json_encode($graphiques->getConsommationMensuelle());
        break;
    case 'couts_mensuels':
        echo json_encode($graphiques->getCoutsMensuels());
        break;
    case 'missions_mensuelles':
        echo json_encode($graphiques->getMissionsMensuelles());
        break;
    default:
        echo json_encode(['error' => 'Type non reconnu']);
        break;
}
?>