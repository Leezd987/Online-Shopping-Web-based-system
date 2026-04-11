<?php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

$user_role = $_SESSION['role'] ?? $_SESSION['user_role'] ?? '';
if ($user_role !== 'admin') {
    header('Location: ../../index.php');
    exit();
}

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($order_id <= 0) {
    header('Location: order_listing.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $new_status = $_POST['status'];
    $valid_statuses = ['pending', 'confirmed', 'paid', 'shipped', 'delivered', 'cancelled'];
    
    if (in_array($new_status, $valid_statuses)) {
        $stmt = $pdo->prepare("UPDATE order_detail SET status = ? WHERE id = ?");
        if ($stmt->execute([$new_status, $order_id])) {
            $_SESSION['order_success'] = "Order status updated successfully!";
        } else {
            $_SESSION['order_error'] = "Failed to update status.";
        }
    } else {
        $_SESSION['order_error'] = "Invalid status selected.";
    }
    
    header("Location: order_detail.php?id=" . $order_id);
    exit();
}

try {
    $stmt = $pdo->prepare("
        SELECT od.*, 
               u.username, 
               u.full_name as customer_name,
               u.email as customer_email
        FROM order_detail od
        LEFT JOIN user u ON od.user_id = u.id
        WHERE od.id = ?
    ");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch();
    
    if (!$order) {
        header('Location: order_listing.php');
        exit();
    }
    
    $stmt = $pdo->prepare("
        SELECT o.*, p.name as product_name, p.image_url
        FROM orders o
        LEFT JOIN product p ON o.product_id = p.id
        WHERE o.order_id = ?
    ");
    $stmt->execute([$order_id]);
    $items = $stmt->fetchAll();
    
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

$success_message = $_SESSION['order_success'] ?? '';
$error_message = $_SESSION['order_error'] ?? '';
unset($_SESSION['order_success'], $_SESSION['order_error']);

include '../../templates/header.php';
?>

<div class="detail-container">
    <a href="order_listing.php" class="back-link">← Back to Orders</a>
    
    <h2>Order Details #<?php echo $order['id']; ?></h2>
    
    <?php if ($success_message): ?>
        <div class="alert-success"><?php echo $success_message; ?></div>
    <?php endif; ?>
    
    <?php if ($error_message): ?>
        <div class="alert-error"><?php echo $error_message; ?></div>
    <?php endif; ?>
    
    <div class="info-grid">
        <div class="info-card">
            <h3>📋 Order Information</h3>
            <p><strong>Order Date:</strong> <?php echo date('F j, Y, g:i a', strtotime($order['created_at'])); ?></p>
            <p><strong>Current Status:</strong>
                <span class="status-badge status-<?php echo $order['status']; ?>">
                    <?php echo ucfirst($order['status']); ?>
                </span>
            </p>
            <p><strong>Total:</strong> <span class="total-amount">RM <?php echo number_format($order['total_price'], 2); ?></span></p>
        </div>
        
        <div class="info-card">
            <h3>👤 Customer Information</h3>
            <p><strong>Name:</strong> <?php echo htmlspecialchars($order['customer_name'] ?? $order['username'] ?? 'Guest'); ?></p>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($order['customer_email'] ?? 'No email'); ?></p>
            <p><strong>Phone:</strong> <?php echo htmlspecialchars($order['ship_phone'] ?? 'Not provided'); ?></p>
            <p><strong>Shipping Address:</strong> <?php echo nl2br(htmlspecialchars($order['ship_address'] ?? 'Not provided')); ?></p>
            <?php if ($order['notes']): ?>
                <p><strong>Notes:</strong> <?php echo htmlspecialchars($order['notes']); ?></p>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="status-form">
        <h3>🔄 Update Order Status</h3>
        <form method="POST">
            <select name="status" class="form-control" style="width: auto; display: inline-block;">
                <?php foreach (['confirmed','paid','shipped','delivered','cancelled'] as $s): ?>
                    <option value="<?php echo $s; ?>" <?php echo $order['status'] == $s ? 'selected' : ''; ?>>
                        <?php echo ucfirst($s); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" name="update_status" class="btn btn-primary">Update Status</button>
        </form>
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
                            <?php if (!empty($item['image_url'])): ?>
                            <img src="../../assets/uploads/products/<?php echo htmlspecialchars($item['image_url']); ?>"
                            class="order-product-image"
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