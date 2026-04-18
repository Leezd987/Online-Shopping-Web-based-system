<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/cart_helper.php';

if (!isLoggedIn()) {
    header('Location: ../../login.php');
    exit();
}

if (empty($_SESSION['pending_order'])) {
    header('Location: index.php');
    exit();
}

$pending = $_SESSION['pending_order'];
$total = $pending['total'];
$subtotal = $pending['subtotal'];
$tax = $pending['tax'];

include '../../templates/header.php';
?>

<div class="pay-wrap">

    <div class="pay-panel">
        <h2>Pay with PayPal</h2>
        
        <div style="text-align: center; padding: 20px;">
            <div id="paypal-button-container"></div>
        </div>
        
        <div class="secure-note" style="margin-top: 20px; text-align: center;">
            🔒 You will be redirected to PayPal to complete your payment
        </div>
    </div>

    <!-- Order summary -->
    <div class="pay-summary">
        <h3>Order Summary</h3>
        <div class="sum-items">
            <?php foreach ($pending['items'] as $item): ?>
            <div class="sum-item">
                <span class="sum-item-name"><?php echo htmlspecialchars($item['name']); ?> ×<?php echo $item['quantity']; ?></span>
                <span>RM <?php echo number_format($item['subtotal'], 2); ?></span>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="sum-row"><span>Subtotal</span><span>RM <?php echo number_format($subtotal, 2); ?></span></div>
        <div class="sum-row"><span>SST (6%)</span><span>RM <?php echo number_format($tax, 2); ?></span></div>
        <div class="sum-row"><span>Shipping</span><span>Free</span></div>
        <div class="sum-row total"><span>Total</span><span>RM <?php echo number_format($total, 2); ?></span></div>

        <div class="ship-to-box">
            <strong>Ship to:</strong><br>
            <?php echo htmlspecialchars($pending['ship_name']); ?><br>
            <?php echo nl2br(htmlspecialchars($pending['ship_address'])); ?><br>
            <?php if ($pending['ship_phone']): ?>
                📞 <?php echo htmlspecialchars($pending['ship_phone']); ?>
            <?php endif; ?>
        </div>
    </div>

</div>

<script src="https://www.paypal.com/sdk/js?client-id=<?= PAYPAL_CLIENT_ID ?>&currency=MYR"></script>
<script>
    paypal.Buttons({
        createOrder: function(data, actions) {
            return fetch('paypal_create_order.php', {
                method: 'POST'
            }).then(function(res) {
                return res.json();
            }).then(function(orderData) {
                if (orderData.error) {
                    alert(orderData.error);
                    return;
                }
                return orderData.id;
            });
        },
        onApprove: function(data, actions) {
            window.location.href = 'paypal_capture.php?token=' + data.orderID;
        },
        onError: function(err) {
            console.error(err);
            alert('Payment failed. Please try again.');
        }
    }).render('#paypal-button-container');
</script>

<?php include '../../templates/footer.php'; ?>