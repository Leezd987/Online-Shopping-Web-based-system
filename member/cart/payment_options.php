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

$pending = $_SESSION['pending_order'];
$total = $pending['total'];
$subtotal = $pending['subtotal'];
$tax = $pending['tax'];

include '../../templates/header.php';
?>

<div class="pay-wrap">

    <div class="pay-panel">
        <h2>Choose Payment Method</h2>
        
        <div class="payment-options">
            <a href="payment.php" class="payment-option-card">
                <div class="payment-option-icon">🏦</div>
                <div class="payment-option-title">Bank Transfer / Credit Card</div>
                <div class="payment-option-desc">Pay with credit/debit card</div>
            </a>
            
            <a href="payment_paypal.php" class="payment-option-card">
                <div class="payment-option-icon">🅿️</div>
                <div class="payment-option-title">PayPal</div>
                <div class="payment-option-desc">Pay with your PayPal account</div>
            </a>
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

<style>
.payment-options {
    display: flex;
    gap: 30px;
    justify-content: center;
    margin-top: 30px;
}
.payment-option-card {
    flex: 1;
    max-width: 280px;
    text-align: center;
    padding: 30px 20px;
    border: 2px solid #e2e5ea;
    border-radius: 12px;
    text-decoration: none;
    transition: all 0.3s ease;
    background: #fff;
}
.payment-option-card:hover {
    border-color: #007bff;
    transform: translateY(-5px);
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
}
.payment-option-icon {
    font-size: 48px;
    margin-bottom: 15px;
}
.payment-option-title {
    font-size: 18px;
    font-weight: bold;
    color: #333;
    margin-bottom: 8px;
}
.payment-option-desc {
    font-size: 13px;
    color: #888;
}
@media (max-width: 768px) {
    .payment-options {
        flex-direction: column;
        align-items: center;
    }
}
</style>

<?php include '../../templates/footer.php'; ?>