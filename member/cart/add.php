<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

// Must be logged in
if (!isLoggedIn()) {
    $_SESSION['error'] = "Please login to add items to cart";
    header('Location: ../../login.php');
    exit();
}

// Check if product_id is provided
if (!isset($_POST['product_id']) && !isset($_GET['id'])) {
    $_SESSION['error'] = "No product specified";
    header('Location: ../../products.php');
    exit();
}

// Get product ID (from POST or GET)
$product_id = $_POST['product_id'] ?? $_GET['id'] ?? 0;
$quantity = $_POST['quantity'] ?? 1;

// Validate quantity
if (!is_numeric($quantity) || $quantity < 1) {
    $quantity = 1;
}

try {
    // Check if product exists and has enough stock
    $stmt = $pdo->prepare("SELECT * FROM product WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    
    if (!$product) {
        $_SESSION['error'] = "Product not found";
        header('Location: ../../products.php');
        exit();
    }
    
    if ($product['stock_quantity'] < $quantity) {
        $_SESSION['error'] = "Not enough stock available";
        header('Location: ../../product-detail.php?id=' . $product_id);
        exit();
    }
    
    // Check if product already in cart
    $stmt = $pdo->prepare("SELECT * FROM cart WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$_SESSION['user_id'], $product_id]);
    $cart_item = $stmt->fetch();
    
    if ($cart_item) {
        // Update quantity
        $new_quantity = $cart_item['quantity'] + $quantity;
        
        // Check if new quantity exceeds stock
        if ($new_quantity > $product['stock_quantity']) {
            $_SESSION['error'] = "Cannot add more than available stock";
            header('Location: ../../product-detail.php?id=' . $product_id);
            exit();
        }
        
        $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
        $stmt->execute([$new_quantity, $cart_item['id']]);
        $_SESSION['success'] = "Cart updated! Quantity increased.";
    } else {
        // Add new item to cart
        $stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], $product_id, $quantity]);
        $_SESSION['success'] = "Product added to cart!";
    }
    
} catch (PDOException $e) {
    $_SESSION['error'] = "Database error: " . $e->getMessage();
}

// Redirect back to product detail or cart
$redirect = $_POST['redirect'] ?? '../../product-detail.php?id=' . $product_id;
header('Location: ' . $redirect);
exit();
?>