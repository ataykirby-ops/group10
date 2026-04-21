<?php
// Lightweight SMTP / PHPMailer wrapper. Configure SMTP settings here or via environment.

// Default SMTP configuration (update to your SMTP provider)
if (!defined('SMTP_HOST')) define('SMTP_HOST', 'smtp.example.com');
if (!defined('SMTP_PORT')) define('SMTP_PORT', 587);
if (!defined('SMTP_USER')) define('SMTP_USER', 'user@example.com');
if (!defined('SMTP_PASS')) define('SMTP_PASS', 'password');
if (!defined('SMTP_FROM')) define('SMTP_FROM', 'noreply@example.com');
if (!defined('SMTP_FROM_NAME')) define('SMTP_FROM_NAME', 'Cavite Auto Supplies');
if (!defined('SMTP_SECURE')) define('SMTP_SECURE', 'tls');

function send_mail_via_smtp($to, $subject, $htmlBody, $altBody = '')
{
    // Prefer PHPMailer if installed via Composer
    if (class_exists('\PHPMailer\PHPMailer\PHPMailer')) {
        try {
            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            //Server settings
            $mail->isSMTP();
            $mail->Host = SMTP_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = SMTP_USER;
            $mail->Password = SMTP_PASS;
            $mail->SMTPSecure = SMTP_SECURE;
            $mail->Port = SMTP_PORT;

            $mail->setFrom(SMTP_FROM, SMTP_FROM_NAME);
            $mail->addAddress($to);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $htmlBody;
            $mail->AltBody = $altBody ?: strip_tags($htmlBody);

            return $mail->send();
        } catch (Exception $e) {
            return false;
        }
    }

    // Fallback to PHP mail() for development (plain text)
    $headers = 'From: ' . SMTP_FROM . "\r\n" . "MIME-Version: 1.0\r\n" . "Content-type: text/html; charset=iso-8859-1\r\n";
    return @mail($to, $subject, $htmlBody, $headers);
}

?>