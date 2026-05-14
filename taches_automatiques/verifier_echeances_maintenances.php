#!/usr/bin/env php
<?php
/**
 * Script CRON - Vérification des échéances de maintenance
 * À exécuter quotidiennement
 */

require_once __DIR__ . '/../configuration/base_donnees.php';
require_once __DIR__ . '/../configuration/constantes.php';
require_once __DIR__ . '/../configuration/fonctions.php';
require_once __DIR__ . '/../librairies/envoi_email.php';

// Désactiver le timeout pour les scripts CRON
set_time_limit(0);

echo date('[Y-m-d H:i:s]') . " - Début de la vérification des échéances de maintenance\n";

try {
    // Vérifier les maintenances dont l'échéance kilométrique est proche (moins de 5000 km)
    $sql = "SELECT m.*, v.immatriculation, v.marque, v.modele, v.kilometrage_actuel
            FROM maintenances m
            JOIN vehicules v ON m.vehicule_id = v.id
            WHERE m.prochaine_echeance_km IS NOT NULL 
            AND v.kilometrage_actuel >= (m.prochaine_echeance_km - 5000)
            AND v.kilometrage_actuel < m.prochaine_echeance_km
            ORDER BY (m.prochaine_echeance_km - v.kilometrage_actuel) ASC";
    $stmt = $pdo->query($sql);
    $alertes_km = $stmt->fetchAll();
    
    // Vérifier les maintenances dont l'échéance date est proche (moins de 30 jours)
    $sql = "SELECT m.*, v.immatriculation, v.marque, v.modele
            FROM maintenances m
            JOIN vehicules v ON m.vehicule_id = v.id
            WHERE m.prochaine_echeance_date IS NOT NULL 
            AND m.prochaine_echeance_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
            AND m.prochaine_echeance_date > CURDATE()
            ORDER BY m.prochaine_echeance_date ASC";
    $stmt = $pdo->query($sql);
    $alertes_date = $stmt->fetchAll();
    
    // Enregistrer les alertes dans la base (table notifications)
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
    
    // Alertes kilométriques
    foreach ($alertes_km as $alerte) {
        $reste = $alerte['prochaine_echeance_km'] - $alerte['kilometrage_actuel'];
        $sqlInsert = "INSERT INTO notifications (type, titre, message, niveau) 
                      VALUES ('maintenance_km', :titre, :message, 'warning')";
        $stmt = $pdo->prepare($sqlInsert);
        $stmt->execute([
            ':titre' => "Maintenance programmée - " . $alerte['immatriculation'],
            ':message' => "La maintenance '{$alerte['titre']}' est prévue dans {$reste} km. Kilométrage actuel: " . number_format($alerte['kilometrage_actuel'], 0, ',', ' ') . " km"
        ]);
        $nb_alertes++;
        
        echo "Alerte KM: {$alerte['immatriculation']} - {$alerte['titre']} - reste {$reste} km\n";
    }
    
    // Alertes date
    foreach ($alertes_date as $alerte) {
        $reste = (strtotime($alerte['prochaine_echeance_date']) - time()) / 86400;
        $sqlInsert = "INSERT INTO notifications (type, titre, message, niveau) 
                      VALUES ('maintenance_date', :titre, :message, 'warning')";
        $stmt = $pdo->prepare($sqlInsert);
        $stmt->execute([
            ':titre' => "Maintenance programmée - " . $alerte['immatriculation'],
            ':message' => "La maintenance '{$alerte['titre']}' est prévue dans " . ceil($reste) . " jours (le " . formaterDate($alerte['prochaine_echeance_date']) . ")"
        ]);
        $nb_alertes++;
        
        echo "Alerte DATE: {$alerte['immatriculation']} - {$alerte['titre']} - reste " . ceil($reste) . " jours\n";
    }
    
    echo date('[Y-m-d H:i:s]') . " - Vérification terminée. $nb_alertes alerte(s) créée(s).\n";
    
} catch (Exception $e) {
    echo date('[Y-m-d H:i:s]') . " - ERREUR: " . $e->getMessage() . "\n";
}
?>