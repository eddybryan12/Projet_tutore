#!/usr/bin/env php
<?php
/**
 * Script CRON - Envoi d'alertes quotidiennes par email
 * À exécuter quotidiennement
 */

require_once __DIR__ . '/../configuration/base_donnees.php';
require_once __DIR__ . '/../configuration/constantes.php';
require_once __DIR__ . '/../configuration/fonctions.php';
require_once __DIR__ . '/../librairies/envoi_email.php';

set_time_limit(0);

echo date('[Y-m-d H:i:s]') . " - Début de l'envoi des alertes quotidiennes\n";

try {
    // Récupérer les notifications non lues des dernières 24h
    $sql = "SELECT * FROM notifications 
            WHERE lue = 0 
            AND date_creation >= DATE_SUB(NOW(), INTERVAL 1 DAY)
            ORDER BY date_creation DESC";
    $stmt = $pdo->query($sql);
    $notifications = $stmt->fetchAll();
    
    if (empty($notifications)) {
        echo "Aucune notification à envoyer.\n";
        exit(0);
    }
    
    // Récupérer les emails des administrateurs et gestionnaires
    $sqlUsers = "SELECT email, nom, prenom FROM utilisateurs WHERE role IN ('administrateur', 'gestionnaire') AND actif = 1";
    $stmtUsers = $pdo->query($sqlUsers);
    $destinataires = $stmtUsers->fetchAll();
    
    if (empty($destinataires)) {
        echo "Aucun destinataire trouvé.\n";
        exit(0);
    }
    
    // Construire le corps de l'email
    $html = "<!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <style>
            body { font-family: Arial, sans-serif; }
            .alert { padding: 10px; margin: 5px 0; border-radius: 5px; }
            .alert-danger { background: #f8d7da; color: #721c24; border-left: 4px solid #e74c3c; }
            .alert-warning { background: #fff3cd; color: #856404; border-left: 4px solid #f39c12; }
            .alert-info { background: #d1ecf1; color: #0c5460; border-left: 4px solid #3498db; }
            hr { margin: 20px 0; }
        </style>
    </head>
    <body>
        <h2>" . NOM_APPLICATION . " - Alertes quotidiennes</h2>
        <p>Bonjour,</p>
        <p>Voici les alertes générées au cours des dernières 24 heures :</p>
        <hr>";
    
    foreach ($notifications as $notif) {
        $niveau = $notif['niveau'];
        $html .= "<div class='alert alert-$niveau'>
                    <strong>" . htmlspecialchars($notif['titre']) . "</strong><br>
                    " . htmlspecialchars($notif['message']) . "<br>
                    <small>" . formaterDate($notif['date_creation'], true) . "</small>
                  </div>";
    }
    
    $html .= "<hr>
        <p>Connectez-vous à l'application pour plus de détails.</p>
        <p>Cordialement,<br>L'équipe " . NOM_APPLICATION . "</p>
    </body>
    </html>";
    
    // Envoyer les emails
    $emailer = new EnvoiEmail();
    $nb_envoyes = 0;
    
    foreach ($destinataires as $dest) {
        if ($emailer->envoyerEmail($dest['email'], "Alertes quotidiennes - " . NOM_APPLICATION, $html, $dest['prenom'] . ' ' . $dest['nom'])) {
            $nb_envoyes++;
        }
    }
    
    // Marquer les notifications comme lues après envoi
    $sqlUpdate = "UPDATE notifications SET lue = 1 WHERE lue = 0 AND date_creation >= DATE_SUB(NOW(), INTERVAL 1 DAY)";
    $pdo->exec($sqlUpdate);
    
    echo date('[Y-m-d H:i:s]') . " - Envoi terminé. $nb_envoyes email(s) envoyé(s), " . count($notifications) . " notification(s) traitée(s).\n";
    
} catch (Exception $e) {
    echo date('[Y-m-d H:i:s]') . " - ERREUR: " . $e->getMessage() . "\n";
}
?>