<?php
// member/orders/detail.php
// order_detail = order header  (id, user_id, total_price, status, ship_name, ...)
// orders       = order lines   (id, order_id, product_id, quantity, unit_price)
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

if (!isLoggedIn()) {
    header('Location: ../../login.php');
    exit();
}

$userId  = (int) $_SESSION['user_id'];
$orderId = (int) ($_GET['id'] ?? 0);

if (!$orderId) {
    header('Location: index.php');
    exit();
}

// Fetch order header — must belong to this user
$stmt = $pdo->prepare(
    "SELECT * FROM order_detail WHERE id = ? AND user_id = ?"
);
$stmt->execute([$orderId, $userId]);
$order = $stmt->fetch();

if (!$order) {
    $_SESSION['error'] = "Order not found.";
    header('Location: index.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_order'])) {
    // Only allow cancellation for pending orders
    if ($order['status'] == 'pending') {
        $stmt = $pdo->prepare("UPDATE order_detail SET status = 'cancelled' WHERE id = ? AND user_id = ?");
        if ($stmt->execute([$orderId, $userId])) {
            $_SESSION['success'] = "Order #$orderId has been cancelled successfully.";
            header("Location: detail.php?id=$orderId");
            exit();
        } else {
            $_SESSION['error'] = "Failed to cancel order. Please try again.";
            header("Location: detail.php?id=$orderId");
            exit();
        }
    } else {
        $_SESSION['error'] = "Only pending orders can be cancelled.";
        header("Location: detail.php?id=$orderId");
        exit();
    }
}

// Fetch order line items joined with product info
$stmt = $pdo->prepare(
    "SELECT o.quantity,
            o.unit_price,
            (o.quantity * o.unit_price) AS line_total,
            p.name AS product_name,
            p.image_url
     FROM orders o
     JOIN product p ON o.product_id = p.id
     WHERE o.order_id = ?"
);
$stmt->execute([$orderId]);
$items = $stmt->fetchAll();

$statusBadge = [
    'pending'   => ['label' => 'Pending',   'color' => '#ffc107', 'text' => '#333'],
    'confirmed' => ['label' => 'Confirmed', 'color' => '#17a2b8', 'text' => '#fff'],
    'paid'      => ['label' => 'Paid',      'color' => '#6f42c1', 'text' => '#fff'],
    'shipped'   => ['label' => 'Shipped',   'color' => '#007bff', 'text' => '#fff'],
    'delivered' => ['label' => 'Delivered', 'color' => '#28a745', 'text' => '#fff'],
    'cancelled' => ['label' => 'Cancelled', 'color' => '#dc3545', 'text' => '#fff'],
];
$badge = $statusBadge[$order['status']] ?? ['label' => ucfirst($order['status']), 'color' => '#888', 'text' => '#fff'];

include '../../templates/header.php';
?>

<?php if (isset($_SESSION['success'])): ?>
    <div style="background: #d4edda; color: #155724; padding: 12px; border-radius: 5px; margin-bottom: 20px; border: 1px solid #c3e6cb;">
        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
    </div>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
    <div style="background: #f8d7da; color: #721c24; padding: 12px; border-radius: 5px; margin-bottom: 20px; border: 1px solid #f5c6cb;">
        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
    </div>
<?php endif; ?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
    <h2 style="margin:0;">Order #<?php echo $order['id']; ?></h2>
    <span class="status-badge"
          style="background:<?php echo $badge['color']; ?>; color:<?php echo $badge['text']; ?>; font-size:14px; padding:5px 14px; border-radius:14px; font-weight:600;">
        <?php echo $badge['label']; ?>
    </span>
</div>
<p class="text-muted" style="margin-bottom:24px; font-size:13px;">
    Placed on <?php echo date('d M Y, g:i A', strtotime($order['created_at'])); ?>
</p>

<div class="order-detail-layout">

    <!-- ── Line items ── -->
    <div class="order-items-col">
        <div class="order-section">
            <h3>Items Ordered</h3>
            <table class="items-table">
                <thead>
                    <tr>
                        <th colspan="2">Product</th>
                        <th>Unit Price</th>
                        <th>Qty</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td style="width:70px;">
                            <?php if (!empty($item['image_url'])): ?>
                                <img src="../../assets/uploads/products/<?php echo htmlspecialchars($item['image_url']); ?>"
                                     alt="<?php echo htmlspecialchars($item['product_name']); ?>"
                                     class="order-thumb">
                            <?php else: ?>
                                <div class="order-thumb-placeholder">&#128247;</div>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                        <td>RM <?php echo number_format($item['unit_price'], 2); ?></td>
                        <td><?php echo (int) $item['quantity']; ?></td>
                        <td>RM <?php echo number_format($item['line_total'], 2); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4" style="text-align:right;"><strong>Order Total</strong></td>
                        <td><strong>RM <?php echo number_format($order['total_price'], 2); ?></strong></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- ── Order meta sidebar ── -->
    <div class="order-meta-col">

        <!-- Shipping info -->
        <div class="order-section">
            <h3>Shipping Details</h3>
            <table class="meta-table">
                <tr>
                    <th>Name</th>
                    <td><?php echo htmlspecialchars($order['ship_name'] ?: '—'); ?></td>
                </tr>
                <tr>
                    <th>Phone</th>
                    <td><?php echo htmlspecialchars($order['ship_phone'] ?: '—'); ?></td>
                </tr>
                <tr>
                    <th>Address</th>
                    <td><?php echo nl2br(htmlspecialchars($order['ship_address'] ?: '—')); ?></td>
                </tr>
                <?php if (!empty($order['notes'])): ?>
                <tr>
                    <th>Notes</th>
                    <td><?php echo nl2br(htmlspecialchars($order['notes'])); ?></td>
                </tr>
                <?php endif; ?>
            </table>

            <?php if ($order['status'] == 'pending'): ?>
            <div style="margin-top: 20px; padding-top: 15px; border-top: 1px solid #ddd;">
                <form method="POST" onsubmit="return confirm('Are you sure you want to cancel this order? This action cannot be undone.');">
                    <button type="submit" name="cancel_order" 
                            style="background: #dc3545; color: white; padding: 10px 20px; 
                                   border: none; border-radius: 5px; cursor: pointer; 
                                   width: 100%; font-size: 14px; font-weight: bold;">
                        ❌ Cancel Order
                    </button>
                </form>
                <p style="font-size: 12px; color: #888; margin-top: 8px; text-align: center;">
                    Only pending orders can be cancelled.
                </p>
            </div>
        <?php endif; ?>

        </div>

        <a href="index.php" class="btn btn-secondary" style="display:block; text-align:center;">
            &larr; Back to My Orders
        </a>
    </div>

</div><!-- /.order-detail-layout -->

<style>
.text-muted { color:#888; }

.order-detail-layout { display:flex; gap:28px; align-items:flex-start; }
.order-items-col { flex:3; }
.order-meta-col  { flex:2; position:sticky; top:20px; }

.order-section {
    background:#f8f9fa; border:1px solid #ddd;
    border-radius:6px; padding:20px; margin-bottom:20px;
}
.order-section h3 { margin-top:0; margin-bottom:16px; }

.items-table { width:100%; border-collapse:collapse; font-size:14px; }
.items-table th { background:#333; color:#fff; padding:9px 12px; text-align:left; }
.items-table td { padding:10px 12px; border-bottom:1px solid #eee; vertical-align:middle; }
.items-table tfoot td { background:#e9ecef; font-size:15px; }

.order-thumb {
    width:56px; height:56px; object-fit:cover; border-radius:4px;
}
.order-thumb-placeholder {
    width:56px; height:56px; background:#e0e0e0;
    border-radius:4px; display:flex;
    align-items:center; justify-content:center; font-size:22px; color:#aaa;
}

.meta-table { width:100%; border-collapse:collapse; font-size:14px; }
.meta-table th {
    width:90px; text-align:left; padding:7px 0;
    color:#555; font-weight:600; vertical-align:top;
}
.meta-table td { padding:7px 0; border-bottom:1px solid #eee; }

.status-badge { display:inline-block; border-radius:12px; font-weight:600; }

.btn { display:inline-block; padding:8px 18px; border:none; border-radius:4px; font-size:14px; font-weight:600; cursor:pointer; text-decoration:none; transition:opacity .15s; }
.btn:hover { opacity:.85; }
.btn-secondary { background:#6c757d; color:#fff; }
</style>

<?php include '../../templates/footer.php'; ?>