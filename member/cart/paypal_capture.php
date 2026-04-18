<?php
// paypal_capture.php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/cart_helper.php';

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
    
    // ========== SAVE ORDER TO DATABASE ==========
    if (empty($_SESSION['pending_order'])) {
        echo json_encode(['success' => false, 'error' => 'No pending order found']);
        exit();
    }
    
    $pending = $_SESSION['pending_order'];
    $userId = (int) $_SESSION['user_id'];
    $total = $pending['total'];
    $shipName = $pending['ship_name'];
    $shipPhone = $pending['ship_phone'] ?? null;
    $shipAddress = $pending['ship_address'];
    $notes = $pending['notes'] ?? null;
    
    try {
        $pdo->beginTransaction();
        
        // 1. Insert order header into order_detail
        $stmt = $pdo->prepare("
            INSERT INTO order_detail 
            (user_id, total_price, status, ship_name, ship_phone, ship_address, notes, created_at) 
            VALUES (?, ?, 'paid', ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$userId, $total, $shipName, $shipPhone, $shipAddress, $notes]);
        $orderDetailId = $pdo->lastInsertId();
        
        // 2. Insert each line item into orders table and update stock
        foreach ($pending['items'] as $item) {
            // Insert order item
            $stmt = $pdo->prepare("
                INSERT INTO orders (order_id, product_id, quantity, unit_price) 
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([
                $orderDetailId,
                $item['product_id'],
                $item['quantity'],
                $item['price']
            ]);
            
            // Update product stock
            $stmt = $pdo->prepare("
                UPDATE product SET stock_quantity = stock_quantity - ? WHERE id = ?
            ");
            $stmt->execute([$item['quantity'], $item['product_id']]);
        }
        
        // 3. Clear the cart
        $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
        $stmt->execute([$userId]);
        
        $pdo->commit();
        
        // Clear pending order from session
        unset($_SESSION['pending_order']);
        
        // Store order ID in session for confirmation
        $_SESSION['last_order_id'] = $orderDetailId;
        
        echo json_encode([
            'success' => true, 
            'order_id' => $orderDetailId,
            'payer' => $result['payer'] ?? ['name' => ['given_name' => 'Customer']]
        ]);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
    }
    
} else {
    error_log("PayPal Capture Failed: HTTP $httpCode - $response");
    http_response_code(400);
    echo json_encode(['error' => 'Capture failed', 'details' => json_decode($response)]);
}
?>