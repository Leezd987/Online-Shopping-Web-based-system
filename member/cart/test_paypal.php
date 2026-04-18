<?php
define('PAYPAL_CLIENT_ID', 'AYTKJ-NYtDKsPfAAyAzBYyOtO4s71ZcQBNZoImBewdgmEv5JvPZ2mbkfaHMMSeUCGRshcbXnWuykYYXE');
define('PAYPAL_SECRET', 'EP-Eafd0kb7c0h-CVqNeoR6MItTDtMmvk-BKaCXIux5ztfIVK701ywo_T0YJ_mV3zMaav-zzSEAeVsbv');

$orderData = [
    'intent' => 'CAPTURE',
    'purchase_units' => [
        [
            'amount' => [
                'currency_code' => 'MYR',
                'value' => '10.00'
            ]
        ]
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
$error = curl_error($ch);
curl_close($ch);

echo "HTTP Code: " . $httpCode . "<br>";
echo "Response: " . $response . "<br>";
echo "CURL Error: " . $error . "<br>";
?>