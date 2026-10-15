
<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';

function send_email($toEmail, $toName, $subject, $body)
{
    $config = require __DIR__ . '/../config/mail.php';

    $mail = new PHPMailer();

    try {
        $mail->isSMTP();
        $mail->Host = $config['host'];
        $mail->SMTPAuth = true;
        $mail->Username = $config['username'];
        $mail->Password = $config['password'];
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = $config['port'];

        $mail->setFrom(
            $config['from_email'],
            $config['from_name']
        );

        $mail->addAddress($toEmail, $toName);

        $mail->isHTML();
        $mail->Subject = $subject;
        $mail->Body = $body;

        $mail->AltBody = strip_tags($body);

        
        $mail->send();

        return true;

    } catch (Exception $e) {
        error_log('Email sending failed: ' . $mail->ErrorInfo);
        return false;
    }
}
