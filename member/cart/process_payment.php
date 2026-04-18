<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/cart_helper.php';

header('Content-Type: application/json');
// If this is a direct redirect (not AJAX), redirect to payment page
if (empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    header('Location: payment.php?error=Please complete the payment form');
    exit();
}
$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
          strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

function fail(string $title, string $msg): never {
    echo json_encode(['success' => false, 'error_title' => $title, 'message' => $msg]);
    exit();
}

if (!isLoggedIn()) {
    fail('Not Authenticated', 'Please log in to complete payment.');
}

if (empty($_SESSION['pending_order'])) {
    fail('Session Expired', 'Your order session expired. Please start checkout again.');
}

// ── Parse JSON body ──────────────────────────────────────────────────────────
$body = json_decode(file_get_contents('php://input'), true);
if (!$body) {
    fail('Bad Request', 'Invalid payment data received.');
}

$cardNumber = preg_replace('/\D/', '', $body['card_number'] ?? '');
$cardName   = trim($body['card_name']   ?? '');
$cardExp    = trim($body['card_exp']    ?? '');
$cardCvc    = preg_replace('/\D/', '', $body['card_cvc'] ?? '');

// ── Basic field validation ───────────────────────────────────────────────────
if (strlen($cardNumber) !== 16) {
    fail('Invalid Card', 'Card number must be 16 digits.');
}
if ($cardName === '') {
    fail('Invalid Card', 'Cardholder name is required.');
}
if (!preg_match('/^\d{2}\s*\/\s*\d{2}$/', $cardExp)) {
    fail('Invalid Card', 'Expiry must be in MM/YY format.');
}
if (strlen($cardCvc) < 3) {
    fail('Invalid Card', 'CVC must be 3 or 4 digits.');
}

// ── Expiry date check ────────────────────────────────────────────────────────
preg_match('/(\d{2})\s*\/\s*(\d{2})/', $cardExp, $m);
$expMonth = (int) $m[1];
$expYear  = (int) ('20' . $m[2]);
$nowMonth = (int) date('n');
$nowYear  = (int) date('Y');

if ($expYear < $nowYear || ($expYear === $nowYear && $expMonth < $nowMonth)) {
    fail('Card Expired', 'Your card has expired. Please use a different card.');
}

// ── Simulate Stripe test-card outcomes ──────────────────────────────────────
// Mirrors Stripe's documented test card numbers:
// https://stripe.com/docs/testing
$declineRules = [
    '4000000000000002' => ['Generic Decline',       'Your card was declined. Contact your bank or use a different card.'],
    '4000000000009995' => ['Insufficient Funds',    'Your card has insufficient funds.'],
    '4000000000000069' => ['Expired Card',          'Your card has expired.'],
    '4000000000000127' => ['Incorrect CVC',         'The card\'s security code is incorrect.'],
    '4000000000000119' => ['Processing Error',      'An error occurred while processing your card. Try again.'],
    '4000000000000101' => ['CVC Check Failed',      'The CVC number you entered is incorrect.'],
    '4000000000003220' => ['Authentication Required','This card requires authentication. Please use a different card.'],
    '4000000000009235' => ['Velocity Limit',        'Too many attempts. Please try again later.'],
];

// Cards that always succeed (Visa and Mastercard test numbers only)
$successCards = [
    '4242424242424242', // Visa
    '4000056655665556', // Visa (debit)
    '5555555555554444', // Mastercard
    '5200828282828210', // Mastercard (debit)
    '5105105105105100', // Mastercard (prepaid)
    '4000002760003184', // Visa 3DS2 — succeeds
];

// Simulate network latency (0.8 – 1.8 seconds for realism)
usleep(random_int(800_000, 1_800_000));

// ── Determine outcome ────────────────────────────────────────────────────────
if (isset($declineRules[$cardNumber])) {
    [$title, $msg] = $declineRules[$cardNumber];
    fail($title, $msg);
}

// Any unknown card with even last digit → succeed; odd → generic decline
// (lets users test with their own made-up numbers)
if (!in_array($cardNumber, $successCards, true)) {
    $lastDigit = (int) substr($cardNumber, -1);
    if ($lastDigit % 2 !== 0) {
        fail('Card Declined', 'Your card was declined.');
    }
}

// ── Payment "succeeded" — place the order ───────────────────────────────────
$pending     = $_SESSION['pending_order'];
$userId      = (int) $_SESSION['user_id'];
$cartItems   = $pending['items'];
$total       = (float) $pending['total'];
$shipName    = $pending['ship_name'];
$shipPhone   = $pending['ship_phone'];
$shipAddress = $pending['ship_address'];
$notes       = $pending['notes'];

// Generate a fake Stripe Payment Intent ID  (pi_xxxx…)
$fakePaymentIntentId = 'pi_' . bin2hex(random_bytes(12));

try {
    $pdo->beginTransaction();

    // 1. Insert order header
    $stmt = $pdo->prepare(
        "INSERT INTO order_detail
            (user_id, total_price, status, ship_name, ship_phone, ship_address, notes)
         VALUES (?, ?, 'paid', ?, ?, ?, ?)"
    );
    $stmt->execute([
        $userId,
        $total,
        $shipName,
        $shipPhone ?: null,
        $shipAddress,
        $notes     ?: null,
    ]);
    $orderDetailId = (int) $pdo->lastInsertId();

    // 2. Insert line items + decrement stock
    foreach ($cartItems as $item) {
        $stmt = $pdo->prepare(
            "INSERT INTO orders (order_id, product_id, quantity, unit_price)
             VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([
            $orderDetailId,
            $item['product_id'],
            $item['quantity'],
            $item['price'],
        ]);

        $stmt = $pdo->prepare(
            "UPDATE product
             SET stock_quantity = stock_quantity - ?
             WHERE id = ?"
        );
        $stmt->execute([$item['quantity'], $item['product_id']]);
    }

    // 3. Clear cart
    cartClear($pdo, $userId);

    $pdo->commit();

    // 4. Store fake payment record (optional — only if you have the table)
    // Silently skip if the table doesn't exist yet.
    try {
        $stmt = $pdo->prepare(
            "INSERT INTO payment
                (order_id, user_id, stripe_payment_intent, amount, currency, status, card_last4, card_brand)
             VALUES (?, ?, ?, ?, 'MYR', 'succeeded', ?, ?)"
        );
        $last4 = substr($cardNumber, -4);
        $brand = strpos($cardNumber, '4') === 0 ? 'visa' :
                 (in_array(substr($cardNumber, 0, 1), ['5', '2']) ? 'mastercard' : 'card');
        $stmt->execute([
            $orderDetailId,
            $userId,
            $fakePaymentIntentId,
            $total,
            $last4,
            $brand,
        ]);
    } catch (PDOException $ignored) { /* table may not exist yet */ }

    // 5. Clear pending order from session
    unset($_SESSION['pending_order']);

    $_SESSION['success'] = "Order #$orderDetailId placed successfully! Payment confirmed. Thank you.";

    echo json_encode([
        'success'            => true,
        'order_id'           => $orderDetailId,
        'payment_intent_id'  => $fakePaymentIntentId,
        'redirect'           => '../orders/detail.php?id=' . $orderDetailId,
    ]);
    exit();

} catch (Exception $e) {
    $pdo->rollBack();
    fail('Order Failed', 'Payment succeeded but we could not save your order. Please contact support.');
}