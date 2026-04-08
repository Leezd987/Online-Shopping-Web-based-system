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
    'per_page' => 1000, // Show all for admin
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

<?php if (!empty($top_products)): ?>
<div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 10px; padding: 20px; margin-bottom: 30px; color: white;">
    <h2 style="margin: 0 0 15px 0; color: white;">🏆 Top Selling Products</h2>
    <div style="display: grid; grid-template-columns: repeat(5, 1fr); gap: 15px;">
        <?php $rank = 1; ?>
        <?php foreach ($top_products as $product): ?>
        <div style="background: rgba(255,255,255,0.15); border-radius: 8px; padding: 12px; text-align: center;">
            <div style="font-size: 28px; margin-bottom: 5px;">
                <?php if ($rank == 1): ?>🥇
                <?php elseif ($rank == 2): ?>🥈
                <?php elseif ($rank == 3): ?>🥉
                <?php else: echo "#$rank"; endif; ?>
            </div>
            <?php if ($product['image_url']): ?>
                <img src="../../assets/uploads/products/<?php echo $product['image_url']; ?>" 
                     style="width: 60px; height: 60px; object-fit: cover; border-radius: 50%; margin: 5px 0;">
            <?php endif; ?>
            <div style="font-weight: bold; font-size: 13px;"><?php echo htmlspecialchars($product['name']); ?></div>
            <div style="font-size: 18px; font-weight: bold;"><?php echo $product['total_sold']; ?> sold</div>
            <div style="font-size: 12px; opacity: 0.8;">RM <?php echo number_format($product['total_revenue'], 2); ?></div>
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
            <tr><td colspan="7" style="text-align: center;">No products found<?php if($search) echo " matching '$search'"; ?>.</td></tr>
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
                <td>
                    <span style="color: <?php echo $product['stock_quantity'] < 5 ? '#dc3545' : '#28a745'; ?>">
                        <?php echo $product['stock_quantity']; ?>
                        <?php if ($product['stock_quantity'] < 5 && $product['stock_quantity'] > 0): ?>
                            (Low Stock!)
                        <?php endif; ?>
                    </span>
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