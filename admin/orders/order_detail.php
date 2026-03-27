<?php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

// Check if user is logged in and is admin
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

// Handle status update with POST-REDIRECT-GET pattern
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $new_status = $_POST['status'];
    $valid_statuses = ['pending', 'confirmed', 'paid', 'shipped', 'delivered', 'cancelled'];
    
    if (in_array($new_status, $valid_statuses)) {
        $stmt = $pdo->prepare("UPDATE order_detail SET status = ? WHERE id = ?");
        if ($stmt->execute([$new_status, $order_id])) {
            // Store success message in session
            $_SESSION['order_success'] = "Order status updated successfully!";
        } else {
            $_SESSION['order_error'] = "Failed to update status.";
        }
    } else {
        $_SESSION['order_error'] = "Invalid status selected.";
    }
    
    // REDIRECT back to the same page (this prevents the refresh warning)
    header("Location: order_detail.php?id=" . $order_id);
    exit();
}

// Get order details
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
    
    // Get order items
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

// Get messages from session
$success_message = $_SESSION['order_success'] ?? '';
$error_message = $_SESSION['order_error'] ?? '';
unset($_SESSION['order_success']);
unset($_SESSION['order_error']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Details #<?php echo $order['id']; ?> - Admin</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f4f4f4; padding: 20px; }
        .container { max-width: 1000px; margin: 0 auto; background: white; border-radius: 8px; padding: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { margin-bottom: 20px; border-bottom: 2px solid #007bff; padding-bottom: 10px; }
        .back-link { margin-bottom: 20px; display: inline-block; color: #007bff; text-decoration: none; }
        .back-link:hover { text-decoration: underline; }
        .alert-success { padding: 12px; border-radius: 4px; margin-bottom: 20px; background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-error { padding: 12px; border-radius: 4px; margin-bottom: 20px; background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px; }
        .info-card { background: #f8f9fa; padding: 20px; border-radius: 8px; border: 1px solid #e9ecef; }
        .info-card p { margin: 10px 0; }
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        .status-pending { background: #ffc107; color: #000; }
        .status-confirmed { background: #17a2b8; color: #fff; }
        .status-paid { background: #6f42c1; color: #fff; }
        .status-shipped { background: #007bff; color: #fff; }
        .status-delivered { background: #28a745; color: #fff; }
        .status-cancelled { background: #dc3545; color: #fff; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f8f9fa; font-weight: bold; }
        .total-row { background: #f8f9fa; font-weight: bold; }
        .status-form {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }
        .status-form select {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            margin-right: 10px;
        }
        .status-form button {
            background: #007bff;
            color: white;
            padding: 8px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
        }
        .status-form button:hover { background: #0056b3; }
    </style>
</head>
<body>
    <div class="container">
        <a href="order_listing.php" class="back-link">← Back to Orders</a>
        
        <h1>Order Details #<?php echo $order['id']; ?></h1>
        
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
                <p><strong>Total:</strong> <strong style="color:#28a745;">RM <?php echo number_format($order['total_price'], 2); ?></strong></p>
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
        
        <!-- Status Update Form -->
        <div class="status-form">
            <h3>🔄 Update Order Status</h3>
            <form method="POST">
                <select name="status">
                    <option value="pending" <?php echo $order['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="confirmed" <?php echo $order['status'] == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                    <option value="paid" <?php echo $order['status'] == 'paid' ? 'selected' : ''; ?>>Paid</option>
                    <option value="shipped" <?php echo $order['status'] == 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                    <option value="delivered" <?php echo $order['status'] == 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                    <option value="cancelled" <?php echo $order['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                </select>
                <button type="submit" name="update_status">Update Status</button>
            </form>
        </div>
        
        <h3>🛍️ Order Items</h3>
        <?php if (empty($items)): ?>
            <p>No items found for this order.</p>
        <?php else: ?>
            <table>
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
                        <td><?php echo htmlspecialchars($item['product_name'] ?? 'Product #' . $item['product_id']); ?></td>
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
</body>
</html>