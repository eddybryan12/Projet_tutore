
CREATE DATABASE IF NOT EXISTS `iuc_auto`
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE `iuc_auto`;


CREATE TABLE `utilisateurs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nom` VARCHAR(100) NOT NULL,
    `prenom` VARCHAR(100) NOT NULL,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `telephone` VARCHAR(20) DEFAULT NULL,
    `mot_de_passe` VARCHAR(255) NOT NULL,
    `role` ENUM('administrateur', 'gestionnaire', 'conducteur') NOT NULL DEFAULT 'conducteur',
    `photo_profil` VARCHAR(255) DEFAULT NULL,
    `dernier_acces` DATETIME DEFAULT NULL,
    `actif` BOOLEAN DEFAULT TRUE,
    `date_creation` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_utilisateurs_email` (`email`),
    INDEX `idx_utilisateurs_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE `conducteurs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `utilisateur_id` BIGINT UNSIGNED NULL, -- lien compte utilisateur si existant
    `nom` VARCHAR(100) NOT NULL,
    `prenom` VARCHAR(100) NOT NULL,
    `numero_permis` VARCHAR(50) NOT NULL UNIQUE,
    `categorie_permis` VARCHAR(10) NOT NULL,
    `date_visite_medicale` DATE NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `telephone` VARCHAR(20) NOT NULL,
    `adresse` TEXT,
    `bloque` BOOLEAN DEFAULT FALSE,
    `date_creation` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs`(`id`) ON DELETE SET NULL,
    INDEX `idx_conducteurs_permis` (`numero_permis`),
    INDEX `idx_conducteurs_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `vehicules` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `immatriculation` VARCHAR(20) NOT NULL UNIQUE,
    `marque` VARCHAR(100) NOT NULL,
    `modele` VARCHAR(100) NOT NULL,
    `annee` YEAR NOT NULL,
    `type_carburant` ENUM('Essence', 'Diesel', 'Electrique', 'Hybride') NOT NULL,
    `kilometrage_initial` INT UNSIGNED NOT NULL,
    `kilometrage_actuel` INT UNSIGNED NOT NULL,
    `date_achat` DATE NOT NULL,
    `prix_achat` DECIMAL(12,2) NOT NULL,
    `fournisseur` VARCHAR(150),
    `photo` VARCHAR(255) DEFAULT NULL,
    `statut` ENUM('disponible', 'en maintenance', 'en mission', 'hors service') DEFAULT 'disponible',
    `cout_total_calcule` DECIMAL(12,2) DEFAULT 0.00, -- mis à jour par trigger
    `date_creation` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_vehicules_immatriculation` (`immatriculation`),
    INDEX `idx_vehicules_statut` (`statut`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `missions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `vehicule_id` BIGINT UNSIGNED NOT NULL,
    `conducteur_id` BIGINT UNSIGNED NOT NULL,
    `date_heure_depart` DATETIME NOT NULL,
    `date_heure_retour_prevue` DATETIME NOT NULL,
    `date_heure_retour_reelle` DATETIME NULL,
    `destination` VARCHAR(255) NOT NULL,
    `motif` TEXT NOT NULL,
    `kilometrage_depart` INT UNSIGNED NOT NULL,
    `kilometrage_retour` INT UNSIGNED NULL,
    `statut` ENUM('planifiee', 'en cours', 'terminee', 'annulee') DEFAULT 'planifiee',
    `demande_par_conducteur_id` BIGINT UNSIGNED NULL, -- auto-demande
    `autorisation_donnee_par` BIGINT UNSIGNED NULL,
    `date_creation` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`vehicule_id`) REFERENCES `vehicules`(`id`) ON DELETE RESTRICT,
    FOREIGN KEY (`conducteur_id`) REFERENCES `conducteurs`(`id`) ON DELETE RESTRICT,
    INDEX `idx_missions_dates` (`date_heure_depart`, `statut`),
    INDEX `idx_missions_vehicule` (`vehicule_id`),
    INDEX `idx_missions_conducteur` (`conducteur_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `maintenances` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `vehicule_id` BIGINT UNSIGNED NOT NULL,
    `type` ENUM('preventive', 'curative') NOT NULL,
    `titre` VARCHAR(150) NOT NULL,
    `description` TEXT,
    `date_maintenance` DATE NOT NULL,
    `kilometrage` INT UNSIGNED NOT NULL,
    `cout` DECIMAL(12,2) NOT NULL,
    `garage` VARCHAR(150),
    `facture_fichier` VARCHAR(255) DEFAULT NULL,
    `prochaine_echeance_km` INT UNSIGNED NULL,
    `prochaine_echeance_date` DATE NULL,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`vehicule_id`) REFERENCES `vehicules`(`id`) ON DELETE CASCADE,
    INDEX `idx_maintenances_vehicule` (`vehicule_id`),
    INDEX `idx_maintenances_dates` (`date_maintenance`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE `carburant_pleins` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `vehicule_id` BIGINT UNSIGNED NOT NULL,
    `conducteur_id` BIGINT UNSIGNED NOT NULL,
    `date_plein` DATE NOT NULL,
    `quantite_litres` DECIMAL(8,2) NOT NULL,
    `montant` DECIMAL(12,2) NOT NULL,
    `type_carburant` VARCHAR(30) NOT NULL,
    `kilometrage` INT UNSIGNED NOT NULL,
    `station_service` VARCHAR(150),
    `fournisseur` VARCHAR(150),
    `recu_fichier` VARCHAR(255) DEFAULT NULL,
    `consommation_calculee` DECIMAL(6,2) NULL, -- L/100km (calculé)
    `alerte_consommation` BOOLEAN DEFAULT FALSE,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`vehicule_id`) REFERENCES `vehicules`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`conducteur_id`) REFERENCES `conducteurs`(`id`) ON DELETE RESTRICT,
    INDEX `idx_carburant_vehicule` (`vehicule_id`),
    INDEX `idx_carburant_date` (`date_plein`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE `assurances` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `vehicule_id` BIGINT UNSIGNED NOT NULL,
    `compagnie` VARCHAR(150) NOT NULL,
    `numero_police` VARCHAR(100) NOT NULL,
    `type_assurance` VARCHAR(100) NOT NULL,
    `date_debut` DATE NOT NULL,
    `date_fin` DATE NOT NULL,
    `prime_annuelle` DECIMAL(12,2) NOT NULL,
    `scan_fichier` VARCHAR(255) DEFAULT NULL,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`vehicule_id`) REFERENCES `vehicules`(`id`) ON DELETE CASCADE,
    INDEX `idx_assurances_dates` (`date_fin`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `visites_techniques` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `vehicule_id` BIGINT UNSIGNED NOT NULL,
    `date_visite` DATE NOT NULL,
    `date_validite` DATE NOT NULL,
    `cout` DECIMAL(12,2) NOT NULL,
    `centre_agre` VARCHAR(150),
    PRIMARY KEY (`id`),
    FOREIGN KEY (`vehicule_id`) REFERENCES `vehicules`(`id`) ON DELETE CASCADE,
    INDEX `idx_visites_validite` (`date_validite`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE `amendes` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `vehicule_id` BIGINT UNSIGNED NOT NULL,
    `conducteur_id` BIGINT UNSIGNED NOT NULL,
    `date_amende` DATE NOT NULL,
    `motif` TEXT NOT NULL,
    `montant` DECIMAL(10,2) NOT NULL,
    `autorite_emettrice` VARCHAR(150),
    `statut` ENUM('payee', 'impayee') DEFAULT 'impayee',
    `responsabilite` ENUM('conducteur', 'institution') DEFAULT 'conducteur',
    `justificatif` VARCHAR(255) DEFAULT NULL,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`vehicule_id`) REFERENCES `vehicules`(`id`) ON DELETE RESTRICT,
    FOREIGN KEY (`conducteur_id`) REFERENCES `conducteurs`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE `logs_systeme` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `utilisateur_id` BIGINT UNSIGNED NULL,
    `action` VARCHAR(255) NOT NULL,
    `table_concernee` VARCHAR(100),
    `enregistrement_id` BIGINT UNSIGNED NULL,
    `ancienne_valeur` JSON NULL,
    `nouvelle_valeur` JSON NULL,
    `ip_adresse` VARCHAR(45),
    `date_action` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_logs_utilisateur` (`utilisateur_id`),
    INDEX `idx_logs_date` (`date_action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


 Mise à jour kilométrage véhicule à la clôture mission
DELIMITER $$
CREATE TRIGGER after_mission_cloture
AFTER UPDATE ON missions
FOR EACH ROW
BEGIN
    IF NEW.statut = 'terminee' AND NEW.kilometrage_retour IS NOT NULL THEN
        UPDATE vehicules
        SET kilometrage_actuel = NEW.kilometrage_retour,
            statut = 'disponible'
        WHERE id = NEW.vehicule_id;
    END IF;
END$$
DELIMITER ;

 Mise à jour coût total véhicule (carburant + maintenances + assurances + amendes)
DELIMITER $$
CREATE TRIGGER update_cout_vehicule_after_insert
AFTER INSERT ON maintenances
FOR EACH ROW
BEGIN
    DECLARE total_cost DECIMAL(12,2);
    
    SELECT COALESCE(SUM(cout),0) INTO total_cost
    FROM maintenances WHERE vehicule_id = NEW.vehicule_id;
    
    UPDATE vehicules
    SET cout_total_calcule = total_cost
    WHERE id = NEW.vehicule_id;
END$$
DELIMITER ;

INSERT INTO `utilisateurs` (nom, prenom, email, telephone, mot_de_passe, role, actif, date_creation) VALUES
('ADMIN', 'System', 'admin@gmail.com', '600000000', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'administrateur', TRUE, NOW()),
('Gestion', 'Parc', 'gestion@gmail.com', '611111111', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'gestionnaire', TRUE, NOW()),
('Conducteur', 'Alpha', 'conducteur@gmail.com', '622222222', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'conducteur', TRUE, NOW());

INSERT INTO `conducteurs` (nom, prenom, numero_permis, categorie_permis, date_visite_medicale, email, telephone, adresse) VALUES
('KAMGANG', 'Jean', 'PERM001234', 'B', '2025-06-15', 'jean.kamgang@iuc.com', '677889900', 'Douala, Cameroun'),
('NDONGO', 'Paul', 'PERM005678', 'C', '2025-09-20', 'paul.ndongo@iuc.com', '699001122', 'Yaoundé, Cameroun');

INSERT INTO `vehicules` (immatriculation, marque, modele, annee, type_carburant, kilometrage_initial, kilometrage_actuel, date_achat, prix_achat, statut) VALUES
('LT 123 AB', 'Toyota', 'Hilux', 2022, 'Diesel', 15000, 15250, '2022-01-10', 18500000, 'disponible'),
('CE 456 CD', 'Renault', 'Logan', 2023, 'Essence', 5000, 5200, '2023-06-15', 9200000, 'en mission');




