<?php
// member/cart/checkout.php
// Database tables (as per online-shop.sql):
//   order_detail  — order header  (id, user_id, total_price, status, ship_name, ship_phone, ship_address, notes, created_at)
//   orders        — order lines   (id, order_id→order_detail.id, product_id, quantity, unit_price)
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/cart_helper.php';

if (!isLoggedIn()) {
    header('Location: ../../login.php');
    exit();
}

$userId    = (int) $_SESSION['user_id'];
$cartItems = cartGetAll($pdo, $userId);

if (empty($cartItems)) {
    $_SESSION['error'] = "Your cart is empty.";
    header('Location: index.php');
    exit();
}

$subtotal = cartTotal($cartItems);
$tax      = round($subtotal * 0.06, 2);
$total    = $subtotal + $tax;

// Pre-fill shipping from user profile
$stmt = $pdo->prepare(
    "SELECT full_name, phone, address FROM user WHERE id = ?"
);
$stmt->execute([$userId]);
$profile = $stmt->fetch();

$shipName    = $profile['full_name'] ?? '';
$shipPhone   = $profile['phone']     ?? '';
$shipAddress = $profile['address']   ?? '';
$notes       = '';
$errors      = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $shipName    = trim($_POST['ship_name']    ?? '');
    $shipPhone   = trim($_POST['ship_phone']   ?? '');
    $shipAddress = trim($_POST['ship_address'] ?? '');
    $notes       = trim($_POST['notes']        ?? '');

    // ── Server-side validation ──
    if ($shipName === '') {
        $errors[] = "Full name is required.";
    }
    if ($shipAddress === '') {
        $errors[] = "Delivery address is required.";
    }
    if ($shipPhone !== '') {
        if (strpos($shipPhone, '-') === false) {
            $errors[] = "Phone number must include a hyphen (e.g. 012-3456789).";
        } else {
            $parts       = explode('-', $shipPhone, 2);
            $afterHyphen = preg_replace('/\D/', '', $parts[1] ?? '');
            $len         = strlen($afterHyphen);
            if ($len < 7 || $len > 8) {
                $errors[] = "Phone number must have 7 or 8 digits after the hyphen.";
            }
        }
    }

    // Re-check stock (race-condition guard)
    if (empty($errors)) {
        foreach ($cartItems as $item) {
            $stmt = $pdo->prepare(
                "SELECT stock_quantity FROM product WHERE id = ?"
            );
            $stmt->execute([$item['product_id']]);
            $avail = (int) $stmt->fetchColumn();
            if ($avail < $item['quantity']) {
                $errors[] = "\"{$item['name']}\" no longer has enough stock. "
                          . "Please update your cart.";
            }
        }
    }

    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            // 1. Insert order header into `order_detail`
            $stmt = $pdo->prepare(
                "INSERT INTO order_detail
                    (user_id, total_price, status, ship_name, ship_phone, ship_address, notes)
                 VALUES (?, ?, 'pending', ?, ?, ?, ?)"
            );
            $stmt->execute([
                $userId,
                $total,
                $shipName,
                $shipPhone ?: null,
                $shipAddress,
                $notes ?: null,
            ]);
            $orderDetailId = (int) $pdo->lastInsertId();

            // 2. Insert each line item into `orders`
            foreach ($cartItems as $item) {
                $stmt = $pdo->prepare(
                    "INSERT INTO orders (order_id, product_id, quantity, unit_price)
                     VALUES (?, ?, ?, ?)"
                );
                $stmt->execute([
                    $orderDetailId,
                    $item['product_id'],
                    $item['quantity'],
                    $item['price'],      // lock the price at order time
                ]);

                // 3. Decrement product stock
                $stmt = $pdo->prepare(
                    "UPDATE product
                     SET stock_quantity = stock_quantity - ?
                     WHERE id = ?"
                );
                $stmt->execute([$item['quantity'], $item['product_id']]);
            }

            // 4. Clear the cart
            cartClear($pdo, $userId);

            $pdo->commit();

            $_SESSION['success'] = "Order #$orderDetailId placed successfully! Thank you.";
            header('Location: ../orders/index.php');
            exit();

        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = "Failed to place order. Please try again.";
        }
    }
}

include '../../templates/header.php';
?>

<h2>Checkout</h2>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <ul style="margin:0; padding-left:18px;">
            <?php foreach ($errors as $e): ?>
                <li><?php echo htmlspecialchars($e); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="checkout-layout">

    <!-- ── Shipping form ── -->
    <div class="checkout-form-col">
        <div class="checkout-section">
            <h3>Shipping Information</h3>
            <form method="POST" action="" id="checkout-form">

                <div class="form-group">
                    <label for="ship_name">Full Name <span class="required">*</span></label>
                    <input type="text" id="ship_name" name="ship_name"
                           value="<?php echo htmlspecialchars($shipName); ?>"
                           class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="ship_phone">Phone Number</label>
                    <input type="tel" id="ship_phone" name="ship_phone"
                           value="<?php echo htmlspecialchars($shipPhone); ?>"
                           placeholder="e.g. 012-3456789"
                           class="form-control">
                    <small class="hint">
                        Format: prefix<strong>-</strong>number with 7–8 digits after the hyphen
                    </small>
                    <div id="phone-error" class="field-error" style="display:none;"></div>
                </div>

                <div class="form-group">
                    <label for="ship_address">
                        Delivery Address <span class="required">*</span>
                    </label>
                    <textarea id="ship_address" name="ship_address" rows="3"
                              class="form-control" required
                    ><?php echo htmlspecialchars($shipAddress); ?></textarea>
                </div>

                <div class="form-group">
                    <label for="notes">Order Notes (optional)</label>
                    <textarea id="notes" name="notes" rows="2"
                              class="form-control"
                              placeholder="e.g. leave at door"
                    ><?php echo htmlspecialchars($notes); ?></textarea>
                </div>

                <button type="submit" class="btn btn-success btn-lg">
                    &#10004; Place Order
                </button>
                <a href="index.php" class="btn btn-secondary" style="margin-left:10px;">
                    &larr; Back to Cart
                </a>
            </form>
        </div>
    </div>

    <!-- ── Order summary ── -->
    <div class="checkout-summary-col">
        <div class="checkout-section">
            <h3>Your Order</h3>

            <table class="order-summary-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Qty</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cartItems as $item): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item['name']); ?></td>
                        <td><?php echo (int) $item['quantity']; ?></td>
                        <td>RM <?php echo number_format($item['subtotal'], 2); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="2">Subtotal</td>
                        <td>RM <?php echo number_format($subtotal, 2); ?></td>
                    </tr>
                    <tr>
                        <td colspan="2">SST (6%)</td>
                        <td>RM <?php echo number_format($tax, 2); ?></td>
                    </tr>
                    <tr>
                        <td colspan="2">Shipping</td>
                        <td>Free</td>
                    </tr>
                    <tr class="grand-total-row">
                        <td colspan="2"><strong>Total</strong></td>
                        <td><strong>RM <?php echo number_format($total, 2); ?></strong></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

</div><!-- /.checkout-layout -->

<style>
.alert { padding: 10px 14px; border-radius: 4px; margin-bottom: 16px; font-size: 14px; }
.alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }

.checkout-layout {
    display: flex;
    gap: 30px;
    align-items: flex-start;
}
.checkout-form-col    { flex: 3; }
.checkout-summary-col { flex: 2; position: sticky; top: 20px; }

.checkout-section {
    background: #f8f9fa;
    border: 1px solid #ddd;
    border-radius: 6px;
    padding: 22px;
    margin-bottom: 20px;
}
.checkout-section h3 { margin-top: 0; margin-bottom: 18px; }

.form-group { margin-bottom: 16px; }
.form-group label {
    display: block; font-weight: 600;
    margin-bottom: 5px; font-size: 14px;
}
.required { color: #dc3545; }
.form-control {
    width: 100%; padding: 8px 10px;
    border: 1px solid #ccc; border-radius: 4px;
    font-size: 14px; box-sizing: border-box;
    transition: border-color .2s;
}
.form-control:focus { outline: none; border-color: #007bff; }
.hint { font-size: 12px; color: #888; }
.field-error { font-size: 13px; color: #dc3545; margin-top: 4px; }

.order-summary-table {
    width: 100%; border-collapse: collapse; font-size: 14px;
}
.order-summary-table th,
.order-summary-table td {
    padding: 8px 10px; border-bottom: 1px solid #ddd; text-align: left;
}
.order-summary-table thead th { background: #333; color: #fff; }
.order-summary-table tfoot td { background: #f0f0f0; }
.grand-total-row td { font-size: 16px; background: #e9ecef !important; }

.btn { display:inline-block; padding:8px 18px; border:none; border-radius:4px; font-size:14px; font-weight:600; cursor:pointer; text-decoration:none; transition:opacity .15s; }
.btn:hover { opacity:.85; }
.btn-success  { background:#28a745; color:#fff; }
.btn-secondary{ background:#6c757d; color:#fff; }
.btn-lg { padding:11px 28px; font-size:16px; }
</style>

<script>
$(function () {

    /* ── Phone validation (same rule as profile edit) ── */
    function checkPhone(val) {
        if (!val) return null;
        if (val.indexOf('-') === -1) {
            return 'Phone number must include a hyphen (e.g. 012-3456789).';
        }
        var afterHyphen = val.split('-')[1].replace(/\D/g, '');
        if (afterHyphen.length < 7 || afterHyphen.length > 8) {
            return 'Phone must have 7 or 8 digits after the hyphen.';
        }
        return null;
    }

    $('#ship_phone').on('input blur', function () {
        var msg = checkPhone($.trim($(this).val()));
        if (msg) {
            $('#phone-error').text(msg).show();
            $(this).css('border-color', '#dc3545');
        } else {
            $('#phone-error').hide();
            $(this).css('border-color', '');
        }
    });

    /* ── Submit guard ── */
    $('#checkout-form').on('submit', function (e) {
        var name    = $.trim($('#ship_name').val());
        var address = $.trim($('#ship_address').val());
        var phone   = $.trim($('#ship_phone').val());

        if (!name) {
            alert('Full name is required.');
            e.preventDefault(); return;
        }
        if (!address) {
            alert('Delivery address is required.');
            e.preventDefault(); return;
        }
        var phoneMsg = checkPhone(phone);
        if (phoneMsg) {
            $('#phone-error').text(phoneMsg).show();
            $('#ship_phone').css('border-color', '#dc3545');
            e.preventDefault();
        }
    });

});
</script>

<?php include '../../templates/footer.php'; ?>