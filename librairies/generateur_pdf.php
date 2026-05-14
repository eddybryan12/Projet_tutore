<?php
/**
 * Générateur de PDF avec FPDF
 */

require_once __DIR__ . '/../configuration/base_donnees.php';
require_once __DIR__ . '/../configuration/constantes.php';
require_once __DIR__ . '/../configuration/fonctions.php';

// Inclure FPDF (à télécharger depuis http://www.fpdf.org/)
require_once __DIR__ . '/fpdf/fpdf.php';

class GenerateurPDF extends FPDF
{
    protected $titre;
    protected $sousTitre;
    
    /**
     * Constructeur
     */
    public function __construct($orientation = 'P', $unit = 'mm', $size = 'A4')
    {
        parent::__construct($orientation, $unit, $size);
        $this->titre = NOM_APPLICATION;
    }
    
    /**
     * En-tête du document
     */
    public function Header()
    {
        // Logo (à personnaliser)
        // $this->Image(__DIR__ . '/../ressources/images/logo.png', 10, 6, 30);
        
        $this->SetFont('Arial', 'B', 14);
        $this->Cell(0, 10, $this->titre, 0, 1, 'C');
        $this->SetFont('Arial', 'I', 10);
        $this->Cell(0, 5, $this->sousTitre, 0, 1, 'C');
        $this->Ln(10);
        
        // Ligne de séparation
        $this->Line(10, $this->GetY(), 200, $this->GetY());
        $this->Ln(5);
    }
    
    /**
     * Pied de page
     */
    public function Footer()
    {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 10, 'Page ' . $this->PageNo() . ' / {nb}', 0, 0, 'C');
        $this->Cell(0, 10, date('d/m/Y H:i:s'), 0, 0, 'R');
    }
    
    /**
     * Définit le sous-titre
     */
    public function setSousTitre($sousTitre)
    {
        $this->sousTitre = $sousTitre;
    }
    
    /**
     * Génère un rapport de liste de véhicules
     */
    public function genererListeVehicules($vehicules)
    {
        $this->AliasNbPages();
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(0, 10, 'Liste des véhicules', 0, 1, 'L');
        $this->Ln(5);
        
        // En-têtes du tableau
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(30, 10, 'Immatriculation', 1);
        $this->Cell(40, 10, 'Marque/Modèle', 1);
        $this->Cell(20, 10, 'Année', 1);
        $this->Cell(30, 10, 'Carburant', 1);
        $this->Cell(30, 10, 'Km actuels', 1);
        $this->Cell(40, 10, 'Statut', 1);
        $this->Ln();
        
        // Données
        $this->SetFont('Arial', '', 10);
        foreach ($vehicules as $vehicule) {
            $this->Cell(30, 8, $vehicule['immatriculation'], 1);
            $this->Cell(40, 8, $vehicule['marque'] . ' ' . $vehicule['modele'], 1);
            $this->Cell(20, 8, $vehicule['annee'], 1);
            $this->Cell(30, 8, $vehicule['type_carburant'], 1);
            $this->Cell(30, 8, number_format($vehicule['kilometrage_actuel'], 0, ',', ' '), 1);
            $this->Cell(40, 8, $vehicule['statut'], 1);
            $this->Ln();
        }
    }
    
    /**
     * Génère un rapport de consommation de carburant
     */
    public function genererRapportConsommation($donnees)
    {
        $this->AliasNbPages();
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(0, 10, 'Rapport de consommation de carburant', 0, 1, 'L');
        
        $this->SetFont('Arial', '', 10);
        $this->Cell(0, 6, 'Période: ' . $donnees['periode']['debut'] . ' au ' . $donnees['periode']['fin'], 0, 1);
        $this->Cell(0, 6, 'Véhicule: ' . $donnees['vehicule']['marque'] . ' ' . $donnees['vehicule']['modele'] . ' (' . $donnees['vehicule']['immatriculation'] . ')', 0, 1);
        $this->Ln(10);
        
        // Tableau des pleins
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(25, 10, 'Date', 1);
        $this->Cell(25, 10, 'Quantité (L)', 1);
        $this->Cell(30, 10, 'Montant (FCFA)', 1);
        $this->Cell(25, 10, 'Km', 1);
        $this->Cell(30, 10, 'Conso (L/100km)', 1);
        $this->Cell(40, 10, 'Station', 1);
        $this->Ln();
        
        $this->SetFont('Arial', '', 10);
        $totalLitres = 0;
        $totalMontant = 0;
        
        foreach ($donnees['pleins'] as $plein) {
            $this->Cell(25, 8, formaterDate($plein['date_plein']), 1);
            $this->Cell(25, 8, number_format($plein['quantite_litres'], 2, ',', ' '), 1);
            $this->Cell(30, 8, number_format($plein['montant'], 0, ',', ' '), 1);
            $this->Cell(25, 8, number_format($plein['kilometrage'], 0, ',', ' '), 1);
            $this->Cell(30, 8, $plein['consommation_calculee'] ? number_format($plein['consommation_calculee'], 2, ',', ' ') : '-', 1);
            $this->Cell(40, 8, $plein['station_service'] ?? '-', 1);
            $this->Ln();
            
            $totalLitres += $plein['quantite_litres'];
            $totalMontant += $plein['montant'];
        }
        
        $this->Ln(5);
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(50, 8, 'Total carburant:', 0);
        $this->Cell(0, 8, number_format($totalLitres, 2, ',', ' ') . ' litres', 0, 1);
        $this->Cell(50, 8, 'Coût total:', 0);
        $this->Cell(0, 8, number_format($totalMontant, 0, ',', ' ') . ' FCFA', 0, 1);
        
        if ($donnees['moyenne_consommation']) {
            $this->Cell(50, 8, 'Consommation moyenne:', 0);
            $this->Cell(0, 8, number_format($donnees['moyenne_consommation'], 2, ',', ' ') . ' L/100km', 0, 1);
        }
    }
    
    /**
     * Génère un bon de mission
     */
    public function genererBonMission($mission, $vehicule, $conducteur)
    {
        $this->AliasNbPages();
        
        // Titre
        $this->SetFont('Arial', 'B', 16);
        $this->Cell(0, 10, 'BON DE MISSION', 0, 1, 'C');
        $this->Ln(10);
        
        // Informations générales
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(0, 8, 'N° Mission: ' . $mission['id'], 0, 1);
        $this->Cell(0, 8, 'Date: ' . formaterDate($mission['date_creation'], true), 0, 1);
        $this->Ln(5);
        
        // Section véhicule
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(0, 8, 'VÉHICULE', 0, 1);
        $this->SetFont('Arial', '', 11);
        $this->Cell(50, 8, 'Immatriculation:', 0);
        $this->Cell(0, 8, $vehicule['immatriculation'], 0, 1);
        $this->Cell(50, 8, 'Marque/Modèle:', 0);
        $this->Cell(0, 8, $vehicule['marque'] . ' ' . $vehicule['modele'], 0, 1);
        $this->Cell(50, 8, 'Kilométrage départ:', 0);
        $this->Cell(0, 8, number_format($mission['kilometrage_depart'], 0, ',', ' ') . ' km', 0, 1);
        $this->Ln(5);
        
        // Section conducteur
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(0, 8, 'CONDUCTEUR', 0, 1);
        $this->SetFont('Arial', '', 11);
        $this->Cell(50, 8, 'Nom complet:', 0);
        $this->Cell(0, 8, $conducteur['prenom'] . ' ' . $conducteur['nom'], 0, 1);
        $this->Cell(50, 8, 'N° Permis:', 0);
        $this->Cell(0, 8, $conducteur['numero_permis'], 0, 1);
        $this->Cell(50, 8, 'Téléphone:', 0);
        $this->Cell(0, 8, $conducteur['telephone'], 0, 1);
        $this->Ln(5);
        
        // Section mission
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(0, 8, 'MISSION', 0, 1);
        $this->SetFont('Arial', '', 11);
        $this->Cell(50, 8, 'Destination:', 0);
        $this->Cell(0, 8, $mission['destination'], 0, 1);
        $this->Cell(50, 8, 'Date de départ:', 0);
        $this->Cell(0, 8, formaterDate($mission['date_heure_depart'], true), 0, 1);
        $this->Cell(50, 8, 'Retour prévu le:', 0);
        $this->Cell(0, 8, formaterDate($mission['date_heure_retour_prevue'], true), 0, 1);
        $this->Cell(50, 8, 'Motif:', 0);
        $this->MultiCell(0, 8, $mission['motif']);
        $this->Ln(10);
        
        // Signatures
        $this->SetFont('Arial', '', 10);
        $this->Cell(80, 20, 'Signature du conducteur:', 0, 0);
        $this->Cell(80, 20, 'Signature responsable:', 0, 0);
    }
    
    /**
     * Génère un rapport de maintenance
     */
    public function genererRapportMaintenance($maintenances, $vehicule, $periode)
    {
        $this->AliasNbPages();
        
        $this->SetFont('Arial', 'B', 14);
        $this->Cell(0, 10, 'Rapport de maintenance', 0, 1, 'C');
        $this->Ln(5);
        
        $this->SetFont('Arial', '', 11);
        $this->Cell(0, 6, 'Véhicule: ' . $vehicule['marque'] . ' ' . $vehicule['modele'] . ' (' . $vehicule['immatriculation'] . ')', 0, 1);
        $this->Cell(0, 6, 'Période: ' . $periode['debut'] . ' au ' . $periode['fin'], 0, 1);
        $this->Ln(10);
        
        // Tableau
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(25, 10, 'Date', 1);
        $this->Cell(40, 10, 'Type', 1);
        $this->Cell(50, 10, 'Titre', 1);
        $this->Cell(35, 10, 'Coût (FCFA)', 1);
        $this->Cell(40, 10, 'Garage', 1);
        $this->Ln();
        
        $this->SetFont('Arial', '', 10);
        $totalCout = 0;
        
        foreach ($maintenances as $maintenance) {
            $this->Cell(25, 8, formaterDate($maintenance['date_maintenance']), 1);
            $this->Cell(40, 8, $maintenance['type'], 1);
            $this->Cell(50, 8, $maintenance['titre'], 1);
            $this->Cell(35, 8, number_format($maintenance['cout'], 0, ',', ' '), 1);
            $this->Cell(40, 8, $maintenance['garage'] ?? '-', 1);
            $this->Ln();
            $totalCout += $maintenance['cout'];
        }
        
        $this->Ln(5);
        $this->SetFont('Arial', 'B', 11);
        $this->Cell(115, 10, 'Coût total des maintenances:', 0);
        $this->Cell(0, 10, number_format($totalCout, 0, ',', ' ') . ' FCFA', 0, 1);
    }
}
?>