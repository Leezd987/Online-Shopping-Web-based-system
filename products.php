<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

// Handle search
$search = $_GET['search'] ?? '';
$category_filter = $_GET['category'] ?? '';

// Build query with search
$sql = "SELECT p.*, c.name as category_name 
        FROM product p 
        LEFT JOIN category c ON p.category_id = c.id
        WHERE p.stock_quantity > 0"; // Only show in-stock products
$params = [];

if (!empty($search)) {
    $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($category_filter)) {
    $sql .= " AND p.category_id = ?";
    $params[] = $category_filter;
}

$sql .= " ORDER BY p.name";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Get categories for filter dropdown (only those with products)
$categories = $pdo->query("SELECT DISTINCT c.* FROM category c 
                           JOIN product p ON c.id = p.category_id 
                           WHERE p.stock_quantity > 0
                           ORDER BY c.name")->fetchAll();

include 'templates/header.php';
?>

<h1>Our Products</h1>

<!-- Search and Filter Bar -->
<div style="background: #f8f9fa; padding: 15px; border-radius: 5px; margin-bottom: 30px;">
    <form method="GET" action="" style="display: flex; gap: 10px; align-items: flex-end;">
        <div style="flex: 2;">
            <label style="display: block; margin-bottom: 5px; font-weight: bold;">Search Products:</label>
            <input type="text" name="search" placeholder="Search by name or description..." 
                   value="<?php echo htmlspecialchars($search); ?>"
                   style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px;">
        </div>
        
        <div style="flex: 1;">
            <label style="display: block; margin-bottom: 5px; font-weight: bold;">Category:</label>
            <select name="category" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px;">
                <option value="">All Categories</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?php echo $category['id']; ?>" 
                        <?php echo $category_filter == $category['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($category['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div>
            <button type="submit" style="background: #007bff; color: white; padding: 8px 20px; border: none; border-radius: 3px; cursor: pointer;">
                Search
            </button>
            <?php if ($search || $category_filter): ?>
                <a href="products.php" style="background: #6c757d; color: white; padding: 8px 20px; text-decoration: none; border-radius: 3px; display: inline-block;">
                    Clear
                </a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Results Summary -->
<div style="margin-bottom: 20px;">
    <p>Showing <strong><?php echo count($products); ?></strong> products</p>
</div>

<!-- Product Grid -->
<?php if (empty($products)): ?>
    <div style="text-align: center; padding: 50px; background: #f8f9fa; border-radius: 5px;">
        <h3>No products found</h3>
        <p>Try adjusting your search or filter criteria.</p>
        <a href="products.php" style="color: #007bff;">View all products</a>
    </div>
<?php else: ?>
    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px;">
        <?php foreach ($products as $product): ?>
        <div style="border: 1px solid #ddd; border-radius: 5px; padding: 15px;">
            <?php if ($product['image_url']): ?>
                <img src="assets/uploads/products/<?php echo $product['image_url']; ?>" 
                     alt="<?php echo $product['name']; ?>" 
                     style="width: 100%; height: 200px; object-fit: cover; border-radius: 5px;">
            <?php endif; ?>
            
            <h3 style="margin: 10px 0;"><?php echo htmlspecialchars($product['name']); ?></h3>
            
            <p style="color: #666; font-size: 14px;">
                Category: <?php echo htmlspecialchars($product['category_name']); ?>
            </p>
            
            <p style="font-size: 20px; font-weight: bold; color: #28a745;">
                RM <?php echo number_format($product['price'], 2); ?>
            </p>
            
            <p style="color: <?php echo $product['stock_quantity'] > 10 ? '#28a745' : ($product['stock_quantity'] > 0 ? '#ffc107' : '#dc3545'); ?>">
                Stock: <?php echo $product['stock_quantity']; ?> units
            </p>
            
            <a href="product-detail.php?id=<?php echo $product['id']; ?>" 
               style="display: inline-block; background: #007bff; color: white; padding: 8px 15px; text-decoration: none; border-radius: 3px; margin-top: 10px;">
                View Details
            </a>
            
            <?php if ($product['stock_quantity'] > 0 && isset($_SESSION['user_id'])): ?>
                <form class="add-to-cart-form" action="member/cart/add.php" method="post" style="display: inline-block; margin-top: 10px; margin-left: 5px;">
            <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
            <input type="hidden" name="quantity" value="1">
            <button type="submit" style="background: #28a745; color: white; padding: 8px 15px; border: none; border-radius: 3px; cursor: pointer;">
                Add to Cart
    </button>
</form>
                </a>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include 'templates/footer.php'; ?>