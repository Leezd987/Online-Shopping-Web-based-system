<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

if (!isAdmin()) {
    header('Location: ../../login.php');
    exit();
}

// Get all products with category names
$sql = "SELECT p.*, c.name as category_name 
        FROM product p 
        LEFT JOIN category c ON p.category_id = c.id 
        ORDER BY p.id DESC";
$products = $pdo->query($sql)->fetchAll();
?>

<?php include '../../templates/header.php'; ?>

<h2>Manage Products</h2>

<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
<?php endif; ?>

<a href="add.php" class="btn btn-success mb-3">Add New Product</a>

<table class="table table-bordered">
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
        <?php foreach ($products as $product): ?>
        <tr>
            <td><?php echo $product['id']; ?></td>
            <td>
                <?php if ($product['image_url']): ?>
                    <img src="../../assets/uploads/products/<?php echo $product['image_url']; ?>" 
                         alt="<?php echo $product['name']; ?>" 
                         style="max-width: 50px;">
                <?php endif; ?>
            </td>
            <td><?php echo htmlspecialchars($product['name']); ?></td>
            <td><?php echo htmlspecialchars($product['category_name']); ?></td>
            <td>RM <?php echo number_format($product['price'], 2); ?></td>
            <td><?php echo $product['stock_quantity']; ?></td>
            <td>
                <a href="edit.php?id=<?php echo $product['id']; ?>" class="btn btn-sm btn-primary">Edit</a>
                <a href="delete.php?id=<?php echo $product['id']; ?>" 
                   class="btn btn-sm btn-danger" 
                   onclick="return confirm('Are you sure?')">Delete</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php include '../../templates/footer.php'; ?>