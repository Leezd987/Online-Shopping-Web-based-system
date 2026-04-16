<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/base.php';

// Get filter parameters
$search = $_GET['search'] ?? '';
$category_filter = $_GET['category'] ?? '';
$min_price = $_GET['min_price'] ?? '';
$max_price = $_GET['max_price'] ?? '';
$sort = $_GET['sort'] ?? 'name_asc';
$page = (int)($_GET['page'] ?? 1);

// Get filtered products
$result = getFilteredProducts($pdo, [
    'search' => $search,
    'category' => $category_filter,
    'min_price' => $min_price,
    'max_price' => $max_price,
    'sort' => $sort,
    'page' => $page,
    'per_page' => 12,
    'show_out_of_stock' => false
]);

$products = $result['products'];
$total_products = $result['total'];
$total_pages = $result['total_pages'];
$current_page = $result['current_page'];

// Get categories
$categories = getAllCategories($pdo);

// get user wishlist data (when login in)
$wishlistIds = [];
if(isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT product_id FROM wishlist WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $wishlistIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
}

include 'templates/header.php';
?>

<h1>Our Products</h1>

<!-- Filter Bar -->
<div class="filter-bar">
    <form method="GET" action="" class="search-form">
        <div class="search-field">
            <label>Search:</label>
            <input type="text" name="search" placeholder="Search products..." 
                   value="<?php echo htmlspecialchars($search); ?>" class="form-control">
        </div>
        
        <div class="category-field">
            <label>Category:</label>
            <select name="category" class="form-control">
                <option value="">All Categories</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?php echo $category['id']; ?>" 
                        <?php echo $category_filter == $category['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($category['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="price-field">
            <label>Min Price (RM):</label>
            <input type="number" name="min_price" placeholder="0" step="100"  min="0"
                   value="<?php echo htmlspecialchars($min_price); ?>" class="form-control">
        </div>
        
        <div class="price-field">
            <label>Max Price (RM):</label>
            <input type="number" name="max_price" placeholder="5000" step="100"  min="0"
                   value="<?php echo htmlspecialchars($max_price); ?>" class="form-control">
        </div>
        
        <div class="sort-field">
            <label>Sort By:</label>
            <?php echo getSortOptions($sort); ?>
        </div>
        
        <div class="filter-buttons">
            <button type="submit" class="btn btn-primary">Apply</button>
            <a href="products.php" class="btn btn-secondary">Clear</a>
        </div>
    </form>
</div>

<!-- Results -->
<div class="results-header">
    <div class="results-summary">
        <p>Showing <strong><?php echo count($products); ?></strong> of <strong><?php echo $total_products; ?></strong> products</p>
    </div>
</div>

<!-- Product Grid -->
<?php if (empty($products)): ?>
    <div class="no-products">
        <h3>No products found</h3>
        <p>Try adjusting your filters.</p>
        <a href="products.php" class="btn btn-primary">Clear all filters</a>
    </div>
<?php else: ?>
    <div class="product-grid">
        <?php foreach ($products as $product): ?>
        <?php
        // wishlist
        $isInWishlist = in_array($product['id'], $wishlistIds);
        $starSymbol = $isInWishlist ? '★' : '☆';
        ?>
        <div class="product-card">
            <?php if ($product['image_url']): ?>
                <img src="assets/uploads/products/<?php echo $product['image_url']; ?>" 
                     alt="<?php echo $product['name']; ?>">
            <?php endif; ?>
            <h3><?php echo htmlspecialchars($product['name']); ?></h3>
            <p class="product-category"><?php echo htmlspecialchars($product['category_name']); ?></p>
            <p class="product-price"><?php echo formatPrice($product['price']); ?></p>
            <?php $stock = getStockStatus($product['stock_quantity']); ?>
            <p class="product-stock" style="color: <?php echo $stock['color']; ?>">
                Stock: <?php echo $product['stock_quantity']; ?> units
            </p>
            <a href="product-detail.php?id=<?php echo $product['id']; ?>" class="btn-view">View Details</a>
            <?php if ($product['stock_quantity'] > 0 && isset($_SESSION['user_id'])): ?>
                <form class="add-to-cart-form" action="member/cart/add.php" method="post" style="display: inline-block;">
                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                    <input type="hidden" name="quantity" value="1">
                    <button type="submit" class="btn-cart">Add to Cart</button>
                </form>

            <!-- wishlist button -->
            <a href="javascript:void(0)"
                class="wishlist-star"
                data-product-id="<?= $product['id'] ?>"
                style="display: inline-block; margin-left: 10px; text-decoration: none; font-size: 28px; color: #ffc107;">
                <?= $starSymbol ?>
            </a>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
    
    <?php 
    // Build pagination params
    $pagination_params = $_GET;
    unset($pagination_params['page']);
    echo getPagination($current_page, $total_pages, $pagination_params);
    ?>
<?php endif; ?>

<?php include 'templates/footer.php'; ?>