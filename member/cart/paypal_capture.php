<?php
// paypal_capture.php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

requireLogin();

// Get the JSON input
$input = json_decode(file_get_contents('php://input'), true);
$orderId = $input['orderID'] ?? '';

if (empty($orderId)) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing Order ID']);
    exit();
}

// Use the credentials from your config file
$auth = base64_encode(PAYPAL_CLIENT_ID . ':' . PAYPAL_SECRET);

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "https://api-m.sandbox.paypal.com/v2/checkout/orders/$orderId/capture");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Basic ' . $auth
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode == 201) {
    $result = json_decode($response, true);
    // IMPORTANT: Create your order in the database here.
    echo json_encode(['success' => true, 'payer' => $result['payer']]);
} else {
    error_log("PayPal Capture Failed: HTTP $httpCode - $response");
    http_response_code(400);
    echo json_encode(['error' => 'Capture failed', 'details' => json_decode($response)]);
}
?>