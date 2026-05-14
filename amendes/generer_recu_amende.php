<?php
/**
 * Génération d'un reçu d'amende en PDF (version HTML/impression)
 */

require_once __DIR__ . '/../configuration/base_donnees.php';
require_once __DIR__ . '/../configuration/session.php';
require_once __DIR__ . '/../configuration/constantes.php';
require_once __DIR__ . '/../configuration/fonctions.php';

// Vérifier l'accès
if (!function_exists('estConnecte')) {
    function estConnecte() {
        return isset($_SESSION['utilisateur']) && isset($_SESSION['utilisateur']['id']);
    }
}

if (!estConnecte()) {
    header('Location: ' . URL_BASE . 'authentification/connexion.php');
    exit();
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    die('Amende non spécifiée.');
}

try {
    // Récupérer l'amende
    $sql = "SELECT a.*, v.immatriculation, v.marque, v.modele, c.nom, c.prenom, c.numero_permis
            FROM amendes a
            LEFT JOIN vehicules v ON a.vehicule_id = v.id
            LEFT JOIN conducteurs c ON a.conducteur_id = c.id
            WHERE a.id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
    $amende = $stmt->fetch();
    
    if (!$amende) {
        die('Amende introuvable.');
    }
    
} catch (PDOException $e) {
    die('Erreur: ' . $e->getMessage());
}

// Version HTML du reçu (imprimable)
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Reçu d'amende N° <?php echo str_pad($id, 6, '0', STR_PAD_LEFT); ?></title>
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
            max-width: 800px;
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
            display: inline-block;
            text-decoration: none;
        }
        .btn-primary { background: #3498db; color: white; }
        .btn-primary:hover { background: #2980b9; }
        .btn-secondary { background: #95a5a6; color: white; }
        .btn-secondary:hover { background: #7f8c8d; }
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
            border-radius: 4px;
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
            width: 160px;
            font-weight: bold;
            background: #f8f9fa;
        }
        .montant {
            font-size: 20px;
            font-weight: bold;
            color: #e74c3c;
            text-align: center;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 5px;
            margin: 20px 0;
        }
        .statut-payee {
            background: #d4edda;
            color: #155724;
            padding: 10px;
            text-align: center;
            border-radius: 5px;
            font-weight: bold;
        }
        .statut-impayee {
            background: #f8d7da;
            color: #721c24;
            padding: 10px;
            text-align: center;
            border-radius: 5px;
            font-weight: bold;
        }
        .footer {
            background: #f8f9fa;
            padding: 15px;
            text-align: center;
            font-size: 11px;
            color: #666;
            border-top: 1px solid #ddd;
        }
        .signatures {
            margin-top: 40px;
            display: flex;
            justify-content: space-between;
        }
        .signature-box {
            width: 200px;
            text-align: center;
        }
        .signature-line {
            margin-top: 50px;
            border-top: 1px solid #000;
            padding-top: 5px;
        }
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
            }
            .header {
                background: #2c3e50;
                color: white;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .section-title {
                background: #34495e;
                color: white;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1><?php echo NOM_APPLICATION; ?></h1>
        <p>Reçu d'amende N° <?php echo str_pad($id, 6, '0', STR_PAD_LEFT); ?></p>
        <p>Émis le <?php echo date('d/m/Y H:i:s'); ?></p>
    </div>
    
    <div class="toolbar">
        <button class="btn btn-primary" onclick="window.print()">🖨️ Imprimer / Sauvegarder en PDF</button>
        <button class="btn btn-secondary" onclick="window.history.back()">⬅️ Retour</button>
    </div>
    
    <div class="content">
        <!-- Détails de l'amende -->
        <div class="section">
            <div class="section-title">DÉTAILS DE L'AMENDE</div>
            <table>
                <tr><td>Numéro d'amende</td><td><strong><?php echo str_pad($id, 6, '0', STR_PAD_LEFT); ?></strong></td></tr>
                <tr><td>Date de l'infraction</td><td><?php echo date('d/m/Y', strtotime($amende['date_amende'])); ?></td></tr>
                <tr><td>Autorité émettrice</td><td><?php echo htmlspecialchars($amende['autorite_emettrice'] ?? 'Non spécifiée'); ?></td></tr>
            </table>
        </div>
        
        <!-- Informations véhicule -->
        <div class="section">
            <div class="section-title">VÉHICULE CONCERNÉ</div>
            <table>
                <tr><td>Immatriculation</td><td><strong><?php echo htmlspecialchars($amende['immatriculation']); ?></strong></td></tr>
                <tr><td>Marque/Modèle</td><td><?php echo htmlspecialchars($amende['marque'] . ' ' . $amende['modele']); ?></td></tr>
            </table>
        </div>
        
        <!-- Informations conducteur -->
        <div class="section">
            <div class="section-title">CONDUCTEUR</div>
            <table>
                <tr><td>Nom complet</td><td><?php echo htmlspecialchars($amende['prenom'] . ' ' . $amende['nom']); ?></td></tr>
                <tr><td>Numéro de permis</td><td><?php echo htmlspecialchars($amende['numero_permis']); ?></td></tr>
            </table>
        </div>
        
        <!-- Infraction -->
        <div class="section">
            <div class="section-title">INFRACTION</div>
            <table>
                <tr><td>Motif</td><td><?php echo nl2br(htmlspecialchars($amende['motif'])); ?></td></tr>
            </table>
        </div>
        
        <!-- Montant -->
        <div class="montant">
            Montant : <?php echo formaterCFA($amende['montant']); ?>
        </div>
        
        <!-- Statut -->
        <div class="<?php echo $amende['statut'] == 'payee' ? 'statut-payee' : 'statut-impayee'; ?>">
            STATUT : <?php echo strtoupper($amende['statut']); ?>
        </div>
        
        <!-- Responsabilité -->
        <p style="text-align: center; margin-top: 15px; font-style: italic;">
            Cette amende est à la charge du <strong><?php echo $amende['responsabilite'] == 'conducteur' ? 'conducteur' : 'de l\'institution'; ?></strong>.
        </p>
        
        <!-- Signatures -->
        <div class="signatures">
            <div class="signature-box">
                <div class="signature-line"></div>
                <p>Signature du responsable</p>
            </div>
            <div class="signature-box">
                <div class="signature-line"></div>
                <p>Cachet de l'institution</p>
            </div>
        </div>
    </div>
    
    <div class="footer">
        <p><?php echo NOM_APPLICATION; ?> - Version <?php echo VERSION_APPLICATION; ?></p>
        <p>Document généré automatiquement le <?php echo date('d/m/Y à H:i:s'); ?></p>
    </div>
</div>

<script>
    // Raccourci Ctrl+P pour imprimer
    document.addEventListener('keydown', function(e) {
        if ((e.ctrlKey || e.metaKey) && e.key === 'p') {
            e.preventDefault();
            window.print();
        }
    });
</script>
</body>
</html>