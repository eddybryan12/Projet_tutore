<?php
/**
 * Export PDF de la liste des véhicules
 */

// Inclure les fichiers nécessaires
require_once __DIR__ . '/../configuration/base_donnees.php';
require_once __DIR__ . '/../configuration/session.php';
require_once __DIR__ . '/../configuration/constantes.php';
require_once __DIR__ . '/../configuration/fonctions.php';

// Vérifier l'accès (après avoir inclus session.php)
if (!estConnecte()) {
    header('Location: ' . URL_BASE . 'authentification/connexion.php');
    exit();
}

// Vérifier si FPDF est installé
$fpdf_path = __DIR__ . '/../librairies/fpdf/fpdf.php';
if (!file_exists($fpdf_path)) {
    // Afficher une version HTML à la place
    header('Content-Type: text/html');
    echo "<!DOCTYPE html>";
    echo "<html><head><title>Export PDF</title></head><body>";
    echo "<h1>FPDF non installé</h1>";
    echo "<p>Veuillez télécharger FPDF depuis <a href='http://www.fpdf.org/' target='_blank'>http://www.fpdf.org/</a></p>";
    echo "<p>Et installer le fichier <strong>fpdf.php</strong> dans le dossier: <strong>librairies/fpdf/</strong></p>";
    echo "<p><a href='liste_vehicules.php'>Retour à la liste des véhicules</a></p>";
    echo "</body></html>";
    exit();
}

require_once __DIR__ . '/../librairies/generateur_pdf.php';

try {
    // Récupérer tous les véhicules
    $sql = "SELECT v.*, 
            (SELECT COUNT(*) FROM missions WHERE vehicule_id = v.id) as nb_missions
            FROM vehicules v 
            ORDER BY v.date_creation DESC";
    $stmt = $pdo->query($sql);
    $vehicules = $stmt->fetchAll();
    
    // Créer le PDF
    $pdf = new GenerateurPDF('L', 'mm', 'A4');
    $pdf->setSousTitre("Liste des véhicules - " . date('d/m/Y'));
    $pdf->AliasNbPages();
    $pdf->AddPage();
    
    // En-têtes du tableau
    $pdf->SetFont('Arial', 'B', 9);
    $pdf->Cell(30, 8, 'Immatriculation', 1);
    $pdf->Cell(40, 8, 'Marque/Modèle', 1);
    $pdf->Cell(15, 8, 'Année', 1);
    $pdf->Cell(25, 8, 'Carburant', 1);
    $pdf->Cell(30, 8, 'Kilométrage', 1);
    $pdf->Cell(30, 8, 'Statut', 1);
    $pdf->Cell(25, 8, 'Nb missions', 1);
    $pdf->Cell(40, 8, 'Coût total', 1);
    $pdf->Ln();
    
    // Données
    $pdf->SetFont('Arial', '', 8);
    foreach ($vehicules as $vehicule) {
        $pdf->Cell(30, 7, $vehicule['immatriculation'], 1);
        $pdf->Cell(40, 7, $vehicule['marque'] . ' ' . $vehicule['modele'], 1);
        $pdf->Cell(15, 7, $vehicule['annee'], 1);
        $pdf->Cell(25, 7, $vehicule['type_carburant'], 1);
        $pdf->Cell(30, 7, number_format($vehicule['kilometrage_actuel'], 0, ',', ' ') . ' km', 1);
        $pdf->Cell(30, 7, $vehicule['statut'], 1);
        $pdf->Cell(25, 7, $vehicule['nb_missions'], 1);
        $pdf->Cell(40, 7, number_format($vehicule['cout_total_calcule'] ?? 0, 0, ',', ' ') . ' FCFA', 1);
        $pdf->Ln();
    }
    
    // Total
    $pdf->Ln(5);
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->Cell(0, 8, 'Total véhicules: ' . count($vehicules), 0, 1);
    
    // Générer le PDF
    $pdf->Output('I', 'liste_vehicules_' . date('Y-m-d') . '.pdf');
    
} catch (Exception $e) {
    die('Erreur lors de la génération du PDF: ' . $e->getMessage());
}
?>