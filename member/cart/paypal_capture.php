<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/cart_helper.php';

requireLogin();

$token = $_GET['token'] ?? '';

if (empty($token)) {
    header('Location: payment.php?error=Invalid transaction');
    exit();
}

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "https://api-m.sandbox.paypal.com/v2/checkout/orders/$token/capture");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Basic ' . base64_encode(PAYPAL_CLIENT_ID . ':' . PAYPAL_SECRET)
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode == 201) {
    $result = json_decode($response, true);
    
    if ($result['status'] == 'COMPLETED') {
        $userId = $_SESSION['user_id'];
        $pending = $_SESSION['pending_order'];
        $total = $result['purchase_units'][0]['payments']['captures'][0]['amount']['value'];
        
        try {
            $pdo->beginTransaction();
            
            // 创建订单
            $stmt = $pdo->prepare("INSERT INTO order_detail (user_id, total_price, status, ship_name, ship_phone, ship_address, notes, created_at) VALUES (?, ?, 'paid', ?, ?, ?, ?, NOW())");
            $stmt->execute([$userId, $total, $pending['ship_name'], $pending['ship_phone'], $pending['ship_address'], $pending['notes']]);
            $orderId = $pdo->lastInsertId();
            
            // 添加订单详情
            foreach ($pending['items'] as $item) {
                $stmt = $pdo->prepare("INSERT INTO orders (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)");
                $stmt->execute([$orderId, $item['product_id'], $item['quantity'], $item['price']]);
                
                // 减少库存
                $stmt = $pdo->prepare("UPDATE product SET stock_quantity = stock_quantity - ? WHERE id = ?");
                $stmt->execute([$item['quantity'], $item['product_id']]);
            }
            
            // 清空购物车
            $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
            $stmt->execute([$userId]);
            
            $pdo->commit();
            
            unset($_SESSION['pending_order']);
            $_SESSION['success'] = "Payment successful! Order #$orderId created.";
            header("Location: ../orders/detail.php?id=$orderId");
            exit();
        } catch (Exception $e) {
            $pdo->rollBack();
            header("Location: payment.php?error=" . urlencode($e->getMessage()));
            exit();
        }
    }
}

header("Location: payment.php?error=Payment failed");
?>