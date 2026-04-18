<?php
// member/cart/checkout.php  (updated — redirects to payment.php after validation)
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
$stmt = $pdo->prepare("SELECT full_name, phone, address FROM user WHERE id = ?");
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

    // Re-check stock
    if (empty($errors)) {
        foreach ($cartItems as $item) {
            $stmt = $pdo->prepare("SELECT stock_quantity FROM product WHERE id = ?");
            $stmt->execute([$item['product_id']]);
            $avail = (int) $stmt->fetchColumn();
            if ($avail < $item['quantity']) {
                $errors[] = "\"{$item['name']}\" no longer has enough stock. Please update your cart.";
            }
        }
    }

    if (empty($errors)) {
        // ── Store order details in session for payment.php ──
        $_SESSION['pending_order'] = [
            'user_id'      => $userId,
            'items'        => $cartItems,
            'subtotal'     => $subtotal,
            'tax'          => $tax,
            'total'        => $total,
            'ship_name'    => $shipName,
            'ship_phone'   => $shipPhone,
            'ship_address' => $shipAddress,
            'notes'        => $notes,
            'created_at'   => time(),
        ];

        // ── Redirect to payment options page ──
        header('Location: payment_options.php');
        exit();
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
                    <div id="phone-error" class="field-error"></div>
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
                    Continue to Payment &rarr;
                </button>
                <a href="index.php" class="btn btn-secondary" style="margin-left:10px;">
                    &larr; Back to Cart
                </a>
            </form>
        </div>
    </div>

    <!-- ── Order summary sidebar ── -->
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

            <p style="font-size:12px;color:#888;margin-top:12px;text-align:center;">
                🔒 You will enter payment details on the next step
            </p>
        </div>
    </div>

</div><!-- /.checkout-layout -->

<?php include '../../templates/footer.php'; ?>