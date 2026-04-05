<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Make sure BASE_URL is defined (if not ,define it)
if(!defined ('BASE_URL')){
    define('BASE_URL','');
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    global $pdo;

    // Check if session exists
    if(isset($_SESSION['user_id'])){
        return true;
    }
}

    // Check if remember me cookie exists
    if (isset($_COOKIE['remember_token'])) {
        $token = $_COOKIE['remember_token'];
        
        // Find user with this remember token
        $stmt = $pdo->prepare("SELECT * FROM user WHERE remember_token = ?");
        $stmt->execute([$token]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Restore session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['full_name'] = $user['full_name'];
            return true;
        }
    }
    // <=== END OF ADDED BLOCK
    
    return false;

/**
 * Check if user is admin
 */
function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

/**
 * Check if user is member (logged in but not admin)
 */
function isMember() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'member';
}

/**
 * Require user to be logged in - redirect if not
 */
function requireLogin() {
    if (!isLoggedIn()) {
        $_SESSION['error'] = "Please login to access this page";
        header('Location: ' . BASE_URL . '/login.php');
        exit();
    }
}

/**
 * Require admin role - redirect if not admin
 */
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        $_SESSION['error'] = "You don't have permission to access this page";
        header('Location: ' . BASE_URL . '/index.php');
        exit();
    }
}

// Members only — redirects admins away from member pages
function requireMember(): void {
    requireLogin();
    if (isAdmin()) {
        header('Location: ' . BASE_URL . 'admin/products/index.php');
        exit();
    }
}

/**
 * Get current user's data
 */
function getCurrentUser($pdo) {
    if (!isLoggedIn()) {
        return null;
    }
    
    $stmt = $pdo->prepare("SELECT * FROM user WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

/**
 * Redirect if already logged in (for login/register pages)
 */
function redirectIfLoggedIn() {
    if (isLoggedIn()) {
        header('Location: ' . BASE_URL . '/index.php');
        exit();
    }
}
?>