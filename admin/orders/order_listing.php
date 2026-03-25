<?php
session_start();

// Debug - show all session variables
echo "<!-- Session variables: " . print_r($_SESSION, true) . " -->";

// Try to connect to database
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo "<p style='color: red;'>You are not logged in!</p>";
    echo "<a href='../../login.php'>Click here to login</a>";
    exit();
}

// Check role - handle if not set
$user_role = $_SESSION['role'] ?? $_SESSION['user_role'] ?? '';

if ($user_role !== 'admin') {
    echo "<p style='color: red;'>You are not an admin!</p>";
    echo "<p>Your role: " . htmlspecialchars($user_role) . "</p>";
    echo "<p>Session data: <pre>";
    print_r($_SESSION);
    echo "</pre></p>";
    exit();
}

echo "<p>✅ Logged in as: " . ($_SESSION['username'] ?? $_SESSION['name'] ?? 'Admin') . " (Admin)</p>";

// Check if orders table exists and get orders
try {
    // First, check if orders table has data
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM orders");
    $count = $stmt->fetch();
    
    echo "<p>Total orders in database: " . $count['total'] . "</p>";
    
    if ($count['total'] == 0) {
        // No orders
        echo "<div style='text-align: center; padding: 50px;'>
                <h2>📭 No Orders Yet</h2>
                <p>There are no orders in the system at the moment.</p>
                <p>When customers place orders, they will appear here.</p>
              </div>";
    } else {
        // Get all orders
        $stmt = $pdo->query("
            SELECT o.*, u.name as customer_name, u.email as customer_email
            FROM orders o
            LEFT JOIN user u ON o.user_id = u.id
            ORDER BY o.created_at DESC
        ");
        $orders = $stmt->fetchAll();
        
        echo "<table border='1' cellpadding='10' cellspacing='0' style='width:100%; border-collapse: collapse;'>
                <thead>
                    <tr style='background: #f2f2f2;'>
                        <th>Order #</th>
                        <th>Customer</th>
                        <th>Date</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>";
        
        foreach ($orders as $order) {
            echo "<tr>
                    <td><strong>#" . $order['id'] . "</strong></td>
                    <td>" . htmlspecialchars($order['customer_name'] ?? 'N/A') . "<br>
                        <small>" . htmlspecialchars($order['customer_email']) . "</small>
                    </td>
                    <td>" . date('d M Y', strtotime($order['created_at'])) . "</td>
                    <td><strong>RM " . number_format($order['total_price'], 2) . "</strong></td>
                    <td><span style='background: #ffc107; padding: 3px 10px; border-radius: 12px;'>" . ucfirst($order['status']) . "</span></td>
                    <td><a href='order_detail.php?id=" . $order['id'] . "' style='background: #28a745; color: white; padding: 5px 10px; text-decoration: none; border-radius: 3px;'>View</a></td>
                  </tr>";
        }
        
        echo "</tbody></table>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Database Error: " . $e->getMessage() . "</p>";
    echo "<p>Make sure your orders table exists in the database.</p>";
}
?>