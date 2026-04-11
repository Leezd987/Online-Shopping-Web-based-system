<?php
session_start();
require_once '../../includes/auth.php';
require_once '../../includes/order.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../templates/login.php');
    exit();
}

$orderModel = new Order();
$user_id = $_SESSION['user_id'];

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$orders = $orderModel->getUserOrders($user_id, $limit, $offset);
$total_orders = $orderModel->getOrderCount($user_id);
$total_pages = ceil($total_orders / $limit);
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>My Order History</title>
    <link rel="stylesheet" href="css/order_history.css">
</head>
<body>
    <div class="history-container">
        <h1>📋 My Order History</h1>
        
        <?php if (empty($orders)): ?>
            <p class="empty-message">You haven't placed any orders yet.</p>
        <?php else: ?>
            <?php foreach ($orders as $order): ?>
                <div class="order-card">
                    <div class="order-header">
                        <strong class="order-id">Order #<?php echo $order['id']; ?></strong>
                        <span class="order-date"><?php echo date('F j, Y', strtotime($order['created_at'])); ?></span>
                        <div class="order-status status-<?php echo $order['status']; ?>">
                            <?php echo ucfirst($order['status']); ?>
                        </div>
                    </div>
                    <div class="order-body">
                        <div class="order-summary">
                            <div>📦 <?php echo $order['item_count']; ?> item(s)</div>
                            <div>💰 RM <?php echo number_format($order['total_price'], 2); ?></div>
                        </div>
                        <a href="order_detail.php?id=<?php echo $order['id']; ?>" class="btn-view">View Details →</a>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="?page=<?php echo $i; ?>" class="<?php echo $i == $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</body>
</html>