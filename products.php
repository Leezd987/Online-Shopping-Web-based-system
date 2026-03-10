<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
include 'templates/header.php';

// Get all products
$products = $pdo->query("SELECT p.*, c.name as category_name 
                         FROM product p 
                         LEFT JOIN category c ON p.category_id = c.id 
                         ORDER BY p.id DESC")->fetchAll();
?>

<h1>Our Products</h1>

<div class="product-grid" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px;">
    <?php foreach ($products as $product): ?>
    <div style="border: 1px solid #ddd; padding: 15px; border-radius: 5px;">
        <?php if ($product['image_url']): ?>
            <img src="assets/uploads/products/<?php echo $product['image_url']; ?>" 
                 alt="<?php echo $product['name']; ?>" 
                 style="max-width: 100%; height: 200px; object-fit: cover;">
        <?php endif; ?>
        <h3><?php echo htmlspecialchars($product['name']); ?></h3>
        <p>Price: RM <?php echo number_format($product['price'], 2); ?></p>
        <p>Stock: <?php echo $product['stock_quantity']; ?></p>
        <a href="product-detail.php?id=<?php echo $product['id']; ?>" 
           style="background: #28a745; color: white; padding: 5px 10px; text-decoration: none; border-radius: 3px;">
            View Details
        </a>
    </div>
    <?php endforeach; ?>
</div>

<?php include 'templates/footer.php'; ?>