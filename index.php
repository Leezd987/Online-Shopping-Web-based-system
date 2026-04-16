<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';


// Get featured products
$stmt = $pdo->prepare("SELECT p.*, c.name as category_name 
                       FROM product p 
                       LEFT JOIN category c ON p.category_id = c.id 
                       WHERE p.stock_quantity > 0 AND p.is_featured = TRUE 
                       LIMIT 6");
$stmt->execute();
$featured_products = $stmt->fetchAll();

// Get slides with product data
$slides = $pdo->query("SELECT s.*, p.name as product_name, p.price, p.image_url as product_image, p.category_id
                       FROM slides s
                       LEFT JOIN product p ON s.product_id = p.id
                       WHERE s.is_active = 1 
                       ORDER BY s.sort_order")->fetchAll();

include 'templates/header.php';
?>

<!-- ===== PRODUCT SLIDER (only shows if slides exist) ===== -->
<?php if (!empty($slides)): ?>
<div class="hero-slider">
    <div class="slider-container">
        <?php foreach ($slides as $index => $slide): ?>
            <div class="slide <?php echo $index === 0 ? 'active' : ''; ?>">
                <div class="slide-product">
                    <?php if ($slide['product_image']): ?>
                        <img src="assets/uploads/products/<?php echo $slide['product_image']; ?>" 
                             alt="<?php echo htmlspecialchars($slide['product_name']); ?>"
                             class="slide-product-img">
                    <?php endif; ?>
                    <div class="slide-product-info">
                        <h2><?php echo htmlspecialchars($slide['title']); ?></h2>
                        <p class="slide-subtitle"><?php echo htmlspecialchars($slide['subtitle']); ?></p>
                        <?php if ($slide['product_name']): ?>
                            <div class="slide-product-details">
                                <p class="product-name"><?php echo htmlspecialchars($slide['product_name']); ?></p>
                                <p class="product-price">RM <?php echo number_format($slide['price'], 2); ?></p>
                            </div>
                        <?php endif; ?>
                        <a href="<?php echo $slide['button_link']; ?>" class="btn btn-primary btn-lg">
                            <?php echo htmlspecialchars($slide['button_text']); ?>
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        
        <button class="slider-prev" id="sliderPrev">❮</button>
        <button class="slider-next" id="sliderNext">❯</button>
        
        <div class="slider-dots">
            <?php foreach ($slides as $index => $slide): ?>
                <span class="dot <?php echo $index === 0 ? 'active' : ''; ?>" data-slide="<?php echo $index; ?>"></span>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>
<!-- Background Video Section -->
<div class="video-background-section">
    <div class="video-overlay"></div>
    <video class="bg-video" autoplay muted loop playsinline>
        <source src="assets/videos/promo.mp4" type="video/mp4">
        Your browser does not support HTML5 video.
    </video>
    <div class="video-content">
        <h2>Newest Edge in Technology</h2>
        <p></p>
        <p>DualSense Edge Controller</p>
        <a href="product-detail.php?id=29" class="btn btn-primary btn-lg">Shop Now</a>
    </div>
</div>
<!-- Categories Section -->
<div class="categories-section">
    <h2 class="section-title">Shop by Category</h2>
    <div class="categories-grid">
        <?php
        $categories = $pdo->query("SELECT * FROM category LIMIT 4")->fetchAll();
        $icons = ['📱', '🎧', '🎮', '⌚'];
        foreach ($categories as $index => $category):
        ?>
        <a href="products.php?category=<?php echo $category['id']; ?>" class="category-card">
            <div class="category-icon"><?php echo $icons[$index] ?? '📦'; ?></div>
            <h3><?php echo htmlspecialchars($category['name']); ?></h3>
            <span class="shop-btn">Shop Now →</span>
        </a>
        <?php endforeach; ?>
    </div>
</div>

<!-- Featured Products Section -->
<div class="featured-section">
    <h2 class="section-title">Featured Products</h2>
    <div class="featured-grid">
        <?php foreach ($featured_products as $product): ?>
        <div class="featured-card">
            <?php if ($product['image_url']): ?>
                <img src="assets/uploads/products/<?php echo $product['image_url']; ?>" 
                     alt="<?php echo $product['name']; ?>">
            <?php endif; ?>
            <h3><?php echo htmlspecialchars($product['name']); ?></h3>
            <p class="category"><?php echo htmlspecialchars($product['category_name']); ?></p>
            <p class="price">RM <?php echo number_format($product['price'], 2); ?></p>
            <a href="product-detail.php?id=<?php echo $product['id']; ?>" class="btn btn-primary btn-sm">View Details</a>
        </div>
        <?php endforeach; ?>
    </div>
    <div class="view-all">
        <a href="products.php" class="btn btn-secondary">View All Products →</a>
    </div>
</div>

<!-- Benefits Section -->
<div class="benefits-section">
    <div class="benefits-grid">
        <div class="benefit-card">
            <div class="benefit-icon">🚚</div>
            <h4>Free Shipping</h4>
            <p>On All orders </p>
        </div>
        <div class="benefit-card">
            <div class="benefit-icon">🛡️</div>
            <h4>Warranty</h4>
            <p>1 year official warranty</p>
        </div>
        <div class="benefit-card">
            <div class="benefit-icon">💳</div>
            <h4>Secure Payment</h4>
            <p>100% secure transactions</p>
        </div>
        <div class="benefit-card">
            <div class="benefit-icon">🔄</div>
            <h4>Easy Returns</h4>
            <p>7 days return policy</p>
        </div>
    </div>
</div>

<?php include 'templates/footer.php'; ?>