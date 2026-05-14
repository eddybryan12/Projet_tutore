<?php
/**
 * Impression du bon de mission en PDF
 */

// Inclure les fichiers nécessaires
require_once __DIR__ . '/../configuration/base_donnees.php';
require_once __DIR__ . '/../configuration/session.php';
require_once __DIR__ . '/../configuration/constantes.php';
require_once __DIR__ . '/../configuration/fonctions.php';

// Vérifier l'accès
if (!estConnecte()) {
    header('Location: ' . URL_BASE . 'authentification/connexion.php');
    exit();
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    die('Mission non spécifiée.');
}

try {
    // Récupérer la mission
    $sql = "SELECT m.*, v.immatriculation, v.marque, v.modele, v.type_carburant,
            c.nom, c.prenom, c.numero_permis, c.categorie_permis, c.telephone
            FROM missions m
            LEFT JOIN vehicules v ON m.vehicule_id = v.id
            LEFT JOIN conducteurs c ON m.conducteur_id = c.id
            WHERE m.id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
    $mission = $stmt->fetch();
    
    if (!$mission) {
        die('Mission introuvable.');
    }
    
    // Afficher la version HTML du bon de mission (compatible impression)
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
        <meta charset="UTF-8">
        <title>Bon de mission N° <?php echo str_pad($id, 6, '0', STR_PAD_LEFT); ?></title>
        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }
            body {
                font-family: Arial, sans-serif;
                background: #f5f5f5;
                padding: 20px;
            }
            .container {
                max-width: 900px;
                margin: 0 auto;
                background: white;
                border-radius: 8px;
                box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                overflow: hidden;
            }
            .header {
                background: #2c3e50;
                color: white;
                padding: 20px;
                text-align: center;
            }
            .header h1 {
                font-size: 24px;
                margin-bottom: 5px;
            }
            .header p {
                font-size: 12px;
                opacity: 0.8;
            }
            .content {
                padding: 30px;
            }
            .section {
                margin-bottom: 25px;
            }
            .section-title {
                background: #34495e;
                color: white;
                padding: 8px 12px;
                margin-bottom: 15px;
                font-size: 16px;
                font-weight: bold;
            }
            table {
                width: 100%;
                border-collapse: collapse;
            }
            table td {
                padding: 8px;
                border-bottom: 1px solid #ddd;
            }
            table td:first-child {
                width: 180px;
                font-weight: bold;
                background: #f8f9fa;
            }
            .signatures {
                margin-top: 40px;
                display: flex;
                justify-content: space-between;
            }
            .signature-box {
                width: 250px;
                text-align: center;
            }
            .signature-line {
                margin-top: 50px;
                border-top: 1px solid #000;
                padding-top: 5px;
            }
            .footer {
                background: #f8f9fa;
                padding: 15px;
                text-align: center;
                font-size: 11px;
                color: #666;
                border-top: 1px solid #ddd;
            }
            .toolbar {
                background: #f8f9fa;
                padding: 15px 20px;
                border-bottom: 1px solid #ddd;
                text-align: center;
            }
            .btn {
                padding: 8px 16px;
                border: none;
                border-radius: 4px;
                cursor: pointer;
                font-size: 14px;
                margin: 0 5px;
                text-decoration: none;
                display: inline-block;
            }
            .btn-primary { background: #3498db; color: white; }
            .btn-primary:hover { background: #2980b9; }
            .btn-secondary { background: #95a5a6; color: white; }
            .btn-secondary:hover { background: #7f8c8d; }
            
            @media print {
                body {
                    background: white;
                    padding: 0;
                    margin: 0;
                }
                .toolbar, .btn {
                    display: none !important;
                }
                .container {
                    box-shadow: none;
                    border-radius: 0;
                }
                .section-title {
                    background: #34495e;
                    color: white;
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                }
                .header {
                    background: #2c3e50;
                    color: white;
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                }
                @page {
                    size: portrait;
                    margin: 1cm;
                }
            }
        </style>
    </head>
    <body>
    <div class="container">
        <div class="header">
            <h1><?php echo NOM_APPLICATION; ?></h1>
            <p>Bon de mission N° <?php echo str_pad($id, 6, '0', STR_PAD_LEFT); ?></p>
            <p>Émis le <?php echo date('d/m/Y H:i'); ?></p>
        </div>
        
        <div class="toolbar">
            <button class="btn btn-primary" onclick="window.print()">🖨️ Imprimer</button>
            <button class="btn btn-secondary" onclick="window.history.back()">⬅️ Retour</button>
        </div>
        
        <div class="content">
            <!-- Informations véhicule -->
            <div class="section">
                <div class="section-title">INFORMATIONS VÉHICULE</div>
                <table>
                    <tr><td>Immatriculation</td><td><strong><?php echo htmlspecialchars($mission['immatriculation']); ?></strong></td></tr>
                    <tr><td>Marque / Modèle</td><td><?php echo htmlspecialchars($mission['marque'] . ' ' . $mission['modele']); ?></td></tr>
                    <tr><td>Type carburant</td><td><?php echo $mission['type_carburant']; ?></td></tr>
                    <tr><td>Kilométrage départ</td><td><?php echo number_format($mission['kilometrage_depart'], 0, ',', ' '); ?> km</td></tr>
                </table>
            </div>
            
            <!-- Informations conducteur -->
            <div class="section">
                <div class="section-title">INFORMATIONS CONDUCTEUR</div>
                <table>
                    <tr><td>Nom complet</td><td><strong><?php echo htmlspecialchars($mission['prenom'] . ' ' . $mission['nom']); ?></strong></td></tr>
                    <tr><td>Numéro de permis</td><td><?php echo htmlspecialchars($mission['numero_permis']); ?></td></tr>
                    <tr><td>Catégorie</td><td><?php echo htmlspecialchars($mission['categorie_permis']); ?></td></tr>
                    <tr><td>Téléphone</td><td><?php echo htmlspecialchars($mission['telephone']); ?></td></tr>
                </table>
            </div>
            
            <!-- Détails de la mission -->
            <div class="section">
                <div class="section-title">DÉTAILS DE LA MISSION</div>
                <table>
                    <tr><td>Destination</td><td><strong><?php echo htmlspecialchars($mission['destination']); ?></strong></td></tr>
                    <tr><td>Date de départ</td><td><?php echo date('d/m/Y H:i', strtotime($mission['date_heure_depart'])); ?></td></tr>
                    <tr><td>Retour prévu le</td><td><?php echo date('d/m/Y H:i', strtotime($mission['date_heure_retour_prevue'])); ?></td></tr>
                    <tr><td>Motif</td><td><?php echo nl2br(htmlspecialchars($mission['motif'])); ?></td></tr>
                </table>
            </div>
            
            <!-- Signatures -->
            <div class="signatures">
                <div class="signature-box">
                    <div class="signature-line"></div>
                    <p>Signature du conducteur</p>
                </div>
                <div class="signature-box">
                    <div class="signature-line"></div>
                    <p>Signature du responsable</p>
                </div>
                <div class="signature-box">
                    <div class="signature-line"></div>
                    <p>Cachet de l'entreprise</p>
                </div>
            </div>
        </div>
        
        <div class="footer">
            <p><?php echo NOM_APPLICATION; ?> - Version <?php echo VERSION_APPLICATION; ?></p>
            <p>Document généré automatiquement - Faire précéder d'un visa pour validation</p>
        </div>
    </div>
    </body>
    </html>
    <?php
    
} catch (Exception $e) {
    die('Erreur lors de la génération du bon de mission: ' . $e->getMessage());
}
?>