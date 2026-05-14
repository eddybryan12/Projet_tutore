<?php
/**
 * Rapport d'activité mensuel PDF
 */

// Forcer l'affichage des erreurs pour le debug
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../configuration/base_donnees.php';
require_once __DIR__ . '/../configuration/session.php';
require_once __DIR__ . '/../configuration/constantes.php';
require_once __DIR__ . '/../configuration/fonctions.php';
require_once __DIR__ . '/../inclusion/controle_acces.php';

// Définir les rôles requis
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];

// Vérifier que $pdo existe (maintenant il devrait être défini dans base_donnees.php)
global $pdo;

if (!isset($pdo)) {
    die("Erreur: \$pdo n'est pas défini. Vérifiez le fichier configuration/base_donnees.php");
}

$mois = isset($_GET['mois']) ? (int)$_GET['mois'] : date('m');
$annee = isset($_GET['annee']) ? (int)$_GET['annee'] : date('Y');

// Validation
if ($mois < 1 || $mois > 12) $mois = date('m');
if ($annee < 2000 || $annee > date('Y') + 1) $annee = date('Y');

$date_debut = "$annee-$mois-01";
$date_fin = date('Y-m-t', strtotime($date_debut));

try {
    // Vérifier la connexion
    $pdo->query("SELECT 1");
    
    // Requête unique pour tous les compteurs
    $sql = "
        SELECT 
            COUNT(DISTINCT m.id) as nb_missions,
            SUM(CASE WHEN m.statut = 'terminee' THEN 1 ELSE 0 END) as nb_missions_terminees,
            COALESCE(SUM(m.kilometrage_retour - m.kilometrage_depart), 0) as total_km,
            COALESCE((SELECT SUM(montant) FROM carburant_pleins WHERE date_plein BETWEEN '$date_debut' AND '$date_fin'), 0) as total_carburant,
            COALESCE((SELECT SUM(cout) FROM maintenances WHERE date_maintenance BETWEEN '$date_debut' AND '$date_fin'), 0) as total_maintenance,
            COALESCE((SELECT SUM(montant) FROM amendes WHERE date_amende BETWEEN '$date_debut' AND '$date_fin'), 0) as total_amendes
        FROM missions m
        WHERE DATE(m.date_heure_depart) BETWEEN '$date_debut' AND '$date_fin'
    ";
    
    $stmtStats = $pdo->query($sql);
    $stats = $stmtStats->fetch(PDO::FETCH_ASSOC);
    
    if (!$stats) {
        $stats = [
            'nb_missions' => 0,
            'nb_missions_terminees' => 0,
            'total_km' => 0,
            'total_carburant' => 0,
            'total_maintenance' => 0,
            'total_amendes' => 0
        ];
    }
    
    $stats['total_couts'] = $stats['total_carburant'] + $stats['total_maintenance'] + $stats['total_amendes'];
    
    // Top véhicules
    $sqlTop = "
        SELECT v.immatriculation, COUNT(m.id) as nb_missions, COALESCE(SUM(m.kilometrage_retour - m.kilometrage_depart), 0) as total_km
        FROM missions m
        JOIN vehicules v ON m.vehicule_id = v.id
        WHERE m.statut = 'terminee' 
        AND DATE(m.date_heure_retour_reelle) BETWEEN '$date_debut' AND '$date_fin'
        GROUP BY v.id
        ORDER BY nb_missions DESC
        LIMIT 5
    ";
    $top_vehicules = $pdo->query($sqlTop)->fetchAll(PDO::FETCH_ASSOC);
    
    // Top conducteurs
    $sqlCond = "
        SELECT c.nom, c.prenom, COUNT(m.id) as nb_missions, COALESCE(SUM(m.kilometrage_retour - m.kilometrage_depart), 0) as total_km
        FROM missions m
        JOIN conducteurs c ON m.conducteur_id = c.id
        WHERE m.statut = 'terminee'
        AND DATE(m.date_heure_retour_reelle) BETWEEN '$date_debut' AND '$date_fin'
        GROUP BY c.id
        ORDER BY nb_missions DESC
        LIMIT 5
    ";
    $top_conducteurs = $pdo->query($sqlCond)->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    die('Erreur SQL: ' . $e->getMessage());
}

// Génération du HTML pour le rapport
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Rapport d'activité - <?php echo date('F Y', strtotime($date_debut)); ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            font-size: 12px;
        }
        h1, h2, h3 {
            color: #2c3e50;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #2c3e50;
            padding-bottom: 10px;
        }
        .footer {
            text-align: center;
            margin-top: 30px;
            font-size: 10px;
            color: #666;
            border-top: 1px solid #ddd;
            padding-top: 10px;
        }
        .stat-card {
            display: inline-block;
            width: 200px;
            margin: 10px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 5px;
            text-align: center;
            border-left: 4px solid #3498db;
        }
        .stat-number {
            font-size: 24px;
            font-weight: bold;
            color: #3498db;
        }
        .btn-print {
            background: #3498db;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .btn-print:hover {
            background: #2980b9;
        }
        .filter-form {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .filter-form select, .filter-form button {
            padding: 8px 12px;
            margin: 0 5px;
            border-radius: 5px;
            border: 1px solid #ddd;
        }
        .filter-form button {
            background: #2c3e50;
            color: white;
            cursor: pointer;
        }
        @media print {
            .btn-print, .filter-form {
                display: none;
            }
            body {
                margin: 0;
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1><?php echo NOM_APPLICATION; ?></h1>
        <h2>Rapport d'activité</h2>
        <p>Période : <?php echo date('F Y', strtotime($date_debut)); ?></p>
        <p>Généré le <?php echo date('d/m/Y H:i:s'); ?></p>
    </div>
    
    <div style="text-align: center; margin-bottom: 20px;">
        <button class="btn-print" onclick="window.print()">🖨️ Imprimer / Enregistrer en PDF</button>
    </div>
    
    <div class="filter-form">
        <form method="GET" action="">
            <label>Sélectionner un mois :</label>
            <select name="mois">
                <option value="1" <?php echo $mois == 1 ? 'selected' : ''; ?>>Janvier</option>
                <option value="2" <?php echo $mois == 2 ? 'selected' : ''; ?>>Février</option>
                <option value="3" <?php echo $mois == 3 ? 'selected' : ''; ?>>Mars</option>
                <option value="4" <?php echo $mois == 4 ? 'selected' : ''; ?>>Avril</option>
                <option value="5" <?php echo $mois == 5 ? 'selected' : ''; ?>>Mai</option>
                <option value="6" <?php echo $mois == 6 ? 'selected' : ''; ?>>Juin</option>
                <option value="7" <?php echo $mois == 7 ? 'selected' : ''; ?>>Juillet</option>
                <option value="8" <?php echo $mois == 8 ? 'selected' : ''; ?>>Août</option>
                <option value="9" <?php echo $mois == 9 ? 'selected' : ''; ?>>Septembre</option>
                <option value="10" <?php echo $mois == 10 ? 'selected' : ''; ?>>Octobre</option>
                <option value="11" <?php echo $mois == 11 ? 'selected' : ''; ?>>Novembre</option>
                <option value="12" <?php echo $mois == 12 ? 'selected' : ''; ?>>Décembre</option>
            </select>
            <select name="annee">
                <option value="2023" <?php echo $annee == 2023 ? 'selected' : ''; ?>>2023</option>
                <option value="2024" <?php echo $annee == 2024 ? 'selected' : ''; ?>>2024</option>
                <option value="2025" <?php echo $annee == 2025 ? 'selected' : ''; ?>>2025</option>
            </select>
            <button type="submit">Afficher</button>
        </form>
    </div>
    
    <h3>📊 Résumé du mois</h3>
    <div style="text-align: center;">
        <div class="stat-card">
            <div class="stat-number"><?php echo $stats['nb_missions']; ?></div>
            <div>Total missions</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $stats['nb_missions_terminees']; ?></div>
            <div>Missions terminées</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo number_format($stats['total_km'], 0, ',', ' '); ?> km</div>
            <div>Kilomètres parcourus</div>
        </div>
    </div>
    
    <h3>💰 Dépenses du mois</h3>
    <div style="text-align: center;">
        <div class="stat-card">
            <div class="stat-number"><?php echo formaterCFA($stats['total_carburant']); ?></div>
            <div>Carburant</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo formaterCFA($stats['total_maintenance']); ?></div>
            <div>Maintenance</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo formaterCFA($stats['total_amendes']); ?></div>
            <div>Amendes</div>
        </div>
        <div class="stat-card" style="background: #2c3e50; border-left: 4px solid #e74c3c;">
            <div class="stat-number" style="color: white;"><?php echo formaterCFA($stats['total_couts']); ?></div>
            <div style="color: white;">TOTAL DÉPENSES</div>
        </div>
    </div>
    
    <h3>🚗 Véhicules les plus utilisés</h3>
    <?php if (empty($top_vehicules)): ?>
        <p>Aucune donnée disponible pour cette période.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Véhicule</th>
                    <th>Nombre de missions</th>
                    <th>Kilomètres parcourus</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($top_vehicules as $veh): ?>
                <tr>
                    <td><?php echo htmlspecialchars($veh['immatriculation']); ?></td>
                    <td><?php echo $veh['nb_missions']; ?></td>
                    <td><?php echo number_format($veh['total_km'], 0, ',', ' '); ?> km</td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    
    <h3>👨‍✈️ Conducteurs les plus actifs</h3>
    <?php if (empty($top_conducteurs)): ?>
        <p>Aucune donnée disponible pour cette période.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Conducteur</th>
                    <th>Nombre de missions</th>
                    <th>Kilomètres parcourus</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($top_conducteurs as $cond): ?>
                <tr>
                    <td><?php echo htmlspecialchars($cond['prenom'] . ' ' . $cond['nom']); ?></td>
                    <td><?php echo $cond['nb_missions']; ?></td>
                    <td><?php echo number_format($cond['total_km'], 0, ',', ' '); ?> km</td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    
    <div class="footer">
        <p>Document généré automatiquement par le système de gestion de parc automobile IUC Auto</p>
        <p><?php echo NOM_APPLICATION; ?> - Version <?php echo VERSION_APPLICATION; ?></p>
    </div>
</body>
</html>