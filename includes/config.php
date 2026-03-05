<?php
// Database configuration - SAME FOR EVERYONE more
define('DB_HOST', 'localhost');
define('DB_NAME', 'online-shop');
define('DB_USER', 'root');
define('DB_PASS', ''); // Blank password - everyone agrees!

// Base URL - SAME FOR EVERYONE
define('BASE_URL', 'http://localhost/online-shop');

// Session start
session_start();

// PDO connection
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}
?>