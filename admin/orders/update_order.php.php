<?php
session_start();
require_once '../../includes/config.php';   // 2 levels up to root
require_once '../../includes/auth.php';     // 2 levels up to root

header('Content-Type: application/json');

if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Get all orders with customer info
$stmt = $pdo->prepare("
    SELECT o.*, 
           u.name as customer_name,
           u.email as customer_email,
           COUNT(od.id) as item_count
    FROM orders o
    LEFT JOIN user u ON o.user_id = u.id
    LEFT JOIN order_detail od ON o.id = od.order_id
    GROUP BY o.id
    ORDER BY o.created_at DESC
");
$stmt->execute();
$orders = $stmt->fetchAll();

$statusBadge = [
    'pending'   => ['label' => 'Pending',   'color' => '#ffc107', 'text' => '#333'],
    'paid'      => ['label' => 'Paid',      'color' => '#6f42c1', 'text' => '#fff'],
    'shipped'   => ['label' => 'Shipped',   'color' => '#007bff', 'text' => '#fff'],
    'delivered' => ['label' => 'Delivered', 'color' => '#28a745', 'text' => '#fff'],
    'cancelled' => ['label' => 'Cancelled', 'color' => '#dc3545', 'text' => '#fff'],
];
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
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
        .no-orders-icon {
            font-size: 80px;
            margin-bottom: 20px;
            opacity: 0.5;
        }
        .no-orders h3 {
            color: #666;
            font-size: 24px;
            margin-bottom: 10px;
        }
        .no-orders p {
            color: #999;
            font-size: 16px;
        }
        
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f8f9fa; font-weight: bold; }
        .status-badge { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: bold; }
        .btn-view { background: #28a745; color: white; padding: 5px 12px; text-decoration: none; border-radius: 4px; font-size: 12px; display: inline-block; }
        .btn-view:hover { background: #218838; }
        .status-select { padding: 5px; border-radius: 4px; border: 1px solid #ddd; cursor: pointer; }
        .total-amount { font-weight: bold; color: #28a745; }
        .customer-info small { color: #888; font-size: 11px; }
    </style>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
    <div class="container">
        <h1>📦 Order Management</h1>
        
        <?php if (empty($orders)): ?>
            <div class="no-orders">
                <div class="no-orders-icon">📭</div>
                <h3>No Orders Yet</h3>
                <p>There are no orders in the system at the moment.</p>
                <p style="font-size: 14px; margin-top: 10px;">When customers place orders, they will appear here.</p>
            </div>
        <?php else: ?>
            <table>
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
                    <?php foreach ($orders as $order): 
                        $badge = $statusBadge[$order['status']] ?? ['label' => ucfirst($order['status']), 'color' => '#888', 'text' => '#fff'];
                    ?>
                    <tr>
                        <td><strong>#<?php echo $order['id']; ?></strong></td>
                        <td class="customer-info">
                            <?php echo htmlspecialchars($order['customer_name'] ?? 'N/A'); ?>
                            <br><small><?php echo htmlspecialchars($order['customer_email']); ?></small>
                        </td>
                        <td><?php echo date('d M Y', strtotime($order['created_at'])); ?></td>
                        <td><?php echo $order['item_count']; ?> item(s)</td>
                        <td class="total-amount">RM <?php echo number_format($order['total_price'], 2); ?></td>
                        <td>
                            <select class="status-select" data-order-id="<?php echo $order['id']; ?>">
                                <option value="pending" <?php echo $order['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="paid" <?php echo $order['status'] == 'paid' ? 'selected' : ''; ?>>Paid</option>
                                <option value="shipped" <?php echo $order['status'] == 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                                <option value="delivered" <?php echo $order['status'] == 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                                <option value="cancelled" <?php echo $order['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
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
    
    <script>
        $(document).ready(function() {
            $('.status-select').change(function() {
                var orderId = $(this).data('order-id');
                var newStatus = $(this).val();
                var $select = $(this);
                
                $.ajax({
                    url: 'update_order.php',
                    method: 'POST',
                    data: {
                        order_id: orderId,
                        status: newStatus
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            $select.css('border', '2px solid green');
                            setTimeout(function() {
                                $select.css('border', '');
                            }, 1000);
                        } else {
                            alert('Error: ' + response.message);
                        }
                    },
                    error: function() {
                        alert('Server error. Please try again.');
                    }
                });
            });
        });
    </script>
</body>
</html>