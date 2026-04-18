<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/base.php';

if (!isAdmin()) {
    header('Location: ../../login.php');
    exit();
}

// Get filter parameters
$search = $_GET['search'] ?? '';
$category_filter = $_GET['category'] ?? '';
$sort = $_GET['sort'] ?? 'id_desc';

// Get filtered products (admin sees ALL products, including out of stock)
$result = getFilteredProducts($pdo, [
    'search' => $search,
    'category' => $category_filter,
    'sort' => $sort,
    'page' => 1,
    'per_page' => 1000,
    'show_out_of_stock' => true
]);

$products = $result['products'];
$categories = getAllCategories($pdo);

$stmt = $pdo->prepare("
    SELECT p.id, p.name, p.price, p.image_url,
           SUM(o.quantity) as total_sold,
           SUM(o.quantity * o.unit_price) as total_revenue
    FROM orders o
    LEFT JOIN product p ON o.product_id = p.id
    GROUP BY o.product_id
    ORDER BY total_sold DESC
    LIMIT 5
");
$stmt->execute();
$top_products = $stmt->fetchAll();

include '../../templates/header.php';
?>

<!-- Top Selling Products Section -->
<?php if (!empty($top_products)): ?>
<div class="top-selling-section">
    <h2 class="top-selling-title">🏆 Top Selling Products</h2>
    <div class="top-selling-grid">
        <?php $rank = 1; ?>
        <?php foreach ($top_products as $product): ?>
        <div class="top-selling-card">
            <div class="top-selling-rank">
                <?php if ($rank == 1): ?>🥇
                <?php elseif ($rank == 2): ?>🥈
                <?php elseif ($rank == 3): ?>🥉
                <?php else: echo "#$rank"; endif; ?>
            </div>
            <?php if ($product['image_url']): ?>
                <img src="../../assets/uploads/products/<?php echo $product['image_url']; ?>" 
                     class="top-selling-product-img">
            <?php endif; ?>
            <div class="top-selling-product-name"><?php echo htmlspecialchars($product['name']); ?></div>
            <div class="top-selling-sold-count"><?php echo $product['total_sold']; ?> sold</div>
            <div class="top-selling-revenue">RM <?php echo number_format($product['total_revenue'], 2); ?></div>
        </div>
        <?php $rank++; ?>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<h2>Manage Products</h2>

<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-error"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
<?php endif; ?>

<!-- Search, Filter and Sort Bar -->
<div class="search-filter-bar">
    <form method="GET" action="" class="search-form">
        <div class="search-field">
            <label>Search Products:</label>
            <input type="text" name="search" placeholder="Search by name or description..." 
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
        
        <div class="sort-field">
            <label>Sort By:</label>
            <?php echo getAdminSortOptions($sort); ?>
        </div>
        
        <div>
            <button type="submit" class="btn-search">Apply</button>
            <?php if ($search || $category_filter || $sort != 'id_desc'): ?>
                <a href="index.php" class="btn-clear">Clear</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="results-summary">
    <p>Showing <strong><?php echo count($products); ?></strong> products</p>
</div>

<a href="add.php" class="btn-add">+ Add New Product</a>

<table class="data-table">
    <thead>
        <tr>
            <th>ID</th>
            <th>Image</th>
            <th>Name</th>
            <th>Category</th>
            <th>Price (RM)</th>
            <th>Stock</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($products)): ?>
            <tr class="empty-row">
                <td colspan="7">No products found<?php if($search) echo " matching '$search'"; ?>.</td>
            </tr>
        <?php else: ?>
            <?php foreach ($products as $product): ?>
            <tr>
                <td><?php echo $product['id']; ?></td>
                <td>
                    <?php if ($product['image_url']): ?>
                        <img src="../../assets/uploads/products/<?php echo $product['image_url']; ?>" class="thumb-image">
                    <?php endif; ?>
                </td>
                <td><?php echo htmlspecialchars($product['name']); ?></td>
                <td><?php echo htmlspecialchars($product['category_name']); ?></td>
                <td><?php echo formatPrice($product['price']); ?></td>
                <td class="stock-cell stock-<?php echo $product['stock_quantity'] < 5 ? 'low' : 'normal'; ?>">
                    <?php echo $product['stock_quantity']; ?>
                    <?php if ($product['stock_quantity'] < 5 && $product['stock_quantity'] > 0): ?>
                        (Low Stock!)
                    <?php endif; ?>
                </td>
                <td>
                    <a href="edit.php?id=<?php echo $product['id']; ?>" class="btn-edit">Edit</a>
                    <a href="delete.php?id=<?php echo $product['id']; ?>" 
                       onclick="return confirm('Are you sure?')"
                       class="btn-delete">Delete</a>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php include '../../templates/footer.php'; ?>