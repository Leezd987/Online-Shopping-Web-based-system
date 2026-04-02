<?php
// member/cart/add.php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/cart_helper.php';

$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
          strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

function jsonOut(bool $ok, string $msg, array $extra = []): never {
    header('Content-Type: application/json');
    http_response_code($ok ? 200 : 400);
    echo json_encode(array_merge(['success' => $ok, 'message' => $msg], $extra));
    exit();
}

if (!isLoggedIn()) {
    if ($isAjax) jsonOut(false, 'Please login to add items to your cart.', ['redirect' => '../../login.php']);
    $_SESSION['error'] = "Please login to add items to your cart.";
    header('Location: ../../login.php');
    exit();
}

$userId    = (int) $_SESSION['user_id'];
$productId = (int) ($_POST['product_id'] ?? $_GET['id'] ?? 0);
$quantity  = max(1, (int) ($_POST['quantity'] ?? 1));

if (!$productId) {
    if ($isAjax) jsonOut(false, 'No product specified.');
    $_SESSION['error'] = "No product specified.";
    header('Location: ../../products.php');
    exit();
}

$stmt = $pdo->prepare("SELECT id, name, stock_quantity FROM product WHERE id = ?");
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    if ($isAjax) jsonOut(false, 'Product not found.');
    $_SESSION['error'] = "Product not found.";
    header('Location: ../../products.php');
    exit();
}

if ($product['stock_quantity'] < 1) {
    if ($isAjax) jsonOut(false, "Sorry, \"{$product['name']}\" is out of stock.");
    $_SESSION['error'] = "Sorry, \"{$product['name']}\" is out of stock.";
    header('Location: ../../product-detail.php?id=' . $productId);
    exit();
}

$stmt = $pdo->prepare("SELECT quantity FROM cart WHERE user_id = ? AND product_id = ?");
$stmt->execute([$userId, $productId]);
$existing = (int) ($stmt->fetchColumn() ?: 0);

$maxAddable = $product['stock_quantity'] - $existing;

if ($maxAddable <= 0) {
    if ($isAjax) jsonOut(false, 'You already have the maximum available stock in your cart.');
    $_SESSION['error'] = "You already have the maximum available stock in your cart.";
    header('Location: ../../product-detail.php?id=' . $productId);
    exit();
}

$info = null;
if ($quantity > $maxAddable) {
    $quantity = $maxAddable;
    $info = "Quantity adjusted to the maximum available stock.";
    if (!$isAjax) $_SESSION['info'] = $info;
}

cartAdd($pdo, $userId, $productId, $quantity);

$countStmt = $pdo->prepare("SELECT COALESCE(SUM(quantity), 0) FROM cart WHERE user_id = ?");
$countStmt->execute([$userId]);
$cartCount = (int) $countStmt->fetchColumn();

if ($isAjax) {
    jsonOut(true, "\"{$product['name']}\" added to your cart!", [
        'cart_count' => $cartCount,
        'info'       => $info,
    ]);
}

$_SESSION['success'] = "\"{$product['name']}\" added to your cart!";
$referer = $_SERVER['HTTP_REFERER'] ?? '../../product-detail.php?id=' . $productId;
header('Location: ' . $referer);
exit();