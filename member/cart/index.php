<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

// Must be logged in
if (!isLoggedIn()) {
    header('Location: ../../login.php');
    exit();
}

// Handle quantity updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_cart'])) {
    foreach ($_POST['quantity'] as $cart_id => $quantity) {
        if ($quantity <= 0) {
            // Remove item if quantity is 0
            $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
            $stmt->execute([$cart_id, $_SESSION['user_id']]);
        } else {
            // Update quantity
            $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?");
            $stmt->execute([$quantity, $cart_id, $_SESSION['user_id']]);
        }
    }
    $_SESSION['success'] = "Cart updated successfully!";
    header('Location: index.php');
    exit();
}

// Handle remove item
if (isset($_GET['remove'])) {
    $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
    $stmt->execute([$_GET['remove'], $_SESSION['user_id']]);
    $_SESSION['success'] = "Item removed from cart";
    header('Location: index.php');
    exit();
}

// Handle clear cart
if (isset($_GET['clear'])) {
    $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $_SESSION['success'] = "Cart cleared";
    header('Location: index.php');
    exit();
}

// Get cart items
$sql = "SELECT c.*, p.name, p.price, p.image_url, p.stock_quantity 
        FROM cart c 
        JOIN product p ON c.product_id = p.id 
        WHERE c.user_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$_SESSION['user_id']]);
$cart_items = $stmt->fetchAll();

// Calculate totals
$subtotal = 0;
foreach ($cart_items as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}
$tax = $subtotal * 0.06; // 6% tax
$total = $subtotal + $tax;

include '../../templates/header.php';
?>

<div style="max-width: 1200px; margin: 0 auto;">
    <h1>Shopping Cart</h1>
    
    <?php if (isset($_SESSION['success'])): ?>
        <div style="background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin-bottom: 15px;">
            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>
    
    <?php if (empty($cart_items)): ?>
        <div style="text-align: center; padding: 50px; background: #f8f9fa; border-radius: 5px;">
            <h3 style="color: #666;">Your cart is empty</h3>
            <p style="margin: 20px 0;">Looks like you haven't added any items yet.</p>
            <a href="../../products.php" 
               style="display: inline-block; background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 3px;">
                Continue Shopping
            </a>
        </div>
    <?php else: ?>
        <form method="POST" action="">
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background: #f2f2f2;">
                        <th style="padding: 10px; border: 1px solid #ddd; text-align: left;">Product</th>
                        <th style="padding: 10px; border: 1px solid #ddd; text-align: left;">Price</th>
                        <th style="padding: 10px; border: 1px solid #ddd; text-align: left;">Quantity</th>
                        <th style="padding: 10px; border: 1px solid #ddd; text-align: left;">Subtotal</th>
                        <th style="padding: 10px; border: 1px solid #ddd; text-align: left;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cart_items as $item): ?>
                    <tr>
                        <td style="padding: 10px; border: 1px solid #ddd;">
                            <div style="display: flex; align-items: center;">
                                <?php if ($item['image_url']): ?>
                                    <img src="../../assets/uploads/products/<?php echo $item['image_url']; ?>" 
                                         alt="<?php echo $item['name']; ?>"
                                         style="width: 60px; height: 60px; object-fit: cover; margin-right: 10px; border-radius: 3px;">
                                <?php endif; ?>
                                <span><?php echo htmlspecialchars($item['name']); ?></span>
                            </div>
                        </td>
                        <td style="padding: 10px; border: 1px solid #ddd;">RM <?php echo number_format($item['price'], 2); ?></td>
                        <td style="padding: 10px; border: 1px solid #ddd;">
                            <input type="number" name="quantity[<?php echo $item['id']; ?>]" 
                                   value="<?php echo $item['quantity']; ?>" 
                                   min="0" max="<?php echo $item['stock_quantity']; ?>"
                                   style="width: 60px; padding: 5px; border: 1px solid #ddd; border-radius: 3px;">
                        </td>
                        <td style="padding: 10px; border: 1px solid #ddd;">
                            RM <?php echo number_format($item['price'] * $item['quantity'], 2); ?>
                        </td>
                        <td style="padding: 10px; border: 1px solid #ddd;">
                            <a href="?remove=<?php echo $item['id']; ?>" 
                               onclick="return confirm('Remove this item?')"
                               style="color: #dc3545; text-decoration: none;">Remove</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <!-- Cart Summary -->
            <div style="margin-top: 30px; display: flex; justify-content: flex-end;">
                <div style="width: 300px; background: #f8f9fa; padding: 20px; border-radius: 5px;">
                    <h3>Cart Summary</h3>
                    
                    <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                        <span>Subtotal:</span>
                        <span>RM <?php echo number_format($subtotal, 2); ?></span>
                    </div>
                    
                    <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                        <span>Tax (6%):</span>
                        <span>RM <?php echo number_format($tax, 2); ?></span>
                    </div>
                    
                    <hr style="margin: 15px 0;">
                    
                    <div style="display: flex; justify-content: space-between; font-weight: bold; font-size: 18px;">
                        <span>Total:</span>
                        <span>RM <?php echo number_format($total, 2); ?></span>
                    </div>
                    
                    <div style="margin-top: 20px; display: flex; gap: 10px;">
                        <button type="submit" name="update_cart" 
                                style="flex: 1; background: #ffc107; color: #000; padding: 10px; border: none; border-radius: 3px; cursor: pointer;">
                            Update Cart
                        </button>
                        <a href="?clear=1" 
                           onclick="return confirm('Clear your entire cart?')"
                           style="flex: 1; background: #6c757d; color: white; padding: 10px; text-align: center; text-decoration: none; border-radius: 3px;">
                            Clear Cart
                        </a>
                    </div>
                    
                    <a href="checkout.php" 
                       style="display: block; background: #28a745; color: white; padding: 12px; text-align: center; text-decoration: none; border-radius: 3px; margin-top: 10px;">
                        Proceed to Checkout
                    </a>
                </div>
            </div>
        </form>
        
        <div style="margin-top: 20px;">
            <a href="../../products.php" style="color: #007bff;">← Continue Shopping</a>
        </div>
    <?php endif; ?>
</div>

<?php include '../../templates/footer.php'; ?>