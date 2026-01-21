<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/PHPMailer/src/Exception.php';
require __DIR__ . '/PHPMailer/src/PHPMailer.php';
require __DIR__ . '/PHPMailer/src/SMTP.php';

function sendOTP($to, $otp) {
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'kanastore32@gmail.com';
        $mail->Password   = 'kiht xfeg dphk lzsy'; // app password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom('kanastore32@gmail.com', 'KanaStore');
        $mail->addAddress($to);

        $mail->isHTML(true);
        $mail->Subject = 'Kode OTP Reset Password';
        $mail->Body = "
            <h3>Reset Password</h3>
            <p>Kode OTP kamu:</p>
            <h1 style='letter-spacing:3px;'>$otp</h1>
            <p>Berlaku 10 menit.</p>
        ";

        return $mail->send();

    } catch (Exception $e) {
        error_log('Mailer Error: ' . $mail->ErrorInfo);
        return false;
    }
}
