<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/cart_helper.php';

if (!isLoggedIn()) {
    header('Location: ../../login.php');
    exit();
}

// Pending order data must be in session (set by checkout.php)
if (empty($_SESSION['pending_order'])) {
    header('Location: index.php');
    exit();
}

$pending  = $_SESSION['pending_order'];
$total    = $pending['total'];
$subtotal = $pending['subtotal'];
$tax      = $pending['tax'];

include '../../templates/header.php';
?>

<div class="pay-wrap">

    <!-- ── Payment form ── -->
    <div class="pay-panel">
        <div id="pay-form-section">
            <h2>
                Secure Payment
                <span class="">
                    <svg viewBox="0 0 24 24"><path d="M13.976 9.15c-2.172-.806-3.356-1.426-3.356-2.409 0-.831.683-1.305 1.901-1.305 2.227 0 4.515.858 6.09 1.631l.89-5.494C18.252.975 15.697 0 12.165 0 9.667 0 7.589.654 6.104 1.872 4.56 3.147 3.757 4.992 3.757 7.218c0 4.039 2.467 5.76 6.476 7.219 2.585.92 3.445 1.574 3.445 2.583 0 .98-.84 1.545-2.354 1.545-1.875 0-4.965-.921-6.99-2.109l-.9 5.555C5.175 22.99 8.385 24 11.714 24c2.641 0 4.843-.624 6.328-1.813 1.664-1.32 2.489-3.237 2.489-5.617 0-4.196-2.522-5.965-6.555-7.42z"/></svg>
                </span>
            </h2>

            <p class="pill-label">Quick-fill cards:</p>
            <div class="test-pills">
                <span class="test-pill" data-number="4242424242424242" data-exp="12/28" data-cvc="123" title="Visa">&#10003; 4242 4242 4242 4242</span>
                <span class="test-pill" data-number="5555555555554444" data-exp="06/27" data-cvc="456" title="Mastercard">&#10003; 5555 5555 5555 4444</span>
            </div>

            <!-- Card visual -->
            <div class="card-visual">
                <div class="card-chip"></div>
                <div class="card-number-display" id="cv-number">•••• •••• •••• ••••</div>
                <div class="card-footer">
                    <div>
                        <div class="card-footer-label">Card Holder</div>
                        <div id="cv-name">YOUR NAME</div>
                    </div>
                    <div>
                        <div class="card-footer-label">Expires</div>
                        <div id="cv-exp">MM/YY</div>
                    </div>
                </div>
                <div class="card-network" id="cv-network">💳</div>
            </div>

            <form id="pay-form" novalidate>
                <div class="fgroup">
                    <label>Card Number</label>
                    <input type="text" id="card_number" name="card_number"
                           placeholder="1234 1234 1234 1234"
                           maxlength="19" autocomplete="cc-number">
                    <div class="field-error-msg" id="err-number">Please enter a valid 16-digit card number.</div>
                </div>

                <div class="fgroup">
                    <label>Cardholder Name</label>
                    <input type="text" id="card_name" name="card_name"
                           placeholder="Full name on card"
                           autocomplete="cc-name">
                    <div class="field-error-msg" id="err-name">Name is required.</div>
                </div>

                <div class="field-row">
                    <div class="fgroup">
                        <label>Expiry</label>
                        <input type="text" id="card_exp" name="card_exp"
                               placeholder="MM / YY" maxlength="7"
                               autocomplete="cc-exp">
                        <div class="field-error-msg" id="err-exp">Use MM/YY format.</div>
                    </div>
                    <div class="fgroup">
                        <label>CVC</label>
                        <input type="text" id="card_cvc" name="card_cvc"
                               placeholder="•••" maxlength="4"
                               autocomplete="cc-csc">
                        <div class="field-error-msg" id="err-cvc">CVC must be 3–4 digits.</div>
                    </div>
                </div>

                <button type="submit" class="pay-btn" id="pay-btn"
                        data-total="<?php echo number_format($total, 2); ?>">
                    <span class="spinner" id="pay-spinner"></span>
                    <span id="pay-btn-text">Pay RM <?php echo number_format($total, 2); ?></span>
                </button>
            </form>

            <div class="secure-note">
                🔒 Payments are encrypted and secure · Powered by Stripe
            </div>
        </div>

        <!-- Result section (shown after processing) -->
        <div class="pay-result result-success" id="result-success" style="display: none;">
            <div class="result-icon">🎉</div>
            <h3>Payment Successful!</h3>
            <p>Your order has been placed and confirmed.<br>Redirecting to your orders…</p>
            <div class="redirect-bar-wrap">
                <div id="redirect-bar"></div>
            </div>
        </div>

        <div class="pay-result result-decline" id="result-decline" style="display: none;">
            <div class="result-icon">❌</div>
            <h3 id="decline-title">Card Declined</h3>
            <p id="decline-msg">Your card was declined. Please try a different card.</p>
            <button class="pay-btn" id="try-again-btn" style="margin:0 auto;max-width:200px;">
                Try Again
            </button>
        </div>
        <div id="paypal-button-container" style="margin-top: 20px;"></div>
    </div>

    <!-- ── Order summary ── -->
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

<!-- PayPal SDK -->
<script src="https://www.paypal.com/sdk/js?client-id=<?= PAYPAL_CLIENT_ID ?>&currency=MYR"></script>
<script>
    paypal.Buttons({
        createOrder: function() {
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
        onApprove: function(data) {
            window.location.href = 'paypal_capture.php?token=' + data.orderID;
        },
        onError: function(err) {
            console.error(err);
            alert('Payment failed. Please try again.');
        }
    }).render('#paypal-button-container');
</script>
<?php include '../../templates/footer.php'; ?>