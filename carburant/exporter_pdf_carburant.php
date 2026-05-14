<?php
/**
 * Export PDF des données carburant - Version FPDF
 */

// Inclure les fichiers nécessaires
require_once __DIR__ . '/../configuration/session.php';
require_once __DIR__ . '/../configuration/base_donnees.php';
require_once __DIR__ . '/../configuration/constantes.php';
require_once __DIR__ . '/../configuration/fonctions.php';

// Vérifier l'accès
if (!estConnecte()) {
    header('Location: ' . URL_BASE . 'authentification/connexion.php');
    exit();
}

// Vérifier si FPDF est installé
$fpdf_path = __DIR__ . '/../librairies/fpdf/fpdf.php';
if (!file_exists($fpdf_path)) {
    die("FPDF n'est pas installé. Veuillez télécharger FPDF depuis http://www.fpdf.org/ et l'installer dans librairies/fpdf/");
}

require_once $fpdf_path;

// Paramètres
$type = isset($_GET['type']) ? $_GET['type'] : 'global';
$vehicule_id = isset($_GET['vehicule_id']) ? (int)$_GET['vehicule_id'] : 0;
$date_debut = isset($_GET['date_debut']) ? $_GET['date_debut'] : date('Y-m-01');
$date_fin = isset($_GET['date_fin']) ? $_GET['date_fin'] : date('Y-m-t');

class PDF extends FPDF
{
    function Header()
    {
        $this->SetFont('Arial', 'B', 14);
        $this->Cell(0, 10, NOM_APPLICATION, 0, 1, 'C');
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(0, 8, 'Rapport de consommation carburant', 0, 1, 'C');
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 6, 'Periode: ' . $this->getPeriode(), 0, 1, 'C');
        $this->Cell(0, 6, 'Genere le: ' . date('d/m/Y H:i:s'), 0, 1, 'C');
        $this->Ln(5);
        $this->Line(10, $this->GetY(), 200, $this->GetY());
        $this->Ln(5);
    }
    
    function setPeriode($debut, $fin)
    {
        $this->periode_debut = $debut;
        $this->periode_fin = $fin;
    }
    
    function getPeriode()
    {
        return date('d/m/Y', strtotime($this->periode_debut)) . ' au ' . date('d/m/Y', strtotime($this->periode_fin));
    }
    
    function Footer()
    {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 10, 'Page ' . $this->PageNo() . ' / {nb}', 0, 0, 'C');
        $this->Cell(0, 10, date('d/m/Y H:i:s'), 0, 0, 'R');
    }
    
    function EnteteTableau()
    {
        $this->SetFont('Arial', 'B', 9);
        $this->Cell(25, 8, 'Date', 1);
        $this->Cell(30, 8, 'Vehicule', 1);
        $this->Cell(40, 8, 'Conducteur', 1);
        $this->Cell(25, 8, 'Qte (L)', 1);
        $this->Cell(35, 8, 'Montant (FCFA)', 1);
        $this->Cell(30, 8, 'Km', 1);
        $this->Cell(25, 8, 'Conso', 1);
        $this->Cell(40, 8, 'Station', 1);
        $this->Ln();
    }
}

try {
    // Construction de la requête
    $sql = "SELECT cp.*, v.immatriculation, v.marque, v.modele, c.nom, c.prenom 
            FROM carburant_pleins cp
            LEFT JOIN vehicules v ON cp.vehicule_id = v.id
            LEFT JOIN conducteurs c ON cp.conducteur_id = c.id
            WHERE cp.date_plein BETWEEN :date_debut AND :date_fin";
    $params = [':date_debut' => $date_debut, ':date_fin' => $date_fin];
    
    if ($type == 'vehicule' && $vehicule_id > 0) {
        $sql .= " AND cp.vehicule_id = :vehicule_id";
        $params[':vehicule_id'] = $vehicule_id;
        
        // Récupérer les infos du véhicule
        $sqlVeh = "SELECT immatriculation, marque, modele FROM vehicules WHERE id = :id";
        $stmtVeh = $pdo->prepare($sqlVeh);
        $stmtVeh->execute([':id' => $vehicule_id]);
        $vehiculeInfo = $stmtVeh->fetch();
    }
    
    $sql .= " ORDER BY cp.date_plein DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $pleins = $stmt->fetchAll();
    
    // Calculs des totaux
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
    
    // Créer le PDF
    $pdf = new PDF('L', 'mm', 'A4');
    $pdf->setPeriode($date_debut, $date_fin);
    $pdf->AliasNbPages();
    $pdf->AddPage();
    
    // Informations du filtre
    $pdf->SetFont('Arial', 'B', 11);
    if ($type == 'vehicule' && $vehicule_id > 0 && isset($vehiculeInfo)) {
        $pdf->Cell(0, 8, 'Vehicule: ' . $vehiculeInfo['immatriculation'] . ' - ' . $vehiculeInfo['marque'] . ' ' . $vehiculeInfo['modele'], 0, 1);
    } else {
        $pdf->Cell(0, 8, 'Rapport global - Tous les vehicules', 0, 1);
    }
    $pdf->Ln(5);
    
    // Résumé des statistiques
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->Cell(0, 8, 'RESUME', 0, 1, 'L');
    $pdf->SetFont('Arial', '', 10);
    $pdf->Cell(60, 7, 'Nombre de pleins: ' . count($pleins), 0, 0);
    $pdf->Cell(60, 7, 'Total carburant: ' . number_format($total_litres, 2, ',', ' ') . ' L', 0, 0);
    $pdf->Cell(60, 7, 'Depense totale: ' . number_format($total_montant, 0, ',', ' ') . ' FCFA', 0, 1);
    $pdf->Cell(60, 7, 'Consommation moyenne: ' . number_format($moyenne_conso, 2, ',', ' ') . ' L/100km', 0, 0);
    $pdf->Ln(10);
    
    // Entête du tableau
    $pdf->EnteteTableau();
    
    // Données
    $pdf->SetFont('Arial', '', 8);
    foreach ($pleins as $plein) {
        $pdf->Cell(25, 7, date('d/m/Y', strtotime($plein['date_plein'])), 1);
        $pdf->Cell(30, 7, $plein['immatriculation'], 1);
        $pdf->Cell(40, 7, $plein['prenom'] . ' ' . $plein['nom'], 1);
        $pdf->Cell(25, 7, number_format($plein['quantite_litres'], 2, ',', ' '), 1);
        $pdf->Cell(35, 7, number_format($plein['montant'], 0, ',', ' '), 1);
        $pdf->Cell(30, 7, number_format($plein['kilometrage'], 0, ',', ' '), 1);
        $pdf->Cell(25, 7, $plein['consommation_calculee'] ? number_format($plein['consommation_calculee'], 2, ',', ' ') . ' L' : '-', 1);
        $pdf->Cell(40, 7, $plein['station_service'] ?? '-', 1);
        $pdf->Ln();
    }
    
    // Pied de tableau avec totaux
    $pdf->Ln(5);
    $pdf->SetFont('Arial', 'B', 9);
    $pdf->Cell(95, 7, 'Total carburant: ' . number_format($total_litres, 2, ',', ' ') . ' litres', 0);
    $pdf->Cell(0, 7, 'Coût total: ' . number_format($total_montant, 0, ',', ' ') . ' FCFA', 0, 1);
    
    // Générer le PDF
    $filename = 'rapport_carburant_' . date('Y-m-d') . '.pdf';
    
    if ($type == 'vehicule' && $vehicule_id > 0 && isset($vehiculeInfo)) {
        $filename = 'rapport_carburant_' . $vehiculeInfo['immatriculation'] . '_' . date('Y-m-d') . '.pdf';
    }
    
    $pdf->Output('I', $filename);
    
} catch (PDOException $e) {
    die('Erreur SQL: ' . $e->getMessage());
} catch (Exception $e) {
    die('Erreur: ' . $e->getMessage());
}
?>