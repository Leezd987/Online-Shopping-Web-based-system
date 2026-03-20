<?php
// member/cart/clear.php  — AJAX endpoint (POST only)
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/cart_helper.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in.']);
    exit();
}

cartClear($pdo, (int) $_SESSION['user_id']);
echo json_encode(['success' => true]);
exit();