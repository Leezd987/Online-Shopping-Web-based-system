<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/base.php';

if (!isLoggedIn()) {
    header('Location: ../../login.php');
    exit();
}

// Get the most recent PAID order for this user (from order_detail, not joined with orders table)
$stmt = $pdo->prepare("
    SELECT * FROM order_detail 
    WHERE user_id = ? AND status = 'paid'
    ORDER BY created_at DESC 
    LIMIT 1
");
$stmt->execute([$_SESSION['user_id']]);
$order = $stmt->fetch();

if (!$order) {
    // If no paid order, get the most recent order
    $stmt = $pdo->prepare("
        SELECT * FROM order_detail 
        WHERE user_id = ?
        ORDER BY created_at DESC 
        LIMIT 1
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $order = $stmt->fetch();
}

if (!$order) {
    header('Location: index.php');
    exit();
}

// Get order items using order_id from order_detail
$stmt = $pdo->prepare("
    SELECT o.*, p.name, p.image_url 
    FROM orders o
    JOIN product p ON o.product_id = p.id
    WHERE o.order_id = ?
");
$stmt->execute([$order['id']]);
$items = $stmt->fetchAll();

include '../../templates/header.php';
?>

<!-- Rest of the HTML remains the same, just remove the inline style tag -->
<div class="confirmation-container">
    <div class="confirmation-header">
        <div class="success-icon">✓</div>
        <h1>Payment Successful!</h1>
        <p>Thank you for your purchase. Your order has been confirmed.</p>
    </div>

    <div class="confirmation-card">
        <h2>Order Details</h2>
        
        <div class="order-info-grid">
            <div class="order-info-item">
                <strong>Order Number:</strong>
                <span>#<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></span>
            </div>
            <div class="order-info-item">
                <strong>Order Date:</strong>
                <span><?php echo date('d M Y, h:i A', strtotime($order['created_at'])); ?></span>
            </div>
            <div class="order-info-item">
                <strong>Payment Method:</strong>
                <span>Credit / Debit Card</span>
            </div>
            <div class="order-info-item">
                <strong>Order Status:</strong>
                <span class="status-paid">Paid</span>
            </div>
        </div>

        <h3>Items Ordered</h3>
        <div class="order-items">
            <table class="confirmation-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Quantity</th>
                        <th>Unit Price</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td class="product-cell">
                            <?php if ($item['image_url']): ?>
                                <img src="../../assets/uploads/products/<?php echo $item['image_url']; ?>" 
                                     class="confirmation-product-img">
                            <?php endif; ?>
                            <?php echo htmlspecialchars($item['name']); ?>
                        </td>
                        <td><?php echo $item['quantity']; ?></td>
                        <td><?php echo formatPrice($item['unit_price']); ?></td>
                        <td><?php echo formatPrice($item['unit_price'] * $item['quantity']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" class="total-label"><strong>Total Amount</strong></td>
                        <td class="total-amount"><?php echo formatPrice($order['total_price']); ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="shipping-info">
            <h3>Shipping Information</h3>
            <p><strong>Name:</strong> <?php echo htmlspecialchars($order['ship_name']); ?></p>
            <p><strong>Address:</strong> <?php echo nl2br(htmlspecialchars($order['ship_address'])); ?></p>
            <?php if ($order['ship_phone']): ?>
                <p><strong>Phone:</strong> <?php echo htmlspecialchars($order['ship_phone']); ?></p>
            <?php endif; ?>
            <?php if ($order['notes']): ?>
                <p><strong>Notes:</strong> <?php echo htmlspecialchars($order['notes']); ?></p>
            <?php endif; ?>
        </div>

        <div class="confirmation-actions">
            <a href="../orders/detail.php?id=<?php echo $order['id']; ?>" class="btn btn-primary">View Order Details</a>
            <a href="../../products.php" class="btn btn-secondary">Continue Shopping</a>
        </div>
    </div>
</div>

<?php include '../../templates/footer.php'; ?>