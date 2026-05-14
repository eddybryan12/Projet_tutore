#!/usr/bin/env php
<?php
/**
 * Script CRON - Vérification des expirations de visites techniques
 * À exécuter quotidiennement
 */

require_once __DIR__ . '/../configuration/base_donnees.php';
require_once __DIR__ . '/../configuration/constantes.php';
require_once __DIR__ . '/../configuration/fonctions.php';

set_time_limit(0);

echo date('[Y-m-d H:i:s]') . " - Début de la vérification des visites techniques\n";

try {
    // Vérifier les visites qui expirent dans les 30 jours
    $sql = "SELECT vt.*, v.immatriculation, v.marque, v.modele
            FROM visites_techniques vt
            JOIN vehicules v ON vt.vehicule_id = v.id
            WHERE vt.date_validite BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
            ORDER BY vt.date_validite ASC";
    $stmt = $pdo->query($sql);
    $alertes = $stmt->fetchAll();
    
    // Vérifier les visites déjà expirées
    $sqlExpirees = "SELECT vt.*, v.immatriculation, v.marque, v.modele
                    FROM visites_techniques vt
                    JOIN vehicules v ON vt.vehicule_id = v.id
                    WHERE vt.date_validite < CURDATE()
                    ORDER BY vt.date_validite DESC";
    $stmtExpirees = $pdo->query($sqlExpirees);
    $expirees = $stmtExpirees->fetchAll();
    
    // Table notifications
    $sqlCreate = "CREATE TABLE IF NOT EXISTS notifications (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        type VARCHAR(50) NOT NULL,
        titre VARCHAR(200) NOT NULL,
        message TEXT NOT NULL,
        niveau ENUM('info', 'warning', 'danger') DEFAULT 'info',
        lue BOOLEAN DEFAULT FALSE,
        date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        INDEX idx_notifications_lue (lue)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    $pdo->exec($sqlCreate);
    
    $nb_alertes = 0;
    
    // Alertes expirations proches
    foreach ($alertes as $alerte) {
        $reste = (strtotime($alerte['date_validite']) - time()) / 86400;
        $niveau = $reste <= 7 ? 'danger' : 'warning';
        $sqlInsert = "INSERT INTO notifications (type, titre, message, niveau) 
                      VALUES ('visite_technique', :titre, :message, :niveau)";
        $stmt = $pdo->prepare($sqlInsert);
        $stmt->execute([
            ':titre' => "Visite technique expirant bientôt - " . $alerte['immatriculation'],
            ':message' => "La visite technique du véhicule {$alerte['immatriculation']} expire dans " . ceil($reste) . " jours.",
            ':niveau' => $niveau
        ]);
        $nb_alertes++;
        
        echo "Alerte Visite: {$alerte['immatriculation']} - expire dans " . ceil($reste) . " jours\n";
    }
    
    // Alertes déjà expirées
    foreach ($expirees as $alerte) {
        $depasse = (time() - strtotime($alerte['date_validite'])) / 86400;
        $sqlInsert = "INSERT INTO notifications (type, titre, message, niveau) 
                      VALUES ('visite_technique_expiree', :titre, :message, 'danger')";
        $stmt = $pdo->prepare($sqlInsert);
        $stmt->execute([
            ':titre' => "Visite technique expirée - " . $alerte['immatriculation'],
            ':message' => "La visite technique du véhicule {$alerte['immatriculation']} est expirée depuis " . ceil($depasse) . " jours."
        ]);
        $nb_alertes++;
        
        echo "URGENT: Visite technique expirée: {$alerte['immatriculation']} - depuis " . ceil($depasse) . " jours\n";
    }
    
    echo date('[Y-m-d H:i:s]') . " - Vérification terminée. $nb_alertes alerte(s) créée(s).\n";
    
} catch (Exception $e) {
    echo date('[Y-m-d H:i:s]') . " - ERREUR: " . $e->getMessage() . "\n";
}
?>