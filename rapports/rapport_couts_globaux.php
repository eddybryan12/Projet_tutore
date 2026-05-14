<?php
/**
 * Rapport des coûts globaux PDF
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];
require_once __DIR__ . '/../librairies/generateur_pdf.php';

$annee = isset($_GET['annee']) ? (int)$_GET['annee'] : date('Y');

try {
    // Coûts par catégorie pour l'année
    $sqlCarburant = "SELECT COALESCE(SUM(montant), 0) as total FROM carburant_pleins WHERE YEAR(date_plein) = :annee";
    $stmt = $pdo->prepare($sqlCarburant);
    $stmt->execute([':annee' => $annee]);
    $carburant = $stmt->fetch()['total'];
    
    $sqlMaintenance = "SELECT COALESCE(SUM(cout), 0) as total FROM maintenances WHERE YEAR(date_maintenance) = :annee";
    $stmt = $pdo->prepare($sqlMaintenance);
    $stmt->execute([':annee' => $annee]);
    $maintenance = $stmt->fetch()['total'];
    
    $sqlAssurances = "SELECT COALESCE(SUM(prime_annuelle), 0) as total FROM assurances WHERE YEAR(date_debut) = :annee";
    $stmt = $pdo->prepare($sqlAssurances);
    $stmt->execute([':annee' => $annee]);
    $assurances = $stmt->fetch()['total'];
    
    $sqlAmendes = "SELECT COALESCE(SUM(montant), 0) as total FROM amendes WHERE YEAR(date_amende) = :annee";
    $stmt = $pdo->prepare($sqlAmendes);
    $stmt->execute([':annee' => $annee]);
    $amendes = $stmt->fetch()['total'];
    
    $total_general = $carburant + $maintenance + $assurances + $amendes;
    
    // Coûts mensuels
    $sqlMensuel = "SELECT 
        MONTH(date_plein) as mois, SUM(montant) as total 
        FROM carburant_pleins 
        WHERE YEAR(date_plein) = :annee 
        GROUP BY MONTH(date_plein)";
    $stmt = $pdo->prepare($sqlMensuel);
    $stmt->execute([':annee' => $annee]);
    $mensuel_carburant = [];
    while ($row = $stmt->fetch()) {
        $mensuel_carburant[$row['mois']] = $row['total'];
    }
    
    $sqlMensuelMaint = "SELECT 
        MONTH(date_maintenance) as mois, SUM(cout) as total 
        FROM maintenances 
        WHERE YEAR(date_maintenance) = :annee 
        GROUP BY MONTH(date_maintenance)";
    $stmt = $pdo->prepare($sqlMensuelMaint);
    $stmt->execute([':annee' => $annee]);
    $mensuel_maintenance = [];
    while ($row = $stmt->fetch()) {
        $mensuel_maintenance[$row['mois']] = $row['total'];
    }
    
    $pdf = new GenerateurPDF('L', 'mm', 'A4');
    $pdf->setSousTitre("Rapport des coûts globaux - Année $annee");
    $pdf->AliasNbPages();
    $pdf->AddPage();
    
    $pdf->SetFont('Arial', 'B', 14);
    $pdf->Cell(0, 10, "Rapport des coûts globaux", 0, 1, 'C');
    $pdf->Ln(5);
    
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(0, 10, "Résumé annuel", 0, 1, 'L');
    $pdf->Ln(5);
    
    $pdf->SetFont('Arial', '', 11);
    $pdf->Cell(80, 8, "Carburant:", 0, 0);
    $pdf->Cell(0, 8, formaterCFA($carburant), 0, 1);
    $pdf->Cell(80, 8, "Maintenance:", 0, 0);
    $pdf->Cell(0, 8, formaterCFA($maintenance), 0, 1);
    $pdf->Cell(80, 8, "Assurances:", 0, 0);
    $pdf->Cell(0, 8, formaterCFA($assurances), 0, 1);
    $pdf->Cell(80, 8, "Amendes:", 0, 0);
    $pdf->Cell(0, 8, formaterCFA($amendes), 0, 1);
    $pdf->SetFont('Arial', 'B', 11);
    $pdf->Cell(80, 8, "TOTAL GÉNÉRAL:", 0, 0);
    $pdf->Cell(0, 8, formaterCFA($total_general), 0, 1);
    $pdf->Ln(15);
    
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(0, 10, "Détail mensuel", 0, 1, 'L');
    $pdf->Ln(5);
    
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->Cell(30, 8, "Mois", 1);
    $pdf->Cell(50, 8, "Carburant", 1);
    $pdf->Cell(50, 8, "Maintenance", 1);
    $pdf->Cell(50, 8, "Total mois", 1);
    $pdf->Ln();
    
    $pdf->SetFont('Arial', '', 10);
    $mois_labels = ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
    for ($i = 1; $i <= 12; $i++) {
        $c = $mensuel_carburant[$i] ?? 0;
        $m = $mensuel_maintenance[$i] ?? 0;
        $total_mois = $c + $m;
        $pdf->Cell(30, 7, $mois_labels[$i-1], 1);
        $pdf->Cell(50, 7, formaterCFA($c), 1);
        $pdf->Cell(50, 7, formaterCFA($m), 1);
        $pdf->Cell(50, 7, formaterCFA($total_mois), 1);
        $pdf->Ln();
    }
    
    $pdf->Output('I', 'rapport_couts_globaux_' . $annee . '.pdf');
    
} catch (Exception $e) {
    die('Erreur lors de la génération du rapport: ' . $e->getMessage());
}
?>