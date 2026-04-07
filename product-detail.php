<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

// Get product ID from URL
$id = $_GET['id'] ?? 0;

if (!$id) {
    header('Location: products.php');
    exit();
}

// Get product details
$stmt = $pdo->prepare("SELECT p.*, c.name as category_name 
                       FROM product p 
                       LEFT JOIN category c ON p.category_id = c.id 
                       WHERE p.id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

// If product not found, redirect to products page
if (!$product) {
    $_SESSION['error'] = "Product not found";
    header('Location: products.php');
    exit();
}

// Get related products (same category, excluding current product)
$stmt = $pdo->prepare("SELECT * FROM product 
                       WHERE category_id = ? AND id != ? 
                       LIMIT 4");
$stmt->execute([$product['category_id'], $id]);
$related_products = $stmt->fetchAll();

include 'templates/header.php';
?>

<div style="max-width: 1200px; margin: 0 auto;">
    <!-- Breadcrumb navigation -->
    <div style="margin-bottom: 20px; padding: 10px 0; border-bottom: 1px solid #eee;">
        <a href="index.php" style="color: #007bff; text-decoration: none;">Home</a> &gt;
        <a href="products.php" style="color: #007bff; text-decoration: none;">Products</a> &gt;
        <a href="products.php?category=<?php echo $product['category_id']; ?>" 
           style="color: #007bff; text-decoration: none;">
            <?php echo htmlspecialchars($product['category_name']); ?>
        </a> &gt;
        <span><?php echo htmlspecialchars($product['name']); ?></span>
    </div>
    
    <!-- Main product section -->
    <div style="display: flex; gap: 40px; margin-bottom: 40px;">
        <!-- Product image -->
        <div style="flex: 1;">
            <?php if ($product['image_url']): ?>
                <img src="assets/uploads/products/<?php echo $product['image_url']; ?>" 
                     alt="<?php echo htmlspecialchars($product['name']); ?>"
                     style="width: 100%; max-width: 500px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
            <?php else: ?>
                <div style="width: 100%; max-width: 500px; height: 400px; background: #f8f9fa; border-radius: 8px; display: flex; align-items: center; justify-content: center; color: #666;">
                    No Image Available
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Product info -->
        <div style="flex: 1;">
            <h1 style="margin-top: 0; font-size: 32px;"><?php echo htmlspecialchars($product['name']); ?></h1>
            
            <div style="margin-bottom: 20px;">
                <span style="background: #e9ecef; padding: 5px 10px; border-radius: 3px; font-size: 14px;">
                    <?php echo htmlspecialchars($product['category_name']); ?>
                </span>
            </div>
            
            <div style="margin-bottom: 20px;">
                <span style="font-size: 36px; font-weight: bold; color: #28a745;">
                    RM <?php echo number_format($product['price'], 2); ?>
                </span>
            </div>
            
            <div style="margin-bottom: 20px;">
                <?php
                $stock_class = '';
                $stock_text = '';
                if ($product['stock_quantity'] > 10) {
                    $stock_class = '#28a745';
                    $stock_text = 'In Stock';
                } elseif ($product['stock_quantity'] > 0) {
                    $stock_class = '#ffc107';
                    $stock_text = 'Low Stock - ' . $product['stock_quantity'] . ' left';
                } else {
                    $stock_class = '#dc3545';
                    $stock_text = 'Out of Stock';
                }
                ?>
                <span style="color: <?php echo $stock_class; ?>; font-weight: bold;">
                    <?php echo $stock_text; ?>
                </span>
            </div>
            
            <div style="margin-bottom: 30px;">
                <h3 style="margin-bottom: 10px;">Description:</h3>
                <p style="line-height: 1.6; color: #333;">
                    <?php echo nl2br(htmlspecialchars($product['description'])); ?>
                </p>
            </div>
            
            <!-- Add to cart section -->
            <?php if ($product['stock_quantity'] > 0): ?>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <div style="display: flex; gap: 10px; align-items: center;">
                        <input type="hidden" id="ajax-product-id" value="<?php echo $product['id']; ?>">
                        <div>
                            <label for="ajax-quantity" style="display: block; margin-bottom: 5px;">Quantity:</label>
                            <input type="number" id="ajax-quantity" value="1" min="1" max="<?php echo $product['stock_quantity']; ?>" 
                                style="width: 80px; padding: 8px; border: 1px solid #ddd; border-radius: 3px;">
                        </div>
                        <button id="ajax-add-to-cart" 
                                style="background: #28a745; color: white; padding: 10px 30px; border: none; border-radius: 3px; cursor: pointer; font-size: 16px;">
                            Add to Cart
                        </button>
                    </div>
                    <div id="ajax-cart-message" style="margin-top: 10px; display: none; padding: 10px; border-radius: 5px;"></div>
                    
                    <script>
                    document.getElementById('ajax-add-to-cart').addEventListener('click', function(e) {
                        e.preventDefault();
                        
                        var btn = this;
                        var productId = document.getElementById('ajax-product-id').value;
                        var quantity = document.getElementById('ajax-quantity').value;
                        var messageDiv = document.getElementById('ajax-cart-message');
                        
                        btn.disabled = true;
                        btn.textContent = 'Adding...';
                        messageDiv.style.display = 'none';
                        messageDiv.className = '';
                        
                        fetch('member/cart/add.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded',
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: 'product_id=' + encodeURIComponent(productId) + '&quantity=' + encodeURIComponent(quantity)
                        })
                        .then(function(response) {
                            return response.json().then(function(data) {
                                return { status: response.status, body: data };
                            });
                        })
                        .then(function(result) {
                            if (result.body.success) {
                                messageDiv.textContent = result.body.message;
                                messageDiv.className = 'alert-success';
                                messageDiv.style.display = 'block';
                                
                                // Update cart count
                                var cartCountSpan = document.getElementById('cart-count');
                                if (cartCountSpan && result.body.cart_count !== undefined) {
                                    cartCountSpan.textContent = result.body.cart_count;
                                }
                            } else {
                                messageDiv.textContent = result.body.message;
                                messageDiv.className = 'alert-error';
                                messageDiv.style.display = 'block';
                            }
                            
                            setTimeout(function() {
                                messageDiv.style.display = 'none';
                            }, 3000);
                        })
                        .catch(function(error) {
                            messageDiv.textContent = 'Network error. Please try again.';
                            messageDiv.className = 'alert-error';
                            messageDiv.style.display = 'block';
                            
                            setTimeout(function() {
                                messageDiv.style.display = 'none';
                            }, 3000);
                        })
                        .finally(function() {
                            btn.disabled = false;
                            btn.textContent = 'Add to Cart';
                        });
                    });
                    </script>
                    
                    <style>
                    .alert-success {
                        background: #d4edda;
                        color: #155724;
                        padding: 10px;
                        border-radius: 5px;
                        border: 1px solid #c3e6cb;
                    }
                    .alert-error {
                        background: #f8d7da;
                        color: #721c24;
                        padding: 10px;
                        border-radius: 5px;
                        border: 1px solid #f5c6cb;
                    }
                    </style>
                    
                <?php else: ?>
                    <div style="background: #e9ecef; padding: 15px; border-radius: 5px;">
                        <p style="margin: 0;">Please <a href="login.php" style="color: #007bff;">login</a> to add items to your cart.</p>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px;">
                    <p style="margin: 0;">Sorry, this product is currently out of stock.</p>
                </div>
            <?php endif; ?>
    
    <!-- Related products section -->
    <?php if (!empty($related_products)): ?>
    <div style="margin-top: 60px;">
        <h2 style="margin-bottom: 30px;">Related Products</h2>
        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px;">
            <?php foreach ($related_products as $related): ?>
            <div style="border: 1px solid #ddd; border-radius: 5px; padding: 15px;">
                <?php if ($related['image_url']): ?>
                    <img src="assets/uploads/products/<?php echo $related['image_url']; ?>" 
                         alt="<?php echo $related['name']; ?>"
                         style="width: 100%; height: 150px; object-fit: cover; border-radius: 5px;">
                <?php endif; ?>
                <h4 style="margin: 10px 0;"><?php echo htmlspecialchars($related['name']); ?></h4>
                <p style="font-weight: bold; color: #28a745;">RM <?php echo number_format($related['price'], 2); ?></p>
                <a href="product-detail.php?id=<?php echo $related['id']; ?>" 
                   style="display: inline-block; background: #007bff; color: white; padding: 5px 10px; text-decoration: none; border-radius: 3px;">
                    View
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include 'templates/footer.php'; ?>