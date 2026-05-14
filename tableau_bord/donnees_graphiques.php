<?php
/**
 * API JSON pour les graphiques Chart.js
 */

require_once __DIR__ . '/../configuration/base_donnees.php';
require_once __DIR__ . '/../configuration/session.php';
require_once __DIR__ . '/../configuration/fonctions.php';

// Vérifier si l'utilisateur est connecté
if (!estConnecte()) {
    http_response_code(401);
    echo json_encode(['error' => 'Non authentifié']);
    exit();
}

$type = isset($_GET['type']) ? $_GET['type'] : '';

header('Content-Type: application/json');

try {
    switch ($type) {
        case 'statut_vehicules':
            $sql = "SELECT statut, COUNT(*) as nombre FROM vehicules GROUP BY statut";
            $stmt = $pdo->query($sql);
            $resultats = $stmt->fetchAll();
            
            $labels = [];
            $values = [];
            foreach ($resultats as $row) {
                $labels[] = ucfirst($row['statut']);
                $values[] = (int)$row['nombre'];
            }
            echo json_encode(['labels' => $labels, 'values' => $values]);
            break;
            
        case 'consommation':
            $sql = "SELECT 
                        DATE_FORMAT(date_plein, '%Y-%m') as mois,
                        AVG(consommation_calculee) as moyenne_conso
                    FROM carburant_pleins 
                    WHERE consommation_calculee IS NOT NULL
                    GROUP BY DATE_FORMAT(date_plein, '%Y-%m')
                    ORDER BY mois DESC
                    LIMIT 12";
            $stmt = $pdo->query($sql);
            $resultats = $stmt->fetchAll();
            
            $labels = [];
            $values = [];
            foreach (array_reverse($resultats) as $row) {
                $labels[] = date('M Y', strtotime($row['mois'] . '-01'));
                $values[] = round($row['moyenne_conso'], 2);
            }
            echo json_encode(['labels' => $labels, 'values' => $values]);
            break;
            
        case 'couts_mensuels':
            $annee = date('Y');
            
            $sqlCarburant = "SELECT MONTH(date_plein) as mois, SUM(montant) as total FROM carburant_pleins WHERE YEAR(date_plein) = :annee GROUP BY MONTH(date_plein)";
            $stmt = $pdo->prepare($sqlCarburant);
            $stmt->execute([':annee' => $annee]);
            $carburant = $stmt->fetchAll();
            
            $sqlMaintenance = "SELECT MONTH(date_maintenance) as mois, SUM(cout) as total FROM maintenances WHERE YEAR(date_maintenance) = :annee GROUP BY MONTH(date_maintenance)";
            $stmt = $pdo->prepare($sqlMaintenance);
            $stmt->execute([':annee' => $annee]);
            $maintenance = $stmt->fetchAll();
            
            $labels = ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Juin', 'Juil', 'Aoû', 'Sep', 'Oct', 'Nov', 'Déc'];
            $dataCarburant = array_fill(0, 12, 0);
            $dataMaintenance = array_fill(0, 12, 0);
            
            foreach ($carburant as $row) {
                $dataCarburant[$row['mois'] - 1] = (float)$row['total'];
            }
            foreach ($maintenance as $row) {
                $dataMaintenance[$row['mois'] - 1] = (float)$row['total'];
            }
            
            echo json_encode([
                'labels' => $labels,
                'carburant' => $dataCarburant,
                'maintenance' => $dataMaintenance,
                'assurances' => array_fill(0, 12, 0)
            ]);
            break;
            
        case 'missions_mensuelles':
            $sql = "SELECT 
                        MONTH(date_heure_depart) as mois,
                        COUNT(*) as total
                    FROM missions 
                    WHERE YEAR(date_heure_depart) = YEAR(CURDATE())
                    GROUP BY MONTH(date_heure_depart)
                    ORDER BY mois";
            $stmt = $pdo->query($sql);
            $resultats = $stmt->fetchAll();
            
            $labels = ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Juin', 'Juil', 'Aoû', 'Sep', 'Oct', 'Nov', 'Déc'];
            $values = array_fill(0, 12, 0);
            foreach ($resultats as $row) {
                $values[$row['mois'] - 1] = (int)$row['total'];
            }
            echo json_encode(['labels' => $labels, 'values' => $values]);
            break;
            
        default:
            echo json_encode(['error' => 'Type non reconnu']);
            break;
    }
} catch (PDOException $e) {
    echo json_encode(['error' => 'Erreur base de données']);
}
?>