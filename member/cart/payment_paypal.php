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

<!-- PayPal SDK - Load with your client ID -->
<script src="https://www.paypal.com/sdk/js?client-id=<?php echo PAYPAL_CLIENT_ID; ?>&currency=MYR"></script>

<script>
// Wait for page to load completely
document.addEventListener('DOMContentLoaded', function() {
    // Check if PayPal is loaded
    if (typeof paypal === 'undefined') {
        console.error('PayPal SDK failed to load');
        document.getElementById('paypal-button-container').innerHTML = 
            '<div class="alert alert-error">PayPal payment is temporarily unavailable. Please try again later or use credit card.</div>';
        return;
    }
    
    // Render PayPal buttons
    paypal.Buttons({
        createOrder: function(data, actions) {
            return actions.order.create({
                purchase_units: [{
                    amount: {
                        value: '<?php echo number_format($total, 2, '.', ''); ?>',
                        currency_code: 'MYR'
                    }
                }]
            });
        },
        onApprove: function(data, actions) {
            // Capture the payment
            return fetch('paypal_capture.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    orderID: data.orderID
                })
            }).then(function(response) {
                return response.json();
            }).then(function(orderData) {
                if (orderData.success) {
                    // Redirect to order confirmation
                    window.location.href = '../../member/cart/order_confirmation.php';
                } else {
                    alert('Payment failed: ' + (orderData.error || 'Unknown error'));
                }
            });
        },
        onError: function(err) {
            console.error('PayPal Error:', err);
            alert('An error occurred. Please try again or use credit card.');
        }
    }).render('#paypal-button-container');
});
</script>

<?php include '../../templates/footer.php'; ?>