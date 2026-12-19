<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/mail_config.php';

function kirim_otp($email, $nama, $otp) {
    $m = new PHPMailer(true);
    
    try {
        $m->isSMTP();
        $m->Host = 'smtp.gmail.com';
        $m->SMTPAuth = true;
        $m->Username = MAIL_SENDER;
        $m->Password = MAIL_PASSWORD_APP;
        $m->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $m->Port = 587;
        
        $m->setFrom(MAIL_SENDER, 'Kosan Acumalaka');
        $m->addAddress($email, $nama);
        
        $m->Subject = 'Kode OTP Pendaftaran Kosan Acumalaka';
        $m->Body = "
        <h3>Halo, $nama!</h3>
        <p>Terima kasih telah mendaftar di Kosan Acumalaka.</p>
        <p>Kode OTP kamu adalah:</p>
        <h2 style='font-size: 24px; color: #2c3e50;'>$otp</h2>
        <p>Kode ini berlaku selama <strong>5 menit</strong>.</p>
        <p>Jika kamu tidak mendaftar, abaikan email ini.</p>
        ";
        $m->isHTML(true);
        
        $m->send();
        return true;
    } catch (Exception $e) {
        throw new Exception("Gagal kirim email: " . $m->ErrorInfo);
    }
}