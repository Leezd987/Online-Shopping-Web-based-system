<?php
// includes/config.php

define('DB_HOST',    'localhost');
define('DB_NAME',    'online-shop');
define('DB_USER',    'root');
define('DB_PASS',    '');
define('DB_CHARSET', 'utf8mb4');


define('BASE_URL', 'http://localhost/online-shop/');

define('UPLOAD_PATH_PROFILES', __DIR__ . '/../assets/uploads/profiles/');
define('UPLOAD_PATH_PRODUCTS', __DIR__ . '/../assets/uploads/products/');
define('MAX_FILE_SIZE',         2 * 1024 * 1024); // 2 MB
define('ALLOWED_IMAGE_TYPES',  ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);

date_default_timezone_set('Asia/Kuala_Lumpur');

// Paypal configuration (Sandbox Mode)
define('PAYPAL_CLIENT_ID', 'AYTKJ-NYtDKsPfAAyAzBYyOtO4s71ZcQBNZoImBewdgmEv5JvPZ2mbkfaHMMSeUCGRshcbXnWuykYYXE');
define('PAYPAL_SECRET', 'EP-Eafd0kb7c0h-CVqNeoR6MItTDtMmvk-BKaCXIux5ztfIVK701ywo_T0YJ_mV3zMaav-zzSEAeVsbv');
define('PAYPAL_MODE', 'sandbox');
define('PAYPAL_CURRENCY', 'MYR');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
require_once __DIR__ . '/base.php';
?>