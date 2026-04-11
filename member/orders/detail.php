<?php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

$user_id = (int) $_SESSION['user_id'];
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($order_id <= 0) {
    header('Location: index.php');
    exit();
}

// Get order details - verify it belongs to this user
try {
    $stmt = $pdo->prepare("
        SELECT od.*, 
               u.username, 
               u.full_name as customer_name,
               u.email as customer_email
        FROM order_detail od
        LEFT JOIN user u ON od.user_id = u.id
        WHERE od.id = ? AND od.user_id = ?
    ");
    $stmt->execute([$order_id, $user_id]);
    $order = $stmt->fetch();
    
    if (!$order) {
        header('Location: index.php');
        exit();
    }
    
    // Get order items
    $stmt = $pdo->prepare("
        SELECT o.*, p.name as product_name, p.image_url, p.price as current_price
        FROM orders o
        LEFT JOIN product p ON o.product_id = p.id
        WHERE o.order_id = ?
    ");
    $stmt->execute([$order_id]);
    $items = $stmt->fetchAll();
    
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_order'])) {
    // Only allow cancellation for pending orders
    if ($order['status'] == 'pending') {
        $stmt = $pdo->prepare("UPDATE order_detail SET status = 'cancelled' WHERE id = ? AND user_id = ?");
        if ($stmt->execute([$order_id, $user_id])) {
            $_SESSION['success'] = "Order #$order_id has been cancelled successfully.";
            header("Location: detail.php?id=$order_id");
            exit();
        } else {
            $_SESSION['error'] = "Failed to cancel order. Please try again.";
            header("Location: detail.php?id=$order_id");
            exit();
        }
    } else {
        $_SESSION['error'] = "Only pending orders can be cancelled.";
        header("Location: detail.php?id=$order_id");
        exit();
    }
}

include '../../templates/header.php';
?>

<div class="detail-container">
    <a href="index.php" class="back-link">← Back to My Orders</a>
    
    <h2>Order Details #<?php echo $order['id']; ?></h2>
    
    <!-- Success/Error Messages -->
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert-success">
            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert-error">
            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>
    
    <div class="info-grid">
        <div class="info-card">
            <h3>📋 Order Information</h3>
            <p><strong>Order Date:</strong> <?php echo date('F j, Y, g:i a', strtotime($order['created_at'])); ?></p>
            <p><strong>Status:</strong> 
                <span class="status-badge status-<?php echo $order['status']; ?>">
                    <?php echo ucfirst($order['status']); ?>
                </span>
            </p>
            <p><strong>Total Amount:</strong> <span class="total-amount">RM <?php echo number_format($order['total_price'], 2); ?></span></p>
            
            <!-- Cancel Button - Only shows for pending orders -->
            <?php if ($order['status'] == 'pending'): ?>
                <div class="cancel-section">
                    <form method="POST" onsubmit="return confirm('Are you sure you want to cancel this order? This action cannot be undone.');">
                        <button type="submit" name="cancel_order" class="cancel-btn">
                            ❌ Cancel Order
                        </button>
                    </form>
                    <p class="cancel-note">Only pending orders can be cancelled.</p>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="info-card">
            <h3>🚚 Shipping Information</h3>
            <p><strong>Name:</strong> <?php echo htmlspecialchars($order['ship_name'] ?: 'Not provided'); ?></p>
            <p><strong>Phone:</strong> <?php echo htmlspecialchars($order['ship_phone'] ?: 'Not provided'); ?></p>
            <p><strong>Address:</strong> <?php echo nl2br(htmlspecialchars($order['ship_address'] ?: 'Not provided')); ?></p>
            <?php if ($order['notes']): ?>
                <p><strong>Notes:</strong> <?php echo htmlspecialchars($order['notes']); ?></p>
            <?php endif; ?>
        </div>
    </div>
    
<h3>🛍️ Order Items</h3>

<?php if (empty($items)): ?>
    <p>No items found for this order.</p>
<?php else: ?>
    <div class="table-responsive">
        <table class="items-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Unit Price</th>
                    <th>Quantity</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): 
                    $subtotal = $item['quantity'] * $item['unit_price'];
                ?>
                <tr style="border-bottom: 1px solid #eee;">
                    <td style="padding: 12px 15px; vertical-align: middle;">
                        <div style="display: flex; align-items: center; gap: 12px;">
                            <?php if (!empty($item['image_url'])): ?>
                                <img src="../../assets/uploads/products/<?php echo htmlspecialchars($item['image_url']); ?>" 
                                     style="width: 50px; height: 50px; min-width: 50px; max-width: 50px; object-fit: cover; border-radius: 5px;" 
                                     alt="<?php echo htmlspecialchars($item['product_name']); ?>">
                            <?php else: ?>
                                <div style="width: 50px; height: 50px; background: #f0f0f0; border-radius: 5px; display: flex; align-items: center; justify-content: center; font-size: 20px; color: #999;">📷</div>
                            <?php endif; ?>
                            <span style="font-size: 14px; font-weight: 500;"><?php echo htmlspecialchars($item['product_name'] ?? 'Product #' . $item['product_id']); ?></span>
                        </div>
                    </td>
                    <td style="padding: 12px 15px;">RM <?php echo number_format($item['unit_price'], 2); ?></td>
                    <td style="padding: 12px 15px;"><?php echo $item['quantity']; ?></td>
                    <td style="padding: 12px 15px;">RM <?php echo number_format($subtotal, 2); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="total-row" style="background: #f8f9fa; font-weight: bold;">
                    <td colspan="3" style="padding: 15px; text-align: right;"><strong>Total</strong></td>
                    <td style="padding: 15px;"><strong>RM <?php echo number_format($order['total_price'], 2); ?></strong></td>
                </tr>
            </tfoot>
        </table>
    </div>
<?php endif; ?>
</div>

<?php include '../../templates/footer.php'; ?>