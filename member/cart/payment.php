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

$pending  = $_SESSION['pending_order'];
$total    = $pending['total'];
$subtotal = $pending['subtotal'];
$tax      = $pending['tax'];

include '../../templates/header.php';
?>

<div class="pay-wrap">
    <!-- Payment form -->
    <div class="pay-panel">
        <div id="pay-form-section">
            <h2>Secure Payment</h2>
            <div class="back-link">
                <a href="payment_options.php" class="btn btn-secondary btn-sm">← Back to Payment Options</a>
        </div>

            <div class="test-pills">
                <span class="test-pill" data-number="4242424242424242" data-exp="12/28" data-cvc="123">4242 4242 4242 4242</span>
                <span class="test-pill" data-number="5555555555554444" data-exp="06/27" data-cvc="456">5555 5555 5555 4444</span>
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
                    <input type="text" id="card_number" placeholder="1234 1234 1234 1234" maxlength="19">
                    <div class="field-error-msg" id="err-number">Please enter a valid 16-digit card number.</div>
                </div>

                <div class="fgroup">
                    <label>Cardholder Name</label>
                    <input type="text" id="card_name" placeholder="Full name on card">
                    <div class="field-error-msg" id="err-name">Name is required.</div>
                </div>

                <div class="field-row">
                    <div class="fgroup">
                        <label>Expiry</label>
                        <input type="text" id="card_exp" placeholder="MM / YY" maxlength="7">
                        <div class="field-error-msg" id="err-exp">Use MM/YY format.</div>
                    </div>
                    <div class="fgroup">
                        <label>CVC</label>
                        <input type="text" id="card_cvc" placeholder="•••" maxlength="4">
                        <div class="field-error-msg" id="err-cvc">CVC must be 3–4 digits.</div>
                    </div>
                </div>

                <button type="submit" class="pay-btn" id="pay-btn">
                    <span class="spinner" id="pay-spinner"></span>
                    <span id="pay-btn-text">Pay RM <?php echo number_format($total, 2); ?></span>
                </button>
            </form>

            <div class="secure-note">🔒 Payments are encrypted and secure</div>
        </div>

        <!-- Result section -->
        <div class="pay-result result-success" id="result-success" style="display: none;">
            <div class="result-icon">🎉</div>
            <h3>Payment Successful!</h3>
            <p>Redirecting to your orders…</p>
            <div class="redirect-bar-wrap"><div id="redirect-bar"></div></div>
        </div>

        <div class="pay-result result-decline" id="result-decline" style="display: none;">
            <div class="result-icon">❌</div>
            <h3>Card Declined</h3>
            <button class="pay-btn" id="try-again-btn" style="margin:0 auto;">Try Again</button>
        </div>
    </div>

    <!-- Order summary -->
    <div class="pay-summary">
        <h3>Order Summary</h3>
        <div class="sum-items">
            <?php foreach ($pending['items'] as $item): ?>
            <div class="sum-item">
                <span><?php echo htmlspecialchars($item['name']); ?> ×<?php echo $item['quantity']; ?></span>
                <span>RM <?php echo number_format($item['subtotal'], 2); ?></span>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="sum-row"><span>Subtotal</span><span>RM <?php echo number_format($subtotal, 2); ?></span></div>
        <div class="sum-row"><span>SST (6%)</span><span>RM <?php echo number_format($tax, 2); ?></span></div>
        <div class="sum-row total"><span>Total</span><span>RM <?php echo number_format($total, 2); ?></span></div>
        <div class="ship-to-box">
            <strong>Ship to:</strong><br>
            <?php echo htmlspecialchars($pending['ship_name']); ?><br>
            <?php echo nl2br(htmlspecialchars($pending['ship_address'])); ?>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Test card pills
    $('.test-pill').on('click', function() {
        $('#card_number').val($(this).data('number'));
        $('#card_exp').val($(this).data('exp'));
        $('#card_cvc').val($(this).data('cvc'));
        updateCardVisual();
    });

    // Update card visual
    function updateCardVisual() {
        var number = $('#card_number').val().replace(/\s/g, '');
        if (number.length >= 4) {
            var masked = '•••• •••• •••• ' + number.slice(-4);
            $('#cv-number').text(masked);
        }
        var name = $('#card_name').val().toUpperCase();
        if (name) $('#cv-name').text(name);
        
        var exp = $('#card_exp').val();
        if (exp) $('#cv-exp').text(exp);
    }

    $('#card_number, #card_name, #card_exp').on('input', updateCardVisual);

    // Form submission
$('#pay-form').on('submit', function(e) {
    e.preventDefault();
    
    var cardNum = $('#card_number').val().replace(/\s/g, '');
    var cardName = $('#card_name').val();
    var cardExp = $('#card_exp').val();
    var cardCvc = $('#card_cvc').val();
    
    // Validation
    if (cardNum.length !== 16) {
        $('#err-number').show();
        return;
    } else {
        $('#err-number').hide();
    }
    
    if (!cardName) {
        $('#err-name').show();
        return;
    } else {
        $('#err-name').hide();
    }
    
    // Show loading state
    var $btn = $('#pay-btn');
    $btn.prop('disabled', true);
    $('#pay-spinner').show();
    $btn.find('#pay-btn-text').text('Processing...');
    
    // Send AJAX request to process_payment.php
    $.ajax({
        url: 'process_payment.php',
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({
            card_number: cardNum,
            card_name: cardName,
            card_exp: cardExp,
            card_cvc: cardCvc
        }),
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                $('#pay-form-section').hide();
                $('#result-success').show();
                
                // Redirect to order detail after 2 seconds
                setTimeout(function() {
                    window.location.href = response.redirect;
                }, 2000);
            } else {
                $('#err-number').hide();
                $('#err-name').hide();
                $('#err-exp').hide();
                $('#err-cvc').hide();
                
                // Show error in a message box
                var errorHtml = '<div class="alert alert-error">' + 
                                '<strong>' + response.error_title + ':</strong> ' + 
                                response.message + '</div>';
                $('#pay-form-section').prepend(errorHtml);
                
                $btn.prop('disabled', false);
                $('#pay-spinner').hide();
                $btn.find('#pay-btn-text').text('Pay RM <?php echo number_format($total, 2); ?>');
            }
        },
        error: function() {
            alert('Payment processing error. Please try again.');
            $btn.prop('disabled', false);
            $('#pay-spinner').hide();
            $btn.find('#pay-btn-text').text('Pay RM <?php echo number_format($total, 2); ?>');
        }
    });
});
</script>

<?php include '../../templates/footer.php'; ?>