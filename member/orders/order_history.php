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
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f4f4f4; padding: 20px; }
        .container { max-width: 900px; margin: 0 auto; background: white; border-radius: 8px; padding: 25px; }
        h1 { margin-bottom: 20px; border-bottom: 2px solid #007bff; padding-bottom: 10px; }
        .order-card { border: 1px solid #ddd; border-radius: 8px; margin-bottom: 15px; padding: 15px; }
        .order-header { display: flex; justify-content: space-between; align-items: center; padding-bottom: 10px; border-bottom: 1px solid #eee; }
        .order-status { padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: bold; }
        .status-confirmed { background: #17a2b8; color: white; }
        .status-paid { background: #6f42c1; color: white; }
        .status-shipped { background: #007bff; color: white; }
        .status-cancelled { background: #dc3545; color: white; }
        .status-delivered { background: #28a745; color: white; }
        .order-body { display: flex; justify-content: space-between; align-items: center; margin-top: 10px; }
        .btn-view { background: #007bff; color: white; padding: 8px 15px; text-decoration: none; border-radius: 4px; }
        .pagination { margin-top: 20px; display: flex; justify-content: center; gap: 5px; }
        .pagination a { padding: 8px 12px; border: 1px solid #ddd; text-decoration: none; color: #333; border-radius: 4px; }
        .pagination a.active { background: #007bff; color: white; }
    </style>
</head>
<body>
    <div class="container">
        <h1>📋 My Order History</h1>
        
        <?php if (empty($orders)): ?>
            <p style="text-align:center; padding:40px;">You haven't placed any orders yet.</p>
        <?php else: ?>
            <?php foreach ($orders as $order): ?>
                <div class="order-card">
                    <div class="order-header">
                        <strong>Order #<?php echo $order['id']; ?></strong>
                        <span style="color:#888;"><?php echo date('F j, Y', strtotime($order['created_at'])); ?></span>
                        <div class="order-status status-<?php echo $order['status']; ?>">
                            <?php echo ucfirst($order['status']); ?>
                        </div>
                    </div>
                    <div class="order-body">
                        <div>
                            📦 <?php echo $order['item_count']; ?> item(s)<br>
                            💰 RM <?php echo number_format($order['total_price'], 2); ?>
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