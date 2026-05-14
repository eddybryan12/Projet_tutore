<?php
/**
 * Demande d'autorisation de sortie par le conducteur (alias demande mission)
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = ROLE_CONDUCTEUR;
require_once __DIR__ . '/../missions/demande_mission.php';
exit();
?>