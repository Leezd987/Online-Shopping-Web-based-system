<?php
// member/cart/remove.php  — AJAX endpoint (POST only)
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/cart_helper.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in.']);
    exit();
}

$cartId = (int) ($_POST['cart_id'] ?? 0);
if (!$cartId) {
    echo json_encode(['success' => false, 'message' => 'Invalid cart item.']);
    exit();
}

cartRemove($pdo, $cartId, (int) $_SESSION['user_id']);
echo json_encode(['success' => true]);
exit();