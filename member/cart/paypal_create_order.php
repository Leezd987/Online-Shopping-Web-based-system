<?php
// paypal_create_order.php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

requireLogin();
header('Content-Type: application/json');

if (empty($_SESSION['pending_order'])) {
    echo json_encode(['error' => 'No pending order found']);
    exit();
}

$pending = $_SESSION['pending_order'];
$total = $pending['total'];

$orderData = [
    'intent' => 'CAPTURE',
    'purchase_units' => [[
        'amount' => [
            'currency_code' => 'MYR',
            'value' => number_format($total, 2, '.', '')
        ]
    ]]
];

// Use the credentials from your config file
$auth = base64_encode(PAYPAL_CLIENT_ID . ':' . PAYPAL_SECRET);

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'https://api-m.sandbox.paypal.com/v2/checkout/orders');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Basic ' . $auth
]);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($orderData));

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode == 201) {
    $result = json_decode($response, true);
    echo json_encode(['id' => $result['id']]);
} else {
    // Log the full error for debugging
    error_log("PayPal Order Creation Failed: HTTP $httpCode - $response");
    echo json_encode(['error' => 'Failed to create PayPal order', 'details' => json_decode($response)]);
}
?>