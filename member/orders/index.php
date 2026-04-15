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
$stmt = $pdo->prepare("
    SELECT od.*, 
           COUNT(o.id) as item_count
    FROM order_detail od
    LEFT JOIN orders o ON od.id = o.order_id
    WHERE od.user_id = ?
    GROUP BY od.id
    ORDER BY od.created_at DESC
");
$stmt->execute([$userId]);
$orders = $stmt->fetchAll();

$statusBadge = [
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

<?php include '../../templates/footer.php'; ?>