<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

if (!isLoggedIn()) {
    header('Location: ../../login.php');
    exit();
}

// Get cart items
$sql = "SELECT c.*, p.name, p.price, p.stock_quantity 
        FROM cart c 
        JOIN product p ON c.product_id = p.id 
        WHERE c.user_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$_SESSION['user_id']]);
$cart_items = $stmt->fetchAll();

if (empty($cart_items)) {
    header('Location: index.php');
    exit();
}

// Calculate total
$total = 0;
foreach ($cart_items as $item) {
    $total += $item['price'] * $item['quantity'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();
        
        // Create order
        $stmt = $pdo->prepare("INSERT INTO orders (user_id, total_price, status, created_at) VALUES (?, ?, 'pending', NOW())");
        $stmt->execute([$_SESSION['user_id'], $total]);
        $order_id = $pdo->lastInsertId();
        
        // Create order details and update stock
        foreach ($cart_items as $item) {
            // Insert order detail
            $stmt = $pdo->prepare("INSERT INTO order_detail (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)");
            $stmt->execute([$order_id, $item['product_id'], $item['quantity'], $item['price']]);
            
            // Update stock
            $stmt = $pdo->prepare("UPDATE product SET stock_quantity = stock_quantity - ? WHERE id = ?");
            $stmt->execute([$item['quantity'], $item['product_id']]);
        }
        
        // Clear cart
        $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        
        $pdo->commit();
        
        $_SESSION['success'] = "Order placed successfully!";
        header('Location: ../orders/index.php');
        exit();
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Error placing order: " . $e->getMessage();
    }
}

include '../../templates/header.php';
?>

<div style="max-width: 800px; margin: 0 auto;">
    <h1>Checkout</h1>
    
    <?php if (isset($error)): ?>
        <div style="background: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin-bottom: 15px;">
            <?php echo $error; ?>
        </div>
    <?php endif; ?>
    
    <div style="background: #f8f9fa; padding: 20px; border-radius: 5px; margin-bottom: 20px;">
        <h3>Order Summary</h3>
        <table style="width: 100%;">
            <?php foreach ($cart_items as $item): ?>
            <tr>
                <td><?php echo htmlspecialchars($item['name']); ?></td>
                <td><?php echo $item['quantity']; ?> x RM <?php echo number_format($item['price'], 2); ?></td>
                <td style="text-align: right;">RM <?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
            </tr>
            <?php endforeach; ?>
            <tr style="font-weight: bold;">
                <td colspan="2">Total:</td>
                <td style="text-align: right;">RM <?php echo number_format($total, 2); ?></td>
            </tr>
        </table>
    </div>
    
    <form method="POST" action="">
        <div style="margin-bottom: 20px;">
            <h3>Shipping Information</h3>
            <p>This is a demo - no actual payment processing.</p>
        </div>
        
        <button type="submit" 
                style="background: #28a745; color: white; padding: 12px 30px; border: none; border-radius: 3px; cursor: pointer; font-size: 16px;">
            Place Order (Demo)
        </button>
        <a href="index.php" style="margin-left: 10px; color: #007bff;">Back to Cart</a>
    </form>
</div>

<?php include '../../templates/footer.php'; ?>