<?php
// logout.php
require_once 'includes/config.php';

// Destroy all session data
session_destroy();

session_start();
$_SESSION['info'] = "You have been successfully logged out.";

// Redirect to login page
header('Location: login.php');
exit();
?>