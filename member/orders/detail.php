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
    $stmt = $pdo->prepare("UPDATE order_detail SET status = 'cancelled' WHERE id = ? AND user_id = ? AND status = 'paid'");
    if ($stmt->execute([$order_id, $user_id]) && $stmt->rowCount()) {
        $_SESSION['success'] = "Order #$order_id has been cancelled successfully.";
    } else {
        $_SESSION['error'] = "Failed to cancel order. Please try again.";
    }
    header("Location: detail.php?id=$order_id");
    exit();
}
// ========== END CANCELLATION CODE ==========

include '../../templates/header.php';
?>

<style>
    .detail-container {
        max-width: 1000px;
        margin: 20px auto;
        background: white;
        border-radius: 8px;
        padding: 25px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    h2 {
        color: #333;
        margin-bottom: 20px;
        border-bottom: 2px solid #007bff;
        padding-bottom: 10px;
    }
    .back-link {
        margin-bottom: 20px;
        display: inline-block;
        color: #007bff;
        text-decoration: none;
    }
    .back-link:hover {
        text-decoration: underline;
    }
    .info-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin-bottom: 30px;
    }
    .info-card {
        background: #f8f9fa;
        padding: 20px;
        border-radius: 8px;
        border: 1px solid #e9ecef;
    }
    .info-card h3 {
        margin-bottom: 15px;
        color: #555;
    }
    .info-card p {
        margin: 10px 0;
    }
    .status-badge {
        display: inline-block;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: bold;
    }
    .status-confirmed { background: #17a2b8; color: #fff; }
    .status-paid      { background: #6f42c1; color: #fff; }
    .status-shipped   { background: #007bff; color: #fff; }
    .status-delivered { background: #28a745; color: #fff; }
    .status-cancelled { background: #dc3545; color: #fff; }
    .items-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 20px;
    }
    .items-table th {
        background: #f2f2f2;
        padding: 12px;
        text-align: left;
        border-bottom: 1px solid #ddd;
    }
    .items-table td {
        padding: 12px;
        border-bottom: 1px solid #ddd;
    }
    .total-row {
        background: #f8f9fa;
        font-weight: bold;
    }
    .total-amount {
        font-weight: bold;
        color: #28a745;
        font-size: 18px;
    }
    .product-image {
        width: 50px;
        height: 50px;
        object-fit: cover;
        border-radius: 5px;
    }
    .alert-success {
        background: #d4edda;
        color: #155724;
        padding: 12px;
        border-radius: 5px;
        margin-bottom: 20px;
        border: 1px solid #c3e6cb;
    }
    .alert-error {
        background: #f8d7da;
        color: #721c24;
        padding: 12px;
        border-radius: 5px;
        margin-bottom: 20px;
        border: 1px solid #f5c6cb;
    }
    .cancel-btn {
        background: #dc3545;
        color: white;
        padding: 10px 20px;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        width: 100%;
        font-size: 14px;
        font-weight: bold;
        margin-top: 15px;
        transition: background 0.3s;
    }
    .cancel-btn:hover { background: #c82333; }
    .cancel-btn:disabled {
        background: #aaa;
        cursor: not-allowed;
    }
    .cancel-section {
        margin-top: 20px;
        padding-top: 15px;
        border-top: 1px solid #ddd;
    }
    .cancel-note {
        font-size: 12px;
        color: #888;
        margin-top: 8px;
        text-align: center;
    }
    /* Countdown timer */
    .countdown-bar-wrap {
        background: #e9ecef;
        border-radius: 4px;
        height: 6px;
        margin: 10px 0 6px;
        overflow: hidden;
    }
    .countdown-bar {
        height: 100%;
        background: #28a745;
        transition: width 1s linear, background 1s;
        border-radius: 4px;
    }
    .countdown-bar.urgent { background: #dc3545; }
    .countdown-timer {
        font-size: 13px;
        font-weight: 600;
        color: #555;
        text-align: center;
    }
    .countdown-timer.urgent { color: #dc3545; }
    .cancel-window-expired {
        font-size: 12px;
        color: #888;
        margin-top: 8px;
        text-align: center;
        font-style: italic;
    }
</style>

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
            
            <!-- Cancel Button - only for paid orders within 5-minute window -->
            <?php
            $secondsElapsed  = time() - strtotime($order['created_at']);
            $secondsLeft     = CANCEL_WINDOW_SECONDS - $secondsElapsed;
            $canCancelNow    = canCancel($order);
            ?>
            <?php if ($order['status'] === 'paid'): ?>
                <div class="cancel-section">
                    <?php if ($canCancelNow): ?>
                        <form method="POST" onsubmit="return confirm('Are you sure you want to cancel this order? This action cannot be undone.');">
                            <button type="submit" name="cancel_order" class="cancel-btn" id="cancel-btn">
                                ❌ Cancel Order
                            </button>
                        </form>
                        <div class="countdown-bar-wrap">
                            <div class="countdown-bar" id="countdown-bar"></div>
                        </div>
                        <div class="countdown-timer" id="countdown-timer"></div>
                        <p class="cancel-note">You can cancel this order within 5 minutes of payment.</p>
                        <script>
                            (function () {
                                var secondsLeft  = <?php echo (int) $secondsLeft; ?>;
                                var totalSeconds = <?php echo CANCEL_WINDOW_SECONDS; ?>;
                                var bar          = document.getElementById('countdown-bar');
                                var timerEl      = document.getElementById('countdown-timer');
                                var cancelBtn    = document.getElementById('cancel-btn');

                                function update() {
                                    if (secondsLeft <= 0) {
                                        bar.style.width = '0%';
                                        timerEl.textContent = 'Cancellation window has expired.';
                                        timerEl.classList.add('urgent');
                                        cancelBtn.disabled = true;
                                        cancelBtn.textContent = '❌ Cancellation Expired';
                                        return;
                                    }
                                    var pct = (secondsLeft / totalSeconds) * 100;
                                    bar.style.width = pct + '%';
                                    if (secondsLeft <= 60) {
                                        bar.classList.add('urgent');
                                        timerEl.classList.add('urgent');
                                    }
                                    var m = Math.floor(secondsLeft / 60);
                                    var s = secondsLeft % 60;
                                    timerEl.textContent = 'Time remaining to cancel: '
                                        + m + ':' + (s < 10 ? '0' : '') + s;
                                    secondsLeft--;
                                    setTimeout(update, 1000);
                                }
                                update();
                            })();
                        </script>
                    <?php else: ?>
                        <p class="cancel-window-expired">⏱ The 5-minute cancellation window for this order has expired.</p>
                    <?php endif; ?>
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
                        <?php if ($item['image_url']): ?>
                            <img src="../../assets/uploads/products/<?php echo $item['image_url']; ?>" 
                                 class="product-image" 
                                 alt="<?php echo htmlspecialchars($item['product_name']); ?>">
                        <?php endif; ?>
                        <?php echo htmlspecialchars($item['product_name'] ?? 'Product #' . $item['product_id']); ?>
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
    <?php endif; ?>
</div>

<?php include '../../templates/footer.php'; ?>