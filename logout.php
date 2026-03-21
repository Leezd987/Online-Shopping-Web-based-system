<?php
// logout.php
require_once 'includes/config.php';

// Start session to access user data
session_start();

// Clear remember me cookie 
if(isset($_COOKIE['remember_token'])){
    setcookie('remember_token','',time() - 3600 , '/');

    //Clear token from database 
    if(isset($_SESSION['user_id'])){
        $stmt = $pdo->prepare ("UPDATE user SET remember_token = NULL WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
    }
}

// Destroy all session data
session_destroy();

// Start new session for logout message
session_start();
$_SESSION['info'] = "You have been successfully logged out.";

// Redirect to login page
header('Location: login.php');
exit();
?>