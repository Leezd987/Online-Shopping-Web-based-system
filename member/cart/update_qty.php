<?php
// member/cart/update_qty.php  — AJAX endpoint (POST only)
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/cart_helper.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in.']);
    exit();
}

$userId = (int) $_SESSION['user_id'];
$cartId = (int) ($_POST['cart_id']  ?? 0);
$qty    = (int) ($_POST['quantity'] ?? 0);

if (!$cartId) {
    echo json_encode(['success' => false, 'message' => 'Invalid cart item.']);
    exit();
}

// Look up the cart row and its product's stock — guard against tampering
$stmt = $pdo->prepare(
    "SELECT c.id, c.product_id, p.stock_quantity
     FROM cart c
     JOIN product p ON c.product_id = p.id
     WHERE c.id = ? AND c.user_id = ?"
);
$stmt->execute([$cartId, $userId]);
$row = $stmt->fetch();

if (!$row) {
    echo json_encode(['success' => false, 'message' => 'Cart item not found.']);
    exit();
}

if ($qty > $row['stock_quantity']) {
    echo json_encode([
        'success' => false,
        'message' => "Only {$row['stock_quantity']} unit(s) available."
    ]);
    exit();
}

cartSetQty($pdo, $cartId, $userId, $qty);
echo json_encode(['success' => true]);
exit();