<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

if (!isAdmin()) {
    header('Location: ../../login.php');
    exit();
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    // Check if category has products
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM product WHERE category_id = ?");
    $stmt->execute([$id]);
    $product_count = $stmt->fetchColumn();
    
    if ($product_count == 0) {
        $stmt = $pdo->prepare("DELETE FROM category WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['success'] = "Category deleted successfully!";
    } else {
        $_SESSION['error'] = "Cannot delete category with $product_count product(s). Remove products first.";
    }
    header('Location: index.php');
    exit();
}

// Get all categories
$categories = $pdo->query("SELECT * FROM category ORDER BY id DESC")->fetchAll();

include '../../templates/header.php';
?>

<div class="admin-header">
    <h2>Manage Categories</h2>
    <a href="add.php" class="btn-add">+ Add New Category</a>
</div>

<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-error"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
<?php endif; ?>

<table class="data-table">
    <thead>
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Description</th>
            <th>Products</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($categories)): ?>
            <tr>
                <td colspan="5" class="text-center">No categories found. <a href="add.php">Create one</a>.</td>
            </tr>
        <?php else: ?>
            <?php foreach ($categories as $cat): 
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM product WHERE category_id = ?");
                $stmt->execute([$cat['id']]);
                $product_count = $stmt->fetchColumn();
            ?>
            <tr>
                <td><?php echo $cat['id']; ?></td>
                <td><?php echo htmlspecialchars($cat['name']); ?></td>
                <td><?php echo htmlspecialchars($cat['description'] ?? '-'); ?></td>
                <td><?php echo $product_count; ?></td>
                <td>
                    <a href="edit.php?id=<?php echo $cat['id']; ?>" class="btn-edit">Edit</a>
                    <?php if ($product_count == 0): ?>
                        <a href="?delete=<?php echo $cat['id']; ?>" class="btn-delete" onclick="return confirm('Delete this category?')">Delete</a>
                    <?php else: ?>
                        <span class="text-muted" title="Has <?php echo $product_count; ?> products">Cannot delete</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php include '../../templates/footer.php'; ?>