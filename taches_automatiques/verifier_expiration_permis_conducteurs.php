#!/usr/bin/env php
<?php
/**
 * Script CRON - Vérification des expirations de permis / visites médicales
 * À exécuter quotidiennement
 */

require_once __DIR__ . '/../configuration/base_donnees.php';
require_once __DIR__ . '/../configuration/constantes.php';
require_once __DIR__ . '/../configuration/fonctions.php';

set_time_limit(0);

echo date('[Y-m-d H:i:s]') . " - Début de la vérification des permis conducteurs\n";

try {
    // Vérifier les visites médicales qui expirent dans les 60 jours
    $sql = "SELECT c.*, DATE_ADD(c.date_visite_medicale, INTERVAL 5 YEAR) as date_expiration
            FROM conducteurs c
            WHERE DATE_ADD(c.date_visite_medicale, INTERVAL 5 YEAR) BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 60 DAY)
            ORDER BY date_expiration ASC";
    $stmt = $pdo->query($sql);
    $alertes = $stmt->fetchAll();
    
    // Vérifier les visites médicales déjà expirées
    $sqlExpirees = "SELECT c.*, DATE_ADD(c.date_visite_medicale, INTERVAL 5 YEAR) as date_expiration
                    FROM conducteurs c
                    WHERE DATE_ADD(c.date_visite_medicale, INTERVAL 5 YEAR) < CURDATE()
                    ORDER BY date_expiration ASC";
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
        $reste = (strtotime($alerte['date_expiration']) - time()) / 86400;
        $niveau = $reste <= 30 ? 'danger' : 'warning';
        $sqlInsert = "INSERT INTO notifications (type, titre, message, niveau) 
                      VALUES ('permis_expiration', :titre, :message, :niveau)";
        $stmt = $pdo->prepare($sqlInsert);
        $stmt->execute([
            ':titre' => "Visite médicale expirant bientôt - " . $alerte['prenom'] . ' ' . $alerte['nom'],
            ':message' => "La visite médicale du conducteur {$alerte['prenom']} {$alerte['nom']} (Permis: {$alerte['numero_permis']}) expire dans " . ceil($reste) . " jours.",
            ':niveau' => $niveau
        ]);
        $nb_alertes++;
        
        echo "Alerte Permis: {$alerte['prenom']} {$alerte['nom']} - expire dans " . ceil($reste) . " jours\n";
    }
    
    // Alertes déjà expirées
    foreach ($expirees as $alerte) {
        $depasse = (time() - strtotime($alerte['date_expiration'])) / 86400;
        $sqlInsert = "INSERT INTO notifications (type, titre, message, niveau) 
                      VALUES ('permis_expire', :titre, :message, 'danger')";
        $stmt = $pdo->prepare($sqlInsert);
        $stmt->execute([
            ':titre' => "Visite médicale expirée - " . $alerte['prenom'] . ' ' . $alerte['nom'],
            ':message' => "La visite médicale du conducteur {$alerte['prenom']} {$alerte['nom']} est expirée depuis " . ceil($depasse) . " jours. Le conducteur est bloqué.",
            ':niveau' => 'danger'
        ]);
        $nb_alertes++;
        
        // Bloquer automatiquement le conducteur
        $sqlBlock = "UPDATE conducteurs SET bloque = 1 WHERE id = :id";
        $stmtBlock = $pdo->prepare($sqlBlock);
        $stmtBlock->execute([':id' => $alerte['id']]);
        
        echo "URGENT: Permis expiré: {$alerte['prenom']} {$alerte['nom']} - depuis " . ceil($depasse) . " jours - CONDUCTEUR BLOQUÉ\n";
    }
    
    echo date('[Y-m-d H:i:s]') . " - Vérification terminée. $nb_alertes alerte(s) créée(s).\n";
    
} catch (Exception $e) {
    echo date('[Y-m-d H:i:s]') . " - ERREUR: " . $e->getMessage() . "\n";
}
?>