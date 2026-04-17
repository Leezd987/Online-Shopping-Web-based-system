<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/phpmailer/PHPMailer.php';
require_once __DIR__ . '/phpmailer/SMTP.php';
require_once __DIR__ . '/phpmailer/Exception.php';

function get_mail() {
    $mail = new PHPMailer(true);
    
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'kimhhw12@gmail.com';
    $mail->Password   = 'zgff hygh zbuq mqiq';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;
    
    $mail->setFrom('your_email@gmail.com', 'Online Shop');
    $mail->CharSet = 'UTF-8';
    
    return $mail;
}

function base($path = '') {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $base_url = $protocol . '://' . $host . '/ONLINE-SHOP/';
    return $base_url . ltrim($path, '/');
}

function root($path = '') {
    $root_path = $_SERVER['DOCUMENT_ROOT'] . '/ONLINE-SHOP/';
    return $root_path . ltrim($path, '/');
}
?>