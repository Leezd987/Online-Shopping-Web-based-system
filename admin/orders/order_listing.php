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

<div class="orders-container">
    <h1 class="orders-header">📦 Order Management</h1>
    
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success">
            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error">
            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>
    
    <?php if (empty($orders)): ?>
        <div class="empty-state">
            <div class="empty-state-icon">📭</div>
            <h3 class="empty-state-title">No Orders Yet</h3>
            <p class="empty-state-text">There are no orders in the system at the moment.</p>
            <p class="empty-state-text">When customers place orders, they will appear here.</p>
        </div>
    <?php else: ?>
        <table class="orders-table">
            <thead>
                <tr>
                    <th>Order #</th>
                    <th>Customer</th>
                    <th>Date</th>
                    <th>Items</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                <tr>
                    <td class="order-id-cell">
                        #<?php echo $order['id']; ?>
                    </td>
                    <td class="customer-info">
                        <?php echo htmlspecialchars($order['customer_name'] ?? $order['username'] ?? 'Guest'); ?>
                        <br><small class="customer-email"><?php echo htmlspecialchars($order['customer_email'] ?? ''); ?></small>
                    </td>
                    <td>
                        <?php echo date('d M Y', strtotime($order['created_at'])); ?>
                    </td>
                    <td>
                        <?php echo $order['item_count']; ?> item(s)
                    </td>
                    <td class="total-amount">
                        RM <?php echo number_format($order['total_price'], 2); ?>
                    </td>
                    <td>
                        <span class="status-badge status-<?php echo $order['status']; ?>">
                            <?php echo ucfirst($order['status']); ?>
                        </span>
                    </td>
                    <td>
                        <a href="order_detail.php?id=<?php echo $order['id']; ?>" class="btn-view">View Details</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php include '../../templates/footer.php'; ?>