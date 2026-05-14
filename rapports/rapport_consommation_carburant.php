<?php
/**
 * Rapport de consommation carburant PDF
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
        
        $sql = "SELECT cp.*, c.nom, c.prenom 
                FROM carburant_pleins cp
                LEFT JOIN conducteurs c ON cp.conducteur_id = c.id
                WHERE cp.vehicule_id = :vehicule_id 
                AND cp.date_plein BETWEEN :debut AND :fin
                AND cp.consommation_calculee IS NOT NULL
                ORDER BY cp.date_plein ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':vehicule_id' => $vehicule_id,
            ':debut' => $date_debut,
            ':fin' => $date_fin
        ]);
        $pleins = $stmt->fetchAll();
        
        $total_litres = 0;
        $total_montant = 0;
        $total_conso = 0;
        $nb_conso = 0;
        foreach ($pleins as $plein) {
            $total_litres += $plein['quantite_litres'];
            $total_montant += $plein['montant'];
            if ($plein['consommation_calculee']) {
                $total_conso += $plein['consommation_calculee'];
                $nb_conso++;
            }
        }
        $moyenne_conso = $nb_conso > 0 ? $total_conso / $nb_conso : 0;
        
        $pdf = new GenerateurPDF('P', 'mm', 'A4');
        $pdf->setSousTitre("Rapport consommation - " . $vehicule['immatriculation']);
        $pdf->AliasNbPages();
        $pdf->AddPage();
        
        $pdf->SetFont('Arial', 'B', 14);
        $pdf->Cell(0, 10, "Rapport de consommation carburant", 0, 1, 'C');
        $pdf->Ln(5);
        
        $pdf->SetFont('Arial', '', 11);
        $pdf->Cell(0, 8, "Véhicule: " . $vehicule['marque'] . ' ' . $vehicule['modele'] . ' (' . $vehicule['immatriculation'] . ')', 0, 1);
        $pdf->Cell(0, 8, "Période: " . formaterDate($date_debut) . " au " . formaterDate($date_fin), 0, 1);
        $pdf->Ln(10);
        
        $pdf->SetFont('Arial', 'B', 12);
        $pdf->Cell(0, 10, "Résumé", 0, 1, 'L');
        $pdf->Ln(5);
        
        $pdf->SetFont('Arial', '', 11);
        $pdf->Cell(80, 8, "Nombre de pleins:", 0, 0);
        $pdf->Cell(0, 8, count($pleins), 0, 1);
        $pdf->Cell(80, 8, "Total carburant:", 0, 0);
        $pdf->Cell(0, 8, number_format($total_litres, 2, ',', ' ') . " litres", 0, 1);
        $pdf->Cell(80, 8, "Dépense totale:", 0, 0);
        $pdf->Cell(0, 8, formaterCFA($total_montant), 0, 1);
        $pdf->Cell(80, 8, "Consommation moyenne:", 0, 0);
        $pdf->Cell(0, 8, number_format($moyenne_conso, 2, ',', ' ') . " L/100km", 0, 1);
        $pdf->Ln(10);
        
        if (!empty($pleins)) {
            $pdf->SetFont('Arial', 'B', 10);
            $pdf->Cell(25, 8, "Date", 1);
            $pdf->Cell(50, 8, "Conducteur", 1);
            $pdf->Cell(30, 8, "Qté (L)", 1);
            $pdf->Cell(40, 8, "Montant", 1);
            $pdf->Cell(30, 8, "Km", 1);
            $pdf->Cell(30, 8, "Conso", 1);
            $pdf->Ln();
            
            $pdf->SetFont('Arial', '', 9);
            foreach ($pleins as $plein) {
                $pdf->Cell(25, 7, formaterDate($plein['date_plein']), 1);
                $pdf->Cell(50, 7, $plein['prenom'] . ' ' . $plein['nom'], 1);
                $pdf->Cell(30, 7, number_format($plein['quantite_litres'], 2, ',', ' '), 1);
                $pdf->Cell(40, 7, number_format($plein['montant'], 0, ',', ' '), 1);
                $pdf->Cell(30, 7, number_format($plein['kilometrage'], 0, ',', ' '), 1);
                $pdf->Cell(30, 7, $plein['consommation_calculee'] ? number_format($plein['consommation_calculee'], 2, ',', ' ') : '-', 1);
                $pdf->Ln();
            }
        } else {
            $pdf->SetFont('Arial', 'I', 11);
            $pdf->Cell(0, 10, "Aucune donnée de consommation sur cette période.", 0, 1, 'C');
        }
        
        $pdf->Output('I', 'rapport_conso_' . $vehicule['immatriculation'] . '_' . date('Y-m') . '.pdf');
    } else {
        die('Véhicule non spécifié.');
    }
    
} catch (Exception $e) {
    die('Erreur lors de la génération du rapport: ' . $e->getMessage());
}
?>