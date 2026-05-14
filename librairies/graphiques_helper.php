<?php
/**
 * Helper pour la génération de graphiques avec Chart.js
 */

require_once __DIR__ . '/../configuration/base_donnees.php';
require_once __DIR__ . '/../configuration/constantes.php';

class GraphiquesHelper
{
    private $pdo;
    
    /**
     * Constructeur
     */
    public function __construct()
    {
        $this->pdo = $GLOBALS['pdo'];
    }
    
    /**
     * Récupère les données pour le graphique des statuts des véhicules
     */
    public function getStatutVehicules()
    {
        $sql = "SELECT statut, COUNT(*) as nombre 
                FROM vehicules 
                GROUP BY statut";
        $stmt = $this->pdo->query($sql);
        $resultats = $stmt->fetchAll();
        
        $labels = [];
        $values = [];
        
        foreach ($resultats as $row) {
            $labels[] = ucfirst($row['statut']);
            $values[] = (int)$row['nombre'];
        }
        
        return [
            'labels' => $labels,
            'values' => $values
        ];
    }
    
    /**
     * Récupère les données de consommation par mois
     */
    public function getConsommationMensuelle($vehiculeId = null)
    {
        $sql = "SELECT 
                    DATE_FORMAT(date_plein, '%Y-%m') as mois,
                    AVG(consommation_calculee) as moyenne_conso,
                    SUM(quantite_litres) as total_litres,
                    SUM(montant) as total_montant
                FROM carburant_pleins 
                WHERE consommation_calculee IS NOT NULL";
        
        if ($vehiculeId) {
            $sql .= " AND vehicule_id = :vehicule_id";
        }
        
        $sql .= " GROUP BY DATE_FORMAT(date_plein, '%Y-%m')
                  ORDER BY mois DESC
                  LIMIT 12";
        
        $stmt = $this->pdo->prepare($sql);
        if ($vehiculeId) {
            $stmt->bindParam(':vehicule_id', $vehiculeId);
        }
        $stmt->execute();
        $resultats = $stmt->fetchAll();
        
        $labels = [];
        $values = [];
        
        foreach (array_reverse($resultats) as $row) {
            $labels[] = date('M Y', strtotime($row['mois'] . '-01'));
            $values[] = round($row['moyenne_conso'], 2);
        }
        
        return [
            'labels' => $labels,
            'values' => $values,
            'details' => $resultats
        ];
    }
    
    /**
     * Récupère les coûts mensuels par catégorie
     */
    public function getCoutsMensuels($annee = null)
    {
        if (!$annee) {
            $annee = date('Y');
        }
        
        // Coûts carburant par mois
        $sqlCarburant = "SELECT 
                            MONTH(date_plein) as mois,
                            SUM(montant) as total
                         FROM carburant_pleins 
                         WHERE YEAR(date_plein) = :annee
                         GROUP BY MONTH(date_plein)";
        
        // Coûts maintenance par mois
        $sqlMaintenance = "SELECT 
                              MONTH(date_maintenance) as mois,
                              SUM(cout) as total
                           FROM maintenances 
                           WHERE YEAR(date_maintenance) = :annee
                           GROUP BY MONTH(date_maintenance)";
        
        // Coûts assurances par mois (prorata)
        $sqlAssurances = "SELECT 
                             MONTH(date_debut) as mois,
                             SUM(prime_annuelle / 12) as total
                          FROM assurances 
                          WHERE YEAR(date_debut) = :annee
                          GROUP BY MONTH(date_debut)";
        
        $labels = ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Juin', 'Juil', 'Aoû', 'Sep', 'Oct', 'Nov', 'Déc'];
        $carburant = array_fill(0, 12, 0);
        $maintenance = array_fill(0, 12, 0);
        $assurances = array_fill(0, 12, 0);
        
        $stmt = $this->pdo->prepare($sqlCarburant);
        $stmt->bindParam(':annee', $annee);
        $stmt->execute();
        foreach ($stmt->fetchAll() as $row) {
            $carburant[$row['mois'] - 1] = (float)$row['total'];
        }
        
        $stmt = $this->pdo->prepare($sqlMaintenance);
        $stmt->bindParam(':annee', $annee);
        $stmt->execute();
        foreach ($stmt->fetchAll() as $row) {
            $maintenance[$row['mois'] - 1] = (float)$row['total'];
        }
        
        $stmt = $this->pdo->prepare($sqlAssurances);
        $stmt->bindParam(':annee', $annee);
        $stmt->execute();
        foreach ($stmt->fetchAll() as $row) {
            $assurances[$row['mois'] - 1] = (float)$row['total'];
        }
        
        return [
            'labels' => $labels,
            'carburant' => $carburant,
            'maintenance' => $maintenance,
            'assurances' => $assurances
        ];
    }
    
    /**
     * Récupère les missions par mois
     */
    public function getMissionsMensuelles($annee = null)
    {
        if (!$annee) {
            $annee = date('Y');
        }
        
        $sql = "SELECT 
                    MONTH(date_heure_depart) as mois,
                    COUNT(*) as total,
                    SUM(CASE WHEN statut = 'terminee' THEN 1 ELSE 0 END) as terminees,
                    SUM(CASE WHEN statut = 'annulee' THEN 1 ELSE 0 END) as annulees
                FROM missions 
                WHERE YEAR(date_heure_depart) = :annee
                GROUP BY MONTH(date_heure_depart)
                ORDER BY mois";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':annee', $annee);
        $stmt->execute();
        $resultats = $stmt->fetchAll();
        
        $labels = ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Juin', 'Juil', 'Aoû', 'Sep', 'Oct', 'Nov', 'Déc'];
        $values = array_fill(0, 12, 0);
        
        foreach ($resultats as $row) {
            $values[$row['mois'] - 1] = (int)$row['total'];
        }
        
        return [
            'labels' => $labels,
            'values' => $values,
            'details' => $resultats
        ];
    }
    
    /**
     * Récupère le top des véhicules les plus utilisés
     */
    public function getTopVehicules($limite = 5)
    {
        $sql = "SELECT 
                    v.immatriculation,
                    v.marque,
                    v.modele,
                    COUNT(m.id) as nombre_missions,
                    SUM(m.kilometrage_retour - m.kilometrage_depart) as total_km
                FROM vehicules v
                LEFT JOIN missions m ON v.id = m.vehicule_id AND m.statut = 'terminee'
                GROUP BY v.id
                ORDER BY nombre_missions DESC
                LIMIT :limite";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
    
    /**
     * Récupère le top des conducteurs les plus actifs
     */
    public function getTopConducteurs($limite = 5)
    {
        $sql = "SELECT 
                    c.nom,
                    c.prenom,
                    COUNT(m.id) as nombre_missions,
                    SUM(m.kilometrage_retour - m.kilometrage_depart) as total_km
                FROM conducteurs c
                LEFT JOIN missions m ON c.id = m.conducteur_id AND m.statut = 'terminee'
                GROUP BY c.id
                ORDER BY nombre_missions DESC
                LIMIT :limite";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
    
    /**
     * Récupère les alertes actives
     */
    public function getAlertesActives()
    {
        $alertes = [];
        
        // Assurances expirant bientôt
        $sql = "SELECT 
                    v.immatriculation,
                    a.compagnie,
                    a.date_fin,
                    DATEDIFF(a.date_fin, CURDATE()) as jours_restants
                FROM assurances a
                JOIN vehicules v ON a.vehicule_id = v.id
                WHERE a.date_fin BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                ORDER BY a.date_fin";
        
        $stmt = $this->pdo->query($sql);
        foreach ($stmt->fetchAll() as $row) {
            $alertes[] = [
                'type' => 'assurance',
                'titre' => 'Assurance expirant bientôt',
                'message' => "Véhicule {$row['immatriculation']} - Assurance {$row['compagnie']} expire dans {$row['jours_restants']} jours",
                'niveau' => $row['jours_restants'] <= 7 ? 'danger' : 'warning'
            ];
        }
        
        // Visites techniques expirant bientôt
        $sql = "SELECT 
                    v.immatriculation,
                    vt.date_validite,
                    DATEDIFF(vt.date_validite, CURDATE()) as jours_restants
                FROM visites_techniques vt
                JOIN vehicules v ON vt.vehicule_id = v.id
                WHERE vt.date_validite BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                ORDER BY vt.date_validite";
        
        $stmt = $this->pdo->query($sql);
        foreach ($stmt->fetchAll() as $row) {
            $alertes[] = [
                'type' => 'visite_technique',
                'titre' => 'Visite technique expirant bientôt',
                'message' => "Véhicule {$row['immatriculation']} - Visite technique expire dans {$row['jours_restants']} jours",
                'niveau' => $row['jours_restants'] <= 7 ? 'danger' : 'warning'
            ];
        }
        
        // Permis de conduire expiration
        $sql = "SELECT 
                    c.nom,
                    c.prenom,
                    c.numero_permis,
                    c.date_visite_medicale,
                    DATEDIFF(DATE_ADD(c.date_visite_medicale, INTERVAL 5 YEAR), CURDATE()) as jours_restants
                FROM conducteurs c
                WHERE DATE_ADD(c.date_visite_medicale, INTERVAL 5 YEAR) BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 60 DAY)";
        
        $stmt = $this->pdo->query($sql);
        foreach ($stmt->fetchAll() as $row) {
            if ($row['jours_restants'] <= 30) {
                $alertes[] = [
                    'type' => 'permis',
                    'titre' => 'Visite médicale à renouveler',
                    'message' => "Conducteur {$row['prenom']} {$row['nom']} - Permis N°{$row['numero_permis']} - Visite médicale à renouveler dans {$row['jours_restants']} jours",
                    'niveau' => 'danger'
                ];
            }
        }
        
        // Maintenances programmées
        $sql = "SELECT 
                    v.immatriculation,
                    m.titre,
                    m.date_maintenance
                FROM maintenances m
                JOIN vehicules v ON m.vehicule_id = v.id
                WHERE m.date_maintenance BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 15 DAY)
                ORDER BY m.date_maintenance";
        
        $stmt = $this->pdo->query($sql);
        foreach ($stmt->fetchAll() as $row) {
            $alertes[] = [
                'type' => 'maintenance',
                'titre' => 'Maintenance programmée',
                'message' => "Véhicule {$row['immatriculation']} - {$row['titre']} prévue le " . date('d/m/Y', strtotime($row['date_maintenance'])),
                'niveau' => 'info'
            ];
        }
        
        return $alertes;
    }
    
    /**
     * Calcule les statistiques globales
     */
    public function getStatistiquesGlobales()
    {
        // Nombre de véhicules
        $stmt = $this->pdo->query("SELECT COUNT(*) as total FROM vehicules");
        $totalVehicules = $stmt->fetch()['total'];
        
        // Véhicules disponibles
        $stmt = $this->pdo->query("SELECT COUNT(*) as total FROM vehicules WHERE statut = 'disponible'");
        $vehiculesDisponibles = $stmt->fetch()['total'];
        
        // Nombre de conducteurs
        $stmt = $this->pdo->query("SELECT COUNT(*) as total FROM conducteurs WHERE bloque = 0");
        $totalConducteurs = $stmt->fetch()['total'];
        
        // Missions en cours
        $stmt = $this->pdo->query("SELECT COUNT(*) as total FROM missions WHERE statut = 'en cours'");
        $missionsEnCours = $stmt->fetch()['total'];
        
        // Coût total du mois
        $stmt = $this->pdo->query("SELECT 
            (SELECT COALESCE(SUM(montant), 0) FROM carburant_pleins WHERE MONTH(date_plein) = MONTH(CURDATE()) AND YEAR(date_plein) = YEAR(CURDATE())) as carburant,
            (SELECT COALESCE(SUM(cout), 0) FROM maintenances WHERE MONTH(date_maintenance) = MONTH(CURDATE()) AND YEAR(date_maintenance) = YEAR(CURDATE())) as maintenance,
            (SELECT COALESCE(SUM(prime_annuelle / 12), 0) FROM assurances WHERE MONTH(date_debut) = MONTH(CURDATE()) AND YEAR(date_debut) = YEAR(CURDATE())) as assurances");
        $couts = $stmt->fetch();
        
        return [
            'total_vehicules' => $totalVehicules,
            'vehicules_disponibles' => $vehiculesDisponibles,
            'total_conducteurs' => $totalConducteurs,
            'missions_en_cours' => $missionsEnCours,
            'taux_occupation' => $totalVehicules > 0 ? round(($totalVehicules - $vehiculesDisponibles) / $totalVehicules * 100, 1) : 0,
            'cout_mensuel' => [
                'carburant' => (float)$couts['carburant'],
                'maintenance' => (float)$couts['maintenance'],
                'assurances' => (float)$couts['assurances'],
                'total' => (float)$couts['carburant'] + (float)$couts['maintenance'] + (float)$couts['assurances']
            ]
        ];
    }
}
?>