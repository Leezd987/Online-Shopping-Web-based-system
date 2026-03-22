<?php
require_once __DIR__ . '/config.php';

class Order {
    private $db;
    
    public function __construct() {
        global $pdo;
        $this->db = $pdo;
    }
    
    // ============ ADMIN FUNCTIONS ============
    
    // Get all orders for admin
    public function getAllOrders($limit = null, $offset = null, $search = null) {
        $sql = "SELECT o.*, 
                       u.name as user_name, 
                       u.email as user_email,
                       (SELECT COUNT(*) FROM order_detail WHERE order_id = o.id) as item_count
                FROM orders o 
                LEFT JOIN user u ON o.user_id = u.id 
                WHERE 1=1";
        
        if ($search) {
            $sql .= " AND (o.id LIKE :search 
                       OR u.email LIKE :search 
                       OR u.name LIKE :search 
                       OR o.status LIKE :search)";
        }
        
        $sql .= " ORDER BY o.created_at DESC";
        
        if ($limit !== null) {
            $sql .= " LIMIT " . intval($limit);
            if ($offset !== null) {
                $sql .= " OFFSET " . intval($offset);
            }
        }
        
        $stmt = $this->db->prepare($sql);
        
        if ($search) {
            $search_param = "%$search%";
            $stmt->bindValue(':search', $search_param);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Get total order count for pagination
    public function getOrderCount($user_id = null, $search = null) {
        if ($user_id !== null) {
            $sql = "SELECT COUNT(*) as total FROM orders WHERE user_id = :user_id";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['total'];
        } elseif ($search !== null) {
            $sql = "SELECT COUNT(DISTINCT o.id) as total 
                    FROM orders o 
                    LEFT JOIN user u ON o.user_id = u.id 
                    WHERE o.id LIKE :search 
                       OR u.email LIKE :search 
                       OR u.name LIKE :search 
                       OR o.status LIKE :search";
            $stmt = $this->db->prepare($sql);
            $search_param = "%$search%";
            $stmt->bindValue(':search', $search_param);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['total'];
        } else {
            $sql = "SELECT COUNT(*) as total FROM orders";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['total'];
        }
    }
    
    // ============ MEMBER FUNCTIONS ============
    
    // Get orders for specific user (member)
    public function getUserOrders($user_id, $limit = null, $offset = null) {
        $sql = "SELECT o.*, 
                       (SELECT COUNT(*) FROM order_detail WHERE order_id = o.id) as item_count
                FROM orders o 
                WHERE o.user_id = :user_id 
                ORDER BY o.created_at DESC";
        
        if ($limit !== null) {
            $sql .= " LIMIT " . intval($limit);
            if ($offset !== null) {
                $sql .= " OFFSET " . intval($offset);
            }
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // ============ COMMON FUNCTIONS ============
    
    // Get single order with all details
    public function getOrderById($order_id) {
        // Get order info
        $sql = "SELECT o.*, 
                       u.name as user_name, 
                       u.email as user_email
                FROM orders o 
                LEFT JOIN user u ON o.user_id = u.id 
                WHERE o.id = :order_id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':order_id', $order_id, PDO::PARAM_INT);
        $stmt->execute();
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($order) {
            // Get order items from order_detail table
            $order['items'] = $this->getOrderItems($order_id);
            // Calculate total from items if needed
            $order['total_amount'] = $order['total_price']; // Use total_price from orders table
        }
        
        return $order;
    }
    
    // Get items for an order (using order_detail table)
    private function getOrderItems($order_id) {
        $sql = "SELECT od.*, 
                       p.name as product_name, 
                       p.image_url as product_photo,
                       (od.quantity * od.unit_price) as subtotal
                FROM order_detail od 
                LEFT JOIN product p ON od.product_id = p.id 
                WHERE od.order_id = :order_id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':order_id', $order_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Update order status
    public function updateOrderStatus($order_id, $status) {
        $valid_statuses = ['pending', 'paid', 'shipped', 'cancelled'];
        
        if (!in_array($status, $valid_statuses)) {
            return false;
        }
        
        $sql = "UPDATE orders SET status = :status WHERE id = :order_id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':status', $status);
        $stmt->bindValue(':order_id', $order_id, PDO::PARAM_INT);
        return $stmt->execute();
    }
    
    // Create order from cart
    public function createOrder($user_id, $cart_items, $total_price) {
        try {
            $this->db->beginTransaction();
            
            // Insert order
            $sql = "INSERT INTO orders (user_id, total_price, status, created_at) 
                    VALUES (:user_id, :total_price, 'pending', NOW())";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
            $stmt->bindValue(':total_price', $total_price);
            $stmt->execute();
            
            $order_id = $this->db->lastInsertId();
            
            // Insert order details
            foreach ($cart_items as $item) {
                $sql = "INSERT INTO order_detail (order_id, product_id, quantity, unit_price) 
                        VALUES (:order_id, :product_id, :quantity, :unit_price)";
                
                $stmt = $this->db->prepare($sql);
                $stmt->bindValue(':order_id', $order_id, PDO::PARAM_INT);
                $stmt->bindValue(':product_id', $item['product_id'], PDO::PARAM_INT);
                $stmt->bindValue(':quantity', $item['quantity'], PDO::PARAM_INT);
                $stmt->bindValue(':unit_price', $item['price']);
                $stmt->execute();
            }
            
            // Clear cart
            $sql = "DELETE FROM cart WHERE user_id = :user_id";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
            $stmt->execute();
            
            $this->db->commit();
            return $order_id;
            
        } catch (Exception $e) {
            $this->db->rollBack();
            return false;
        }
    }
}
?>