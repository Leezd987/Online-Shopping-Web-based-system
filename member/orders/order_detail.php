<?php
session_start();
require_once '../../includes/auth.php';
require_once '../../includes/order.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../templates/login.php');
    exit();
}

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($order_id <= 0) {
    header('Location: order_history.php');
    exit();
}

$orderModel = new Order();
$order = $orderModel->getOrderById($order_id);

if (!$order || $order['user_id'] != $_SESSION['user_id']) {
    header('Location: order_history.php');
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Order Details #<?php echo $order['id']; ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f4f4f4; padding: 20px; }
        .container { max-width: 900px; margin: 0 auto; background: white; border-radius: 8px; padding: 25px; }
        h1 { margin-bottom: 20px; border-bottom: 2px solid #007bff; padding-bottom: 10px; }
        .back-link { margin-bottom: 20px; display: inline-block; color: #007bff; text-decoration: none; }
        .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px; }
        .info-card { background: #f8f9fa; padding: 20px; border-radius: 8px; }
        .info-card p { margin: 10px 0; }
        .status-badge { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: bold; }
        .status-pending { background: #ffc107; }
        .status-paid { background: #17a2b8; color: white; }
        .status-shipped { background: #007bff; color: white; }
        .status-cancelled { background: #dc3545; color: white; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f8f9fa; }
        .total-row { background: #f8f9fa; font-weight: bold; }
    </style>
</head>
<body>
    <div class="container">
        <a href="order_history.php" class="back-link">← Back to My Orders</a>
        
        <h1>Order Details #<?php echo $order['id']; ?></h1>
        
        <div class="info-grid">
            <div class="info-card">
                <h3>Order Information</h3>
                <p><strong>Order Date:</strong> <?php echo date('F j, Y, g:i a', strtotime($order['created_at'])); ?></p>
                <p><strong>Status:</strong> 
                    <span class="status-badge status-<?php echo $order['status']; ?>">
                        <?php echo ucfirst($order['status']); ?>
                    </span>
                </p>
                <p><strong>Total:</strong> RM <?php echo number_format($order['total_price'], 2); ?></p>
            </div>
        </div>
        
        <h3>Order Items</h3>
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
                <?php foreach ($order['items'] as $item): ?>
                <tr>
                    <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                    <td>RM <?php echo number_format($item['unit_price'], 2); ?></td>
                    <td><?php echo $item['quantity']; ?></td>
                    <td>RM <?php echo number_format($item['subtotal'], 2); ?></td>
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
</body>
</html>