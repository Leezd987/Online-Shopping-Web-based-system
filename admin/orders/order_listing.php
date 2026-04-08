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

include '../../templates/header.php';
?>

<div class="container" style="max-width: 1200px; margin: 20px auto; background: white; border-radius: 8px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
    <h1 style="margin-bottom: 20px; border-bottom: 2px solid #007bff; padding-bottom: 10px;">📦 Order Management</h1>
    
    <?php if (isset($_SESSION['success'])): ?>
        <div style="background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin-bottom: 15px;">
            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
        <div style="background: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin-bottom: 15px;">
            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>
    
    <?php if (empty($orders)): ?>
        <div class="no-orders" style="text-align: center; padding: 80px 20px; background: #f8f9fa; border-radius: 8px; margin: 20px 0;">
            <div class="no-orders-icon" style="font-size: 80px; margin-bottom: 20px; opacity: 0.5;">📭</div>
            <h3 style="color: #666; font-size: 24px; margin-bottom: 10px;">No Orders Yet</h3>
            <p style="color: #999; font-size: 16px;">There are no orders in the system at the moment.</p>
            <p style="color: #999; font-size: 16px;">When customers place orders, they will appear here.</p>
        </div>
    <?php else: ?>
        <table style="width: 100%; border-collapse: collapse; margin-top: 20px;">
            <thead>
                <tr style="background: #f2f2f2;">
                    <th style="padding: 12px; border-bottom: 1px solid #ddd; text-align: left;">Order #</th>
                    <th style="padding: 12px; border-bottom: 1px solid #ddd; text-align: left;">Customer</th>
                    <th style="padding: 12px; border-bottom: 1px solid #ddd; text-align: left;">Date</th>
                    <th style="padding: 12px; border-bottom: 1px solid #ddd; text-align: left;">Items</th>
                    <th style="padding: 12px; border-bottom: 1px solid #ddd; text-align: left;">Total</th>
                    <th style="padding: 12px; border-bottom: 1px solid #ddd; text-align: left;">Status</th>
                    <th style="padding: 12px; border-bottom: 1px solid #ddd; text-align: left;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                <tr>
                    <td class="order-id" style="padding: 12px; border-bottom: 1px solid #ddd; font-weight: bold; color: #667eea;">
                        #<?php echo $order['id']; ?>
                    </td>
                    <td class="customer-info" style="padding: 12px; border-bottom: 1px solid #ddd;">
                        <?php echo htmlspecialchars($order['customer_name'] ?? $order['username'] ?? 'Guest'); ?>
                        <br><small style="color:#888; font-size: 11px;"><?php echo htmlspecialchars($order['customer_email'] ?? ''); ?></small>
                    </td>
                    <td style="padding: 12px; border-bottom: 1px solid #ddd;">
                        <?php echo date('d M Y', strtotime($order['created_at'])); ?>
                    </td>
                    <td style="padding: 12px; border-bottom: 1px solid #ddd;">
                        <?php echo $order['item_count']; ?> item(s)
                    </td>
                    <td class="total-amount" style="padding: 12px; border-bottom: 1px solid #ddd; font-weight: bold; color: #28a745;">
                        RM <?php echo number_format($order['total_price'], 2); ?>
                    </td>
                    <td style="padding: 12px; border-bottom: 1px solid #ddd;">
                        <span class="status-badge status-<?php echo $order['status']; ?>" style="display: inline-block; padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: bold; text-align: center; min-width: 85px; 
                            <?php 
                            switch($order['status']) {
                                case 'pending': echo 'background: #ffc107; color: #000;'; break;
                                case 'confirmed': echo 'background: #17a2b8; color: #fff;'; break;
                                case 'paid': echo 'background: #6f42c1; color: #fff;'; break;
                                case 'shipped': echo 'background: #007bff; color: #fff;'; break;
                                case 'delivered': echo 'background: #28a745; color: #fff;'; break;
                                case 'cancelled': echo 'background: #dc3545; color: #fff;'; break;
                                default: echo 'background: #6c757d; color: #fff;';
                            }
                            ?>">
                            <?php echo ucfirst($order['status']); ?>
                        </span>
                    </td>
                    <td style="padding: 12px; border-bottom: 1px solid #ddd;">
                        <a href="order_detail.php?id=<?php echo $order['id']; ?>" class="btn-view" style="background: #28a745; color: white; padding: 6px 15px; text-decoration: none; border-radius: 4px; font-size: 12px; display: inline-block;">View Details</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php include '../../templates/footer.php'; ?>