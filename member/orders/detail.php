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

// ========== CANCELLATION CODE ==========
define('CANCEL_WINDOW_SECONDS', 300); // 5 minutes

function withinCancelWindow(string $createdAt): bool {
    return (time() - strtotime($createdAt)) < CANCEL_WINDOW_SECONDS;
}

function canCancel(array $order): bool {
    return $order['status'] === 'paid' && withinCancelWindow($order['created_at']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_order'])) {
    if (!canCancel($order)) {
        $_SESSION['error'] = "This order can no longer be cancelled. Orders can only be cancelled within 5 minutes of payment and while in 'paid' status.";
        header("Location: detail.php?id=$order_id");
        exit();
    }
    try {
        $pdo->beginTransaction();

        // Cancel the order
        $stmt = $pdo->prepare("UPDATE order_detail SET status = 'cancelled' WHERE id = ? AND user_id = ? AND status = 'paid'");
        $stmt->execute([$order_id, $user_id]);

        if ($stmt->rowCount()) {
            // Restore stock for each item in the order
            $stmt = $pdo->prepare("SELECT product_id, quantity FROM orders WHERE order_id = ?");
            $stmt->execute([$order_id]);
            $orderItems = $stmt->fetchAll();

            foreach ($orderItems as $item) {
                $stmt = $pdo->prepare("UPDATE product SET stock_quantity = stock_quantity + ? WHERE id = ?");
                $stmt->execute([$item['quantity'], $item['product_id']]);
            }

            $pdo->commit();
            $_SESSION['success'] = "Order #$order_id has been cancelled.";
        } else {
            $pdo->rollBack();
            $_SESSION['error'] = "Failed to cancel order. Please try again.";
        }

    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "An error occurred while cancelling the order. Please try again.";
    }
    header("Location: detail.php?id=$order_id");
    exit();
}
// ========== END CANCELLATION CODE ==========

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
            
            <!-- Cancel Button - Only shows for paid orders within 5 minutes -->
            <?php if (canCancel($order)): ?>
                <div class="cancel-section">
                    <form method="POST" onsubmit="return confirm('Are you sure you want to cancel this order? This action cannot be undone.');">
                        <button type="submit" name="cancel_order" class="cancel-btn">
                            ❌ Cancel Order
                        </button>
                    </form>
                    <p class="cancel-note">Orders can only be cancelled within 5 minutes of payment.</p>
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
                    <tr>
                        <td>
                            <div class="product-cell">
                                <?php if (!empty($item['image_url'])): ?>
                                    <img src="../../assets/uploads/products/<?php echo htmlspecialchars($item['image_url']); ?>" 
                                         class="order-product-image"
                                         alt="<?php echo htmlspecialchars($item['product_name']); ?>">
                                <?php endif; ?>
                                <span class="product-name"><?php echo htmlspecialchars($item['product_name'] ?? 'Product #' . $item['product_id']); ?></span>
                            </div>
                        </td>
                        <td>RM <?php echo number_format($item['unit_price'], 2); ?></td>
                        <td><?php echo $item['quantity']; ?></td>
                        <td>RM <?php echo number_format($subtotal, 2); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="total-row">
                        <td colspan="3"><strong>Total</strong></td>
                        <td><strong>RM <?php echo number_format($order['total_price'], 2); ?></strong></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include '../../templates/footer.php'; ?>