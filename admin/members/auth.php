<?php

session_start();

function authAdmin() {
    if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin'){
        header('Location: ../login.php');
        exit();
    }
}

?>