<?php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

// Check role - handle both possible session keys
$user_role = $_SESSION['role'] ?? $_SESSION['user_role'] ?? '';

if ($user_role !== 'admin') {
    echo "<h1>Access Denied</h1>";
    echo "<p>You do not have admin privileges.</p>";
    echo "<p>Your role: " . htmlspecialchars($user_role) . "</p>";
    echo "<a href='../../index.php'>Go Back</a>";
    exit();
}

// Get all orders from order_detail (header) with item count from orders table
try {
    $stmt = $pdo->prepare("
        SELECT od.*, 
               u.username, 
               u.full_name as customer_name,
               u.email as customer_email,
               COUNT(o.id) as item_count
        FROM order_detail od
        LEFT JOIN user u ON od.user_id = u.id
        LEFT JOIN orders o ON od.id = o.order_id
        GROUP BY od.id
        ORDER BY od.created_at DESC
    ");
    $stmt->execute();
    $orders = $stmt->fetchAll();
    
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders - Admin</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f4f4f4; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; background: white; border-radius: 8px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { margin-bottom: 20px; color: #333; border-bottom: 2px solid #007bff; padding-bottom: 10px; }
        
        .no-orders {
            text-align: center;
            padding: 80px 20px;
            background: #f8f9fa;
            border-radius: 8px;
            margin: 20px 0;
        }
        .no-orders-icon { font-size: 80px; margin-bottom: 20px; opacity: 0.5; }
        .no-orders h3 { color: #666; font-size: 24px; margin-bottom: 10px; }
        .no-orders p { color: #999; font-size: 16px; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f8f9fa; font-weight: bold; }
        
        /* Status Badge - READ ONLY (no dropdown) */
        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            text-align: center;
            min-width: 85px;
        }
        .status-pending { background: #ffc107; color: #000; }
        .status-confirmed { background: #17a2b8; color: #fff; }
        .status-paid { background: #6f42c1; color: #fff; }
        .status-shipped { background: #007bff; color: #fff; }
        .status-delivered { background: #28a745; color: #fff; }
        .status-cancelled { background: #dc3545; color: #fff; }
        
        .btn-view {
            background: #28a745;
            color: white;
            padding: 6px 15px;
            text-decoration: none;
            border-radius: 4px;
            font-size: 12px;
            display: inline-block;
        }
        .btn-view:hover { background: #218838; }
        
        .total-amount { font-weight: bold; color: #28a745; }
        .customer-info small { color: #888; font-size: 11px; }
        .order-id { font-weight: bold; color: #667eea; }
    </style>
</head>
<body>
    <div class="container">
        <h1>📦 Order Management</h1>
        
        <?php if (empty($orders)): ?>
            <div class="no-orders">
                <div class="no-orders-icon">📭</div>
                <h3>No Orders Yet</h3>
                <p>There are no orders in the system at the moment.</p>
                <p>When customers place orders, they will appear here.</p>
            </div>
        <?php else: ?>
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background: #f2f2f2;">
                        <th style="padding: 12px; border-bottom: 1px solid #ddd;">Order #</th>
                        <th style="padding: 12px; border-bottom: 1px solid #ddd;">Customer</th>
                        <th style="padding: 12px; border-bottom: 1px solid #ddd;">Date</th>
                        <th style="padding: 12px; border-bottom: 1px solid #ddd;">Items</th>
                        <th style="padding: 12px; border-bottom: 1px solid #ddd;">Total</th>
                        <th style="padding: 12px; border-bottom: 1px solid #ddd;">Status</th>
                        <th style="padding: 12px; border-bottom: 1px solid #ddd;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                    <tr>
                        <td class="order-id" style="padding: 12px; border-bottom: 1px solid #ddd;">
                            #<?php echo $order['id']; ?>
                        </td>
                        <td class="customer-info" style="padding: 12px; border-bottom: 1px solid #ddd;">
                            <?php echo htmlspecialchars($order['customer_name'] ?? $order['username'] ?? 'Guest'); ?>
                            <br><small style="color:#888;"><?php echo htmlspecialchars($order['customer_email'] ?? ''); ?></small>
                        </td>
                        <td style="padding: 12px; border-bottom: 1px solid #ddd;">
                            <?php echo date('d M Y', strtotime($order['created_at'])); ?>
                        </td>
                        <td style="padding: 12px; border-bottom: 1px solid #ddd;">
                            <?php echo $order['item_count']; ?> item(s)
                        </td>
                        <td class="total-amount" style="padding: 12px; border-bottom: 1px solid #ddd;">
                            RM <?php echo number_format($order['total_price'], 2); ?>
                        </td>
                        <td style="padding: 12px; border-bottom: 1px solid #ddd;">
                            <!-- READ ONLY STATUS - NO DROPDOWN -->
                            <span class="status-badge status-<?php echo $order['status']; ?>">
                                <?php echo ucfirst($order['status']); ?>
                            </span>
                        </td>
                        <td style="padding: 12px; border-bottom: 1px solid #ddd;">
                            <a href="order_detail.php?id=<?php echo $order['id']; ?>" class="btn-view">View Details</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</body>
</html>