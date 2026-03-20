<?php
// member/orders/index.php
// order_detail = order header  (id, user_id, total_price, status, ship_name, ...)
// orders       = order lines   (id, order_id, product_id, quantity, unit_price)
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

if (!isLoggedIn()) {
    header('Location: ../../login.php');
    exit();
}

$userId = (int) $_SESSION['user_id'];

// Fetch all orders for this user, with item count
$stmt = $pdo->prepare(
    "SELECT od.*,
            COUNT(o.id) AS item_count
     FROM order_detail od
     LEFT JOIN orders o ON o.order_id = od.id
     WHERE od.user_id = ?
     GROUP BY od.id
     ORDER BY od.created_at DESC"
);
$stmt->execute([$userId]);
$orders = $stmt->fetchAll();

$statusBadge = [
    'pending'   => ['label' => 'Pending',   'color' => '#ffc107', 'text' => '#333'],
    'confirmed' => ['label' => 'Confirmed', 'color' => '#17a2b8', 'text' => '#fff'],
    'paid'      => ['label' => 'Paid',      'color' => '#6f42c1', 'text' => '#fff'],
    'shipped'   => ['label' => 'Shipped',   'color' => '#007bff', 'text' => '#fff'],
    'delivered' => ['label' => 'Delivered', 'color' => '#28a745', 'text' => '#fff'],
    'cancelled' => ['label' => 'Cancelled', 'color' => '#dc3545', 'text' => '#fff'],
];

include '../../templates/header.php';
?>

<h2>My Orders</h2>

<?php if (!empty($_SESSION['success'])): ?>
    <div class="alert alert-success">
        <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
    </div>
<?php endif; ?>

<?php if (empty($orders)): ?>

    <div class="empty-orders">
        <p>&#128230; You have not placed any orders yet.</p>
        <a href="../../products.php" class="btn btn-primary">Start Shopping</a>
    </div>

<?php else: ?>

    <table class="orders-table">
        <thead>
            <tr>
                <th>Order #</th>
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
                <td><?php echo date('d M Y, g:i A', strtotime($order['created_at'])); ?></td>
                <td><?php echo (int) $order['item_count']; ?> item(s)</td>
                <td><strong>RM <?php echo number_format($order['total_price'], 2); ?></strong></td>
                <td>
                    <span class="status-badge"
                          style="background:<?php echo $badge['color']; ?>;
                                 color:<?php echo $badge['text']; ?>;">
                        <?php echo $badge['label']; ?>
                    </span>
                </td>
                <td>
                    <a href="detail.php?id=<?php echo $order['id']; ?>"
                       class="btn btn-primary btn-sm">View</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

<?php endif; ?>

<style>
.alert { padding:10px 14px; border-radius:4px; margin-bottom:16px; font-size:14px; }
.alert-success { background:#d4edda; color:#155724; border:1px solid #c3e6cb; }

.empty-orders { text-align:center; padding:60px 20px; background:#f8f9fa; border-radius:6px; }
.empty-orders p { font-size:22px; color:#666; margin-bottom:20px; }

.orders-table { width:100%; border-collapse:collapse; font-size:14px; }
.orders-table th {
    background:#333; color:#fff;
    padding:10px 12px; text-align:left;
}
.orders-table td { padding:12px; border-bottom:1px solid #eee; vertical-align:middle; }
.orders-table tbody tr:hover { background:#fafafa; }

.status-badge {
    display:inline-block; padding:3px 10px;
    border-radius:12px; font-size:12px; font-weight:600;
}

.btn { display:inline-block; padding:8px 18px; border:none; border-radius:4px; font-size:14px; font-weight:600; cursor:pointer; text-decoration:none; transition:opacity .15s; }
.btn:hover { opacity:.85; }
.btn-primary { background:#007bff; color:#fff; }
.btn-sm { padding:5px 12px; font-size:13px; }
</style>

<?php include '../../templates/footer.php'; ?>