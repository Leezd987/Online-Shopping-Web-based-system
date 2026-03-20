<?php
// member/cart/add.php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/cart_helper.php';

if (!isLoggedIn()) {
    $_SESSION['error'] = "Please login to add items to your cart.";
    header('Location: ../../login.php');
    exit();
}

$userId    = (int) $_SESSION['user_id'];
$productId = (int) ($_POST['product_id'] ?? $_GET['id'] ?? 0);
$quantity  = max(1, (int) ($_POST['quantity'] ?? 1));

if (!$productId) {
    $_SESSION['error'] = "No product specified.";
    header('Location: ../../products.php');
    exit();
}

// Verify product exists
$stmt = $pdo->prepare("SELECT id, name, stock_quantity FROM product WHERE id = ?");
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    $_SESSION['error'] = "Product not found.";
    header('Location: ../../products.php');
    exit();
}

if ($product['stock_quantity'] < 1) {
    $_SESSION['error'] = "Sorry, \"{$product['name']}\" is out of stock.";
    header('Location: ../../product-detail.php?id=' . $productId);
    exit();
}

// Check how much the user already has in the cart for this product
$stmt = $pdo->prepare(
    "SELECT quantity FROM cart WHERE user_id = ? AND product_id = ?"
);
$stmt->execute([$userId, $productId]);
$existing = (int) ($stmt->fetchColumn() ?: 0);

$maxAddable = $product['stock_quantity'] - $existing;

if ($maxAddable <= 0) {
    $_SESSION['error'] = "You already have the maximum available stock in your cart.";
    header('Location: ../../product-detail.php?id=' . $productId);
    exit();
}

// Cap the requested quantity to what's still addable
if ($quantity > $maxAddable) {
    $quantity = $maxAddable;
    $_SESSION['info'] = "Quantity adjusted to the maximum available stock.";
}

cartAdd($pdo, $userId, $productId, $quantity);
$_SESSION['success'] = "\"{$product['name']}\" added to your cart!";

// Redirect back to wherever the user came from
$referer = $_SERVER['HTTP_REFERER'] ?? '../../product-detail.php?id=' . $productId;
header('Location: ' . $referer);
exit();