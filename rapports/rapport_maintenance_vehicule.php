<?php
/**
 * Rapport de maintenance par véhicule PDF
 */

require_once __DIR__ . '/../inclusion/controle_acces.php';
$roles_requis = [ROLE_ADMINISTRATEUR, ROLE_GESTIONNAIRE];
require_once __DIR__ . '/../librairies/generateur_pdf.php';

$vehicule_id = isset($_GET['vehicule_id']) ? (int)$_GET['vehicule_id'] : 0;
$date_debut = isset($_GET['date_debut']) ? $_GET['date_debut'] : date('Y-m-01');
$date_fin = isset($_GET['date_fin']) ? $_GET['date_fin'] : date('Y-m-t');

try {
    if ($vehicule_id > 0) {
        $sqlVeh = "SELECT * FROM vehicules WHERE id = :id";
        $stmtVeh = $pdo->prepare($sqlVeh);
        $stmtVeh->execute([':id' => $vehicule_id]);
        $vehicule = $stmtVeh->fetch();
        
        if (!$vehicule) {
            die('Véhicule introuvable.');
        }
        
        $sql = "SELECT * FROM maintenances 
                WHERE vehicule_id = :vehicule_id 
                AND date_maintenance BETWEEN :debut AND :fin
                ORDER BY date_maintenance DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':vehicule_id' => $vehicule_id,
            ':debut' => $date_debut,
            ':fin' => $date_fin
        ]);
        $maintenances = $stmt->fetchAll();
        
        $total_cout = 0;
        $nb_preventive = 0;
        $nb_curative = 0;
        foreach ($maintenances as $maint) {
            $total_cout += $maint['cout'];
            if ($maint['type'] == 'preventive') {
                $nb_preventive++;
            } else {
                $nb_curative++;
            }
        }
        
        $pdf = new GenerateurPDF('P', 'mm', 'A4');
        $pdf->setSousTitre("Rapport maintenance - " . $vehicule['immatriculation']);
        $pdf->AliasNbPages();
        $pdf->AddPage();
        
        $pdf->SetFont('Arial', 'B', 14);
        $pdf->Cell(0, 10, "Rapport de maintenance", 0, 1, 'C');
        $pdf->Ln(5);
        
        $pdf->SetFont('Arial', '', 11);
        $pdf->Cell(0, 8, "Véhicule: " . $vehicule['marque'] . ' ' . $vehicule['modele'] . ' (' . $vehicule['immatriculation'] . ')', 0, 1);
        $pdf->Cell(0, 8, "Période: " . formaterDate($date_debut) . " au " . formaterDate($date_fin), 0, 1);
        $pdf->Ln(10);
        
        $pdf->SetFont('Arial', 'B', 12);
        $pdf->Cell(0, 10, "Résumé", 0, 1, 'L');
        $pdf->Ln(5);
        
        $pdf->SetFont('Arial', '', 11);
        $pdf->Cell(80, 8, "Nombre total de maintenances:", 0, 0);
        $pdf->Cell(0, 8, count($maintenances), 0, 1);
        $pdf->Cell(80, 8, "Maintenances préventives:", 0, 0);
        $pdf->Cell(0, 8, $nb_preventive, 0, 1);
        $pdf->Cell(80, 8, "Maintenances curatives:", 0, 0);
        $pdf->Cell(0, 8, $nb_curative, 0, 1);
        $pdf->Cell(80, 8, "Coût total:", 0, 0);
        $pdf->Cell(0, 8, formaterCFA($total_cout), 0, 1);
        $pdf->Ln(10);
        
        if (!empty($maintenances)) {
            $pdf->SetFont('Arial', 'B', 10);
            $pdf->Cell(25, 8, "Date", 1);
            $pdf->Cell(35, 8, "Type", 1);
            $pdf->Cell(50, 8, "Titre", 1);
            $pdf->Cell(30, 8, "Km", 1);
            $pdf->Cell(40, 8, "Coût", 1);
            $pdf->Ln();
            
            $pdf->SetFont('Arial', '', 9);
            foreach ($maintenances as $maint) {
                $pdf->Cell(25, 7, formaterDate($maint['date_maintenance']), 1);
                $pdf->Cell(35, 7, $maint['type'], 1);
                $pdf->Cell(50, 7, $maint['titre'], 1);
                $pdf->Cell(30, 7, number_format($maint['kilometrage'], 0, ',', ' '), 1);
                $pdf->Cell(40, 7, number_format($maint['cout'], 0, ',', ' '), 1);
                $pdf->Ln();
            }
        } else {
            $pdf->SetFont('Arial', 'I', 11);
            $pdf->Cell(0, 10, "Aucune maintenance sur cette période.", 0, 1, 'C');
        }
        
        $pdf->Output('I', 'rapport_maintenance_' . $vehicule['immatriculation'] . '_' . date('Y-m') . '.pdf');
    } else {
        die('Véhicule non spécifié.');
    }
    
} catch (Exception $e) {
    die('Erreur lors de la génération du rapport: ' . $e->getMessage());
}
?>