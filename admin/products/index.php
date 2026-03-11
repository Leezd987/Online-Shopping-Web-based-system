<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

if (!isAdmin()) {
    header('Location: ../../login.php');
    exit();
}

// Handle search
$search = $_GET['search'] ?? '';
$category_filter = $_GET['category'] ?? '';

// Build query with search
$sql = "SELECT p.*, c.name as category_name 
        FROM product p 
        LEFT JOIN category c ON p.category_id = c.id";
$params = [];

$where_clauses = [];
if (!empty($search)) {
    $where_clauses[] = "(p.name LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($category_filter)) {
    $where_clauses[] = "p.category_id = ?";
    $params[] = $category_filter;
}

if (!empty($where_clauses)) {
    $sql .= " WHERE " . implode(" AND ", $where_clauses);
}

$sql .= " ORDER BY p.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Get categories for filter dropdown
$categories = $pdo->query("SELECT * FROM category ORDER BY name")->fetchAll();

include '../../templates/header.php';
?>

<h2>Manage Products</h2>

<?php if (isset($_SESSION['success'])): ?>
    <div style="background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin-bottom: 15px;">
        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
    </div>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
    <div style="background: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin-bottom: 15px;">
        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
    </div>
<?php endif; ?>

<!-- Search and Filter Bar -->
<div style="background: #f8f9fa; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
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
                <a href="index.php" style="background: #6c757d; color: white; padding: 8px 20px; text-decoration: none; border-radius: 3px; display: inline-block;">
                    Clear
                </a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Results Summary -->
<div style="margin-bottom: 15px;">
    <p>Showing <strong><?php echo count($products); ?></strong> products</p>
</div>

<a href="add.php" style="background: #28a745; color: white; padding: 10px 15px; text-decoration: none; border-radius: 3px; display: inline-block; margin-bottom: 20px;">
    + Add New Product
</a>

<table style="width: 100%; border-collapse: collapse;">
    <thead>
        <tr style="background: #f2f2f2;">
            <th style="padding: 10px; border: 1px solid #ddd; text-align: left;">ID</th>
            <th style="padding: 10px; border: 1px solid #ddd; text-align: left;">Image</th>
            <th style="padding: 10px; border: 1px solid #ddd; text-align: left;">Name</th>
            <th style="padding: 10px; border: 1px solid #ddd; text-align: left;">Category</th>
            <th style="padding: 10px; border: 1px solid #ddd; text-align: left;">Price (RM)</th>
            <th style="padding: 10px; border: 1px solid #ddd; text-align: left;">Stock</th>
            <th style="padding: 10px; border: 1px solid #ddd; text-align: left;">Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($products)): ?>
            <tr>
                <td colspan="7" style="padding: 20px; text-align: center; border: 1px solid #ddd;">
                    No products found matching your search.
                </td>
            </tr>
        <?php else: ?>
            <?php foreach ($products as $product): ?>
            <tr>
                <td style="padding: 10px; border: 1px solid #ddd;"><?php echo $product['id']; ?></td>
                <td style="padding: 10px; border: 1px solid #ddd;">
                    <?php if ($product['image_url']): ?>
                        <img src="../../assets/uploads/products/<?php echo $product['image_url']; ?>" 
                             alt="<?php echo $product['name']; ?>" 
                             style="max-width: 50px; max-height: 50px;">
                    <?php endif; ?>
                </td>
                <td style="padding: 10px; border: 1px solid #ddd;"><?php echo htmlspecialchars($product['name']); ?></td>
                <td style="padding: 10px; border: 1px solid #ddd;"><?php echo htmlspecialchars($product['category_name']); ?></td>
                <td style="padding: 10px; border: 1px solid #ddd;">RM <?php echo number_format($product['price'], 2); ?></td>
                <td style="padding: 10px; border: 1px solid #ddd;"><?php echo $product['stock_quantity']; ?></td>
                <td style="padding: 10px; border: 1px solid #ddd;">
                    <a href="edit.php?id=<?php echo $product['id']; ?>" 
                       style="color: #007bff; text-decoration: none; margin-right: 10px;">Edit</a>
                    <a href="delete.php?id=<?php echo $product['id']; ?>" 
                       onclick="return confirm('Are you sure you want to delete this product?')"
                       style="color: #dc3545; text-decoration: none;">Delete</a>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php include '../../templates/footer.php'; ?>