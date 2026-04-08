<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/base.php';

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
                       LIMIT 8");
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
            <div class="product-detail-layout">
            <div class="product-image">
                <img src="assets/uploads/products/<?php echo $product['image_url']; ?>" 
                     alt="<?php echo htmlspecialchars($product['name']); ?>">
            </div>
            <div class="product-info">
                <h1 class="product-title"><?php echo $product['name']; ?></h1>
                <span class="product-category-badge"><?php echo $product['category_name']; ?></span>
                <span class="price-large">RM <?php echo number_format($product['price'], 2); ?></span>
                <span class="stock-in-stock">In Stock</span>
                <div class="description">
                    <h3>Description:</h3>
                    <p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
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
        
            </div>
        </div>
        
        
            <!-- YouTube Video -->
            <?php if (!empty($product['youtube_url'])): ?>
                <div class="product-video">
                    <h3>Product Video</h3>
                    <div class="video-container">
                        <?php
                        // Extract YouTube video ID from URL
                        $youtube_id = '';
                        if (preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([a-zA-Z0-9_-]+)/', $product['youtube_url'], $matches)) {
                            $youtube_id = $matches[1];
                        }
                        ?>
                        <iframe width="100%" height="400" 
                                src="https://www.youtube.com/embed/<?php echo $youtube_id; ?>"
                                frameborder="0" 
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                                allowfullscreen>
                        </iframe>
                    </div>
                </div>
            <?php endif; ?>        
   <!-- Related products slider -->
    <?php 
    require_once 'includes/base.php';
    echo renderProductSlider($related_products, 'Related Products', 4);
    ?>
    </div>

<?php include 'templates/footer.php'; ?>