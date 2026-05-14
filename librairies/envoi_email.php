<?php
/**
 * Envoi d'emails avec PHPMailer
 * Configuration pour IUC AUTO
 * Email: kentieddybryan@gmail.com
 */

require_once __DIR__ . '/../configuration/constantes.php';

// Vérifier si PHPMailer est installé
$phpmailer_path = __DIR__ . '/phpmailer/src/PHPMailer.php';

if (file_exists($phpmailer_path)) {
    require_once __DIR__ . '/phpmailer/src/PHPMailer.php';
    require_once __DIR__ . '/phpmailer/src/SMTP.php';
    require_once __DIR__ . '/phpmailer/src/Exception.php';
    
    class EnvoiEmail
    {
        private $mail;
        
        public function __construct()
        {
            // Créer une instance de PHPMailer
            $this->mail = new PHPMailer\PHPMailer\PHPMailer(true);
            
            // Configuration SMTP pour Gmail
            $this->mail->isSMTP();
            $this->mail->Host = 'smtp.gmail.com';
            $this->mail->SMTPAuth = true;
            $this->mail->Username = 'kentieddybryan@gmail.com';
            $this->mail->Password = 'yval cjxi yudv jxmo';  // Mot de passe d'application
            $this->mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $this->mail->Port = 587;
            
            // Configuration de l'expéditeur
            $this->mail->setFrom('kentieddybryan@gmail.com', NOM_APPLICATION);
            $this->mail->isHTML(true);
            $this->mail->CharSet = 'UTF-8';
        }
        
        /**
         * Envoie un email simple
         */
        public function envoyerEmail($destinataire, $sujet, $corps, $nomDestinataire = '')
        {
            try {
                $this->mail->clearAddresses();
                $this->mail->addAddress($destinataire, $nomDestinataire);
                $this->mail->Subject = $sujet;
                $this->mail->Body = $corps;
                $this->mail->AltBody = strip_tags($corps);
                
                return $this->mail->send();
            } catch (Exception $e) {
                error_log("Erreur envoi email: " . $this->mail->ErrorInfo);
                return false;
            }
        }
        
        /**
         * Envoie un email avec pièce jointe
         */
        public function envoyerEmailAvecPieceJointe($destinataire, $sujet, $corps, $cheminPieceJointe, $nomPieceJointe = null)
        {
            try {
                $this->mail->clearAddresses();
                $this->mail->addAddress($destinataire);
                $this->mail->Subject = $sujet;
                $this->mail->Body = $corps;
                $this->mail->AltBody = strip_tags($corps);
                
                if (file_exists($cheminPieceJointe)) {
                    $this->mail->addAttachment($cheminPieceJointe, $nomPieceJointe);
                }
                
                return $this->mail->send();
            } catch (Exception $e) {
                error_log("Erreur envoi email avec piece jointe: " . $this->mail->ErrorInfo);
                return false;
            }
        }
    }
} else {
    // Fallback avec mail() si PHPMailer n'est pas installé
    class EnvoiEmail
    {
        private $from_email = 'kentieddybryan@gmail.com';
        private $from_name = NOM_APPLICATION;
        
        public function __construct()
        {
            // Constructeur vide
        }
        
        public function envoyerEmail($destinataire, $sujet, $corps, $nomDestinataire = '')
        {
            $headers = "MIME-Version: 1.0\r\n";
            $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
            $headers .= "From: " . $this->from_name . " <" . $this->from_email . ">\r\n";
            $headers .= "Reply-To: " . $this->from_email . "\r\n";
            
            $sujet = str_replace(["\r", "\n", "\r\n"], '', $sujet);
            
            return mail($destinataire, $sujet, $corps, $headers);
        }
        
        public function envoyerEmailAvecPieceJointe($destinataire, $sujet, $corps, $cheminPieceJointe, $nomPieceJointe = null)
        {
            return $this->envoyerEmail($destinataire, $sujet, $corps);
        }
    }
}
?>