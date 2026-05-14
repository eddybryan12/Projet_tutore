<?php
/**
 * Sauvegarde automatique quotidienne de la base de données
 */

require_once __DIR__ . '/../configuration/base_donnees.php';
require_once __DIR__ . '/../configuration/constantes.php';

class SauvegardeBDD
{
    private $pdo;
    private $dossierSauvegarde;
    private $nomBase;
    private $utilisateur;
    private $motPasse;
    
    /**
     * Constructeur
     */
    public function __construct()
    {
        $this->pdo = $GLOBALS['pdo'];
        $this->dossierSauvegarde = __DIR__ . '/../logs_systeme/sauvegardes_bdd/';
        $this->nomBase = DB_NAME;
        $this->utilisateur = DB_USER;
        $this->motPasse = DB_PASS;
        
        // Créer le dossier s'il n'existe pas
        if (!is_dir($this->dossierSauvegarde)) {
            mkdir($this->dossierSauvegarde, 0755, true);
        }
    }
    
    /**
     * Effectue une sauvegarde complète
     */
    public function effectuerSauvegarde()
    {
        $nomFichier = 'sauvegarde_' . date('Y-m-d_H-i-s') . '.sql';
        $cheminComplet = $this->dossierSauvegarde . $nomFichier;
        
        try {
            // Récupérer toutes les tables
            $tables = $this->getTables();
            
            // Créer le fichier SQL
            $sql = "-- Sauvegarde de la base de données " . $this->nomBase . "\n";
            $sql .= "-- Date: " . date('Y-m-d H:i:s') . "\n";
            $sql .= "-- --------------------------------------------------------\n\n";
            
            // Structure de chaque table
            foreach ($tables as $table) {
                $sql .= $this->getStructureTable($table);
                $sql .= $this->getDonneesTable($table);
            }
            
            // Écrire dans le fichier
            file_put_contents($cheminComplet, $sql);
            
            // Compresser le fichier
            $this->compresserFichier($cheminComplet);
            
            // Supprimer les sauvegardes anciennes (plus de 30 jours)
            $this->nettoyerAnciennesSauvegardes();
            
            // Journaliser la sauvegarde
            $this->journaliserSauvegarde($nomFichier, true);
            
            return ['success' => true, 'fichier' => $nomFichier];
            
        } catch (Exception $e) {
            $this->journaliserSauvegarde($nomFichier, false, $e->getMessage());
            return ['success' => false, 'erreur' => $e->getMessage()];
        }
    }
    
    /**
     * Récupère la liste des tables
     */
    private function getTables()
    {
        $stmt = $this->pdo->query("SHOW TABLES");
        $tables = [];
        while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
            $tables[] = $row[0];
        }
        return $tables;
    }
    
    /**
     * Récupère la structure d'une table
     */
    private function getStructureTable($table)
    {
        $sql = "-- Structure de la table `{$table}`\n";
        $sql .= "DROP TABLE IF EXISTS `{$table}`;\n";
        
        $stmt = $this->pdo->query("SHOW CREATE TABLE `{$table}`");
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $sql .= $row['Create Table'] . ";\n\n";
        
        return $sql;
    }
    
    /**
     * Récupère les données d'une table
     */
    private function getDonneesTable($table)
    {
        $sql = "-- Données de la table `{$table}`\n";
        $sql .= "INSERT INTO `{$table}` VALUES ";
        
        $stmt = $this->pdo->query("SELECT * FROM `{$table}`");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($rows)) {
            return "-- Aucune donnée dans cette table\n\n";
        }
        
        $valeurs = [];
        foreach ($rows as $row) {
            $valeursLigne = [];
            foreach ($row as $valeur) {
                if ($valeur === null) {
                    $valeursLigne[] = 'NULL';
                } else {
                    $valeursLigne[] = $this->pdo->quote($valeur);
                }
            }
            $valeurs[] = '(' . implode(', ', $valeursLigne) . ')';
        }
        
        $sql .= implode(",\n", $valeurs) . ";\n\n";
        
        return $sql;
    }
    
    /**
     * Compresse le fichier SQL en GZIP
     */
    private function compresserFichier($cheminFichier)
    {
        if (file_exists($cheminFichier)) {
            $contenu = file_get_contents($cheminFichier);
            $cheminGzip = $cheminFichier . '.gz';
            $fichierGzip = gzopen($cheminGzip, 'wb9');
            gzwrite($fichierGzip, $contenu);
            gzclose($fichierGzip);
            unlink($cheminFichier); // Supprimer le fichier non compressé
        }
    }
    
    /**
     * Nettoie les sauvegardes de plus de 30 jours
     */
    private function nettoyerAnciennesSauvegardes()
    {
        $fichiers = glob($this->dossierSauvegarde . '*.gz');
        $dateLimite = strtotime('-30 days');
        
        foreach ($fichiers as $fichier) {
            if (filemtime($fichier) < $dateLimite) {
                unlink($fichier);
            }
        }
    }
    
    /**
     * Journalise la sauvegarde
     */
    private function journaliserSauvegarde($fichier, $succes, $erreur = null)
    {
        $logFile = $this->dossierSauvegarde . 'sauvegarde.log';
        $logMessage = date('Y-m-d H:i:s') . " - ";
        
        if ($succes) {
            $logMessage .= "SUCCÈS: Sauvegarde {$fichier} créée\n";
        } else {
            $logMessage .= "ERREUR: {$erreur}\n";
        }
        
        file_put_contents($logFile, $logMessage, FILE_APPEND);
    }
    
    /**
     * Restaure une sauvegarde
     */
    public function restaurerSauvegarde($nomFichier)
    {
        $cheminFichier = $this->dossierSauvegarde . $nomFichier;
        
        if (!file_exists($cheminFichier)) {
            return ['success' => false, 'erreur' => 'Fichier de sauvegarde introuvable'];
        }
        
        try {
            // Décompresser le fichier
            if (pathinfo($cheminFichier, PATHINFO_EXTENSION) == 'gz') {
                $contenu = gzfile($cheminFichier);
                $sql = implode('', $contenu);
            } else {
                $sql = file_get_contents($cheminFichier);
            }
            
            // Exécuter les requêtes SQL
            $this->pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
            
            foreach (explode(";\n", $sql) as $requete) {
                $requete = trim($requete);
                if (!empty($requete)) {
                    $this->pdo->exec($requete);
                }
            }
            
            $this->pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
            
            $this->journaliserSauvegarde($nomFichier, true, null);
            return ['success' => true];
            
        } catch (Exception $e) {
            $this->journaliserSauvegarde($nomFichier, false, $e->getMessage());
            return ['success' => false, 'erreur' => $e->getMessage()];
        }
    }
    
    /**
     * Liste les sauvegardes disponibles
     */
    public function listerSauvegardes()
    {
        $fichiers = glob($this->dossierSauvegarde . '*.gz');
        $sauvegardes = [];
        
        foreach ($fichiers as $fichier) {
            $sauvegardes[] = [
                'nom' => basename($fichier),
                'taille' => filesize($fichier),
                'date' => date('Y-m-d H:i:s', filemtime($fichier))
            ];
        }
        
        // Trier par date décroissante
        usort($sauvegardes, function($a, $b) {
            return strtotime($b['date']) - strtotime($a['date']);
        });
        
        return $sauvegardes;
    }
}

// Exécution automatique si appelé directement (pour CRON)
if (php_sapi_name() === 'cli') {
    $sauvegarde = new SauvegardeBDD();
    $resultat = $sauvegarde->effectuerSauvegarde();
    
    if ($resultat['success']) {
        echo "Sauvegarde effectuée avec succès: " . $resultat['fichier'] . "\n";
    } else {
        echo "Erreur lors de la sauvegarde: " . $resultat['erreur'] . "\n";
    }
}
?>