<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/base.php';

// Handle review submission - must be before any HTML output
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    $id = $_GET['id'] ?? 0;
    if (!isLoggedIn()) {
        $_SESSION['review_error'] = 'Please login to leave a review.';
    } else {
        $rating = (int)$_POST['rating'];
        $review_text = trim($_POST['review']);
        
        if ($rating >= 1 && $rating <= 5 && !empty($review_text)) {
            $stmt = $pdo->prepare("INSERT INTO reviews (product_id, user_id, rating, review) VALUES (?, ?, ?, ?)");
            if ($stmt->execute([$id, $_SESSION['user_id'], $rating, $review_text])) {
                $_SESSION['review_success'] = 'Thank you for your review!';
            } else {
                $_SESSION['review_error'] = 'Failed to submit review. Please try again.';
            }
        } else {
            $_SESSION['review_error'] = 'Please provide a rating (1-5) and review text.';
        }
    }
    header('Location: product-detail.php?id=' . $id);
    exit();
}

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

if (!$product) {
    $_SESSION['error'] = "Product not found";
    header('Location: products.php');
    exit();
}


// Check if user has already add the product into wishlist
$isInWishlist = false;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$_SESSION['user_id'], $product['id']]);
    $isInWishlist = $stmt->fetchColumn() > 0;
}
$starSymbol = $isInWishlist ? '★' : '☆';

// Get related products
$stmt = $pdo->prepare("SELECT * FROM product 
                       WHERE category_id = ? AND id != ? 
                       LIMIT 8");
$stmt->execute([$product['category_id'], $id]);
$related_products = $stmt->fetchAll();

// Get average rating and total reviews
$stmt = $pdo->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as total_reviews FROM reviews WHERE product_id = ?");
$stmt->execute([$product['id']]);
$rating_data = $stmt->fetch();

// Get all reviews
$stmt = $pdo->prepare("SELECT r.*, u.username, u.full_name FROM reviews r LEFT JOIN user u ON r.user_id = u.id WHERE r.product_id = ? ORDER BY r.created_at DESC");
$stmt->execute([$product['id']]);
$reviews = $stmt->fetchAll();

// Function to display stars
function displayStars($rating) {
    $stars = '';
    for ($i = 1; $i <= 5; $i++) {
        $stars .= ($i <= $rating)
            ? '<span class="star-filled">★</span>'
            : '<span class="star-empty">☆</span>';
    }
    return $stars;
}

include 'templates/header.php';
?>

<div style="max-width: 1200px; margin: 0 auto;">

    <!-- Breadcrumb -->
    <div class="breadcrumb">
        <a href="index.php">Home</a> &gt;
        <a href="products.php">Products</a> &gt;
        <a href="products.php?category=<?php echo $product['category_id']; ?>">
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
            <h1 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h1>
            <span class="product-category-badge"><?php echo htmlspecialchars($product['category_name']); ?></span>
            <span class="price-large">RM <?php echo number_format($product['price'], 2); ?></span>
            <span class="stock-in-stock">In Stock</span>
            <div class="description">
                <h3>Description:</h3>
                <p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
            </div>

            <!-- Add to cart -->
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

                        <!-- Wishlist star icon -->
                        <span class="wishlist-star" data-product-id="<?= $product['id'] ?>">
                            <?= $starSymbol ?>
                        </span>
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
                                var cartCountSpan = document.getElementById('cart-count');
                                if (cartCountSpan && result.body.cart_count !== undefined) {
                                    cartCountSpan.textContent = result.body.cart_count;
                                }
                            } else {
                                messageDiv.textContent = result.body.message;
                                messageDiv.className = 'alert-error';
                                messageDiv.style.display = 'block';
                            }
                            setTimeout(function() { messageDiv.style.display = 'none'; }, 3000);
                        })
                        .catch(function() {
                            messageDiv.textContent = 'Network error. Please try again.';
                            messageDiv.className = 'alert-error';
                            messageDiv.style.display = 'block';
                            setTimeout(function() { messageDiv.style.display = 'none'; }, 3000);
                        })
                        .finally(function() {
                            btn.disabled = false;
                            btn.textContent = 'Add to Cart';
                        });
                    });
                    </script>

                <?php else: ?>
                    <div class="login-to-cart">
                        <p>Please <a href="login.php">login</a> to add items to your cart.</p>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="out-of-stock">
                    <p>Sorry, this product is currently out of stock.</p>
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

    <!-- Reviews Section -->
    <div class="reviews-section">
        <h2>⭐ Customer Reviews</h2>

        <!-- Alert messages -->
        <?php if (isset($_SESSION['review_success'])): ?>
            <div class="alert-success"><?php echo $_SESSION['review_success']; unset($_SESSION['review_success']); ?></div>
        <?php endif; ?>
        <?php if (isset($_SESSION['review_error'])): ?>
            <div class="alert-error"><?php echo $_SESSION['review_error']; unset($_SESSION['review_error']); ?></div>
        <?php endif; ?>

        <!-- Rating Summary -->
        <div class="rating-summary">
            <div class="rating-average">
                <div class="rating-number"><?php echo number_format($rating_data['avg_rating'] ?? 0, 1); ?></div>
                <div><?php echo displayStars(round($rating_data['avg_rating'] ?? 0)); ?></div>
                <div class="rating-count">Based on <?php echo $rating_data['total_reviews'] ?? 0; ?> reviews</div>
            </div>
            <div class="rating-bars">
                <?php for ($i = 5; $i >= 1; $i--):
                    $count = $pdo->prepare("SELECT COUNT(*) as cnt FROM reviews WHERE product_id = ? AND rating = ?");
                    $count->execute([$product['id'], $i]);
                    $cnt = $count->fetch()['cnt'];
                    $percentage = ($rating_data['total_reviews'] > 0) ? ($cnt / $rating_data['total_reviews'] * 100) : 0;
                ?>
                <div class="rating-bar-row">
                    <span class="rating-bar-label"><?php echo $i; ?> ★</span>
                    <div class="rating-bar-track">
                        <div class="rating-bar-fill" style="width: <?php echo $percentage; ?>%;"></div>
                    </div>
                    <span class="rating-bar-count"><?php echo $cnt; ?></span>
                </div>
                <?php endfor; ?>
            </div>
        </div>

        <!-- Write Review Form -->
        <?php if (isLoggedIn() && $_SESSION['user_role'] == 'member'): ?>
        <div class="review-form-box">
            <h3>Write a Review</h3>
            <form method="POST">
                <div class="form-group">
                    <label>Your Rating:</label>
                    <select name="rating" required class="form-control" style="width: auto;">
                        <option value="">Select Rating</option>
                        <option value="5">★★★★★ (5 stars - Excellent)</option>
                        <option value="4">★★★★☆ (4 stars - Good)</option>
                        <option value="3">★★★☆☆ (3 stars - Average)</option>
                        <option value="2">★★☆☆☆ (2 stars - Poor)</option>
                        <option value="1">★☆☆☆☆ (1 star - Very Poor)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Your Review:</label>
                    <textarea name="review" rows="4" required placeholder="Share your experience with this product..."
                              class="form-control"></textarea>
                </div>
                <button type="submit" name="submit_review" class="btn btn-success">Submit Review</button>
            </form>
        </div>
        <?php elseif (!isLoggedIn()): ?>
        <div class="login-to-review">
            <p>Please <a href="login.php">login</a> to leave a review.</p>
        </div>
        <?php endif; ?>

        <!-- All Reviews List -->
        <div class="reviews-list">
            <h3>All Reviews (<?php echo count($reviews); ?>)</h3>
            <?php if (empty($reviews)): ?>
                <p class="no-reviews">No reviews yet. Be the first to review this product!</p>
            <?php else: ?>
                <?php foreach ($reviews as $review): ?>
                <div class="review-item">
                    <div class="review-header">
                        <div>
                            <strong><?php echo htmlspecialchars($review['username'] ?? 'Anonymous'); ?></strong>
                            <div><?php echo displayStars($review['rating']); ?></div>
                        </div>
                        <div class="review-date"><?php echo date('d M Y', strtotime($review['created_at'])); ?></div>
                    </div>
                    <p class="review-text"><?php echo nl2br(htmlspecialchars($review['review'])); ?></p>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Related Products -->
    <?php echo renderProductSlider($related_products, 'Related Products', 4); ?>

</div>

<?php include 'templates/footer.php'; ?>