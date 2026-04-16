<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

if (!isAdmin()) {
    header('Location: ../../login.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    
    if (empty($name)) {
        $error = "Category name is required.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO category (name, description) VALUES (?, ?)");
        $stmt->execute([$name, $description]);
        $_SESSION['success'] = "Category added successfully!";
        header('Location: index.php');
        exit();
    }
}

include '../../templates/header.php';
?>

<div class="form-container">
    <h2>Add New Category</h2>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <form method="POST" class="form-card">
        <div class="form-group">
            <label>Category Name <span class="required">*</span></label>
            <input type="text" name="name" class="form-control" required>
        </div>
        
        <div class="form-group">
            <label>Description</label>
            <textarea name="description" class="form-control" rows="4" placeholder="Optional description"></textarea>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn-submit">Add Category</button>
            <a href="index.php" class="btn-cancel">Cancel</a>
        </div>
    </form>
</div>

<?php include '../../templates/footer.php'; ?>