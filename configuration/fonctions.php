<?php
/**
 * Fonctions utilitaires globales
 */

/**
 * Nettoie une chaîne de caractères pour éviter les injections XSS
 */
function nettoyerString($input) {
    if ($input === null) return '';
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Valide une adresse email
 */
function validerEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Formate un nombre en devise CFA
 */
function formaterCFA($montant) {
    if ($montant === null) $montant = 0;
    return number_format($montant, 0, ',', ' ') . ' FCFA';
}

/**
 * Formate une date au format français
 */
function formaterDate($date, $avecHeure = false) {
    if (!$date || $date === '0000-00-00') return '';
    $timestamp = strtotime($date);
    if ($avecHeure) {
        return date('d/m/Y H:i', $timestamp);
    }
    return date('d/m/Y', $timestamp);
}

/**
 * Journalise une action système
 */
function journaliserAction($utilisateur_id, $action, $table_concernee = null, $enregistrement_id = null, $ancienne_valeur = null, $nouvelle_valeur = null) {
    global $pdo;
    
    if (!isset($pdo)) return;
    
    try {
        $sql = "INSERT INTO logs_systeme (utilisateur_id, action, table_concernee, enregistrement_id, ancienne_valeur, nouvelle_valeur, ip_adresse) 
                VALUES (:utilisateur_id, :action, :table_concernee, :enregistrement_id, :ancienne_valeur, :nouvelle_valeur, :ip_adresse)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':utilisateur_id' => $utilisateur_id,
            ':action' => $action,
            ':table_concernee' => $table_concernee,
            ':enregistrement_id' => $enregistrement_id,
            ':ancienne_valeur' => $ancienne_valeur ? json_encode($ancienne_valeur) : null,
            ':nouvelle_valeur' => $nouvelle_valeur ? json_encode($nouvelle_valeur) : null,
            ':ip_adresse' => $_SERVER['REMOTE_ADDR'] ?? null
        ]);
    } catch (Exception $e) {
        // Silently fail if log fails
    }
}

/**
 * Génère un slug à partir d'une chaîne
 */
function genererSlug($string) {
    if (!$string) return '';
    $string = strtolower(trim($string));
    $string = preg_replace('/[^a-z0-9-]/', '-', $string);
    $string = preg_replace('/-+/', '-', $string);
    return trim($string, '-');
}

/**
 * Télécharge un fichier
 */
function telechargerFichier($fichier, $dossierDestination, $extensionsAutorisees = ['jpg', 'jpeg', 'png', 'pdf']) {
    if (!isset($fichier) || $fichier['error'] !== UPLOAD_ERR_OK) {
        return ['succes' => false, 'message' => 'Aucun fichier téléchargé ou erreur lors du téléchargement'];
    }
    
    $nomFichier = basename($fichier['name']);
    $extension = strtolower(pathinfo($nomFichier, PATHINFO_EXTENSION));
    
    if (!in_array($extension, $extensionsAutorisees)) {
        return ['succes' => false, 'message' => 'Extension non autorisée. Formats acceptés: ' . implode(', ', $extensionsAutorisees)];
    }
    
    if ($fichier['error'] !== UPLOAD_ERR_OK) {
        return ['succes' => false, 'message' => 'Erreur lors du téléchargement: code ' . $fichier['error']];
    }
    
    if ($fichier['size'] > 5242880) { // 5MB
        return ['succes' => false, 'message' => 'Fichier trop volumineux (max 5MB)'];
    }
    
    // Créer le dossier s'il n'existe pas
    if (!is_dir($dossierDestination)) {
        mkdir($dossierDestination, 0755, true);
    }
    
    $nomUnique = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9.-]/', '', $nomFichier);
    $cheminDestination = $dossierDestination . $nomUnique;
    
    if (move_uploaded_file($fichier['tmp_name'], $cheminDestination)) {
        return ['succes' => true, 'message' => 'Fichier téléchargé avec succès', 'nom_fichier' => $nomUnique];
    }
    
    return ['succes' => false, 'message' => 'Erreur lors du déplacement du fichier'];
}

/**
 * Vérifie si une date est valide
 */
function validerDate($date, $format = 'Y-m-d') {
    if (!$date) return false;
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}

/**
 * Calcule la différence entre deux dates en jours
 */
function differenceJours($date_debut, $date_fin) {
    if (!$date_debut || !$date_fin) return 0;
    $debut = new DateTime($date_debut);
    $fin = new DateTime($date_fin);
    $interval = $debut->diff($fin);
    return $interval->days;
}

/**
 * Génère un mot de passe aléatoire
 */
function genererMotDePasse($longueur = 12) {
    $caracteres = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ!@#$%';
    return substr(str_shuffle($caracteres), 0, $longueur);
}
?>