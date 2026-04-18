<?php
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
$cartItems = $pending['items'];

$items = [];
foreach ($cartItems as $item) {
    $items[] = [
        'name' => $item['name'],
        'quantity' => (int)$item['quantity'],
        'unit_amount' => [
            'currency_code' => 'MYR',
            'value' => number_format($item['price'], 2, '.', '')
        ]
    ];
}

$orderData = [
    'intent' => 'CAPTURE',
    'purchase_units' => [
        [
            'amount' => [
                'currency_code' => 'MYR',
                'value' => number_format($total, 2, '.', ''),
                'breakdown' => [
                    'item_total' => [
                        'currency_code' => 'MYR',
                        'value' => number_format($total, 2, '.', '')
                    ]
                ]
            ],
            'items' => $items
        ]
    ],
    'application_context' => [
        'return_url' => 'http://localhost/online-shop/member/cart/paypal_capture.php',
        'cancel_url' => 'http://localhost/online-shop/member/cart/payment.php',
        'brand_name' => 'MyElectronics',
        'shipping_preference' => 'NO_SHIPPING',
        'user_action' => 'PAY_NOW'
    ]
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'https://api-m.sandbox.paypal.com/v2/checkout/orders');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Basic ' . base64_encode(PAYPAL_CLIENT_ID . ':' . PAYPAL_SECRET)
]);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($orderData));

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode == 201) {
    $result = json_decode($response, true);
    echo json_encode(['id' => $result['id']]);
} else {
    echo json_encode(['error' => 'Failed to create order', 'http_code' => $httpCode, 'response' => $response]);
}
?>