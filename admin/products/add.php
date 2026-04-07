<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/cart_helper.php';

// Check if user is admin
if (!isAdmin()) {
    header('Location: ../../login.php');
    exit();
}

// Get categories for dropdown
$categories = $pdo->query("SELECT * FROM category ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $category_id = $_POST['category_id'];
    $price = $_POST['price'];
    $stock = $_POST['stock_quantity'];
    $description = $_POST['description'];
    
    // Handle image upload
    $target_dir = "../../assets/uploads/products/";
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    $image_extension = pathinfo($_FILES["product_image"]["name"], PATHINFO_EXTENSION);
    $image_filename = uniqid() . '.' . $image_extension;
    $target_file = $target_dir . $image_filename;
    
    // Validate image
    $check = getimagesize($_FILES["product_image"]["tmp_name"]);
    if ($check !== false) {
        if (move_uploaded_file($_FILES["product_image"]["tmp_name"], $target_file)) {
            // Save to database
            $sql = "INSERT INTO product (category_id, name, description, price, stock_quantity, image_url) 
                    VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$category_id, $name, $description, $price, $stock, $image_filename]);
            
            $_SESSION['success'] = "Product added successfully!";
            header("Location: index.php");
            exit();
        }
    }
}
?>

<?php include '../../templates/header.php'; ?>

<h2>Add New Product</h2>

<form method="POST" enctype="multipart/form-data">
    <div class="form-group">
        <label>Product Name:</label>
        <input type="text" name="name" class="form-control" required>
    </div>
    
    <div class="form-group">
        <label>Category:</label>
        <select name="category_id" class="form-control" required>
            <option value="">Select Category</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?php echo $category['id']; ?>">
                    <?php echo htmlspecialchars($category['name']); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    
    <div class="form-group">
        <label>Price (RM):</label>
        <input type="number" step="0.01" name="price" class="form-control" required>
    </div>
    
    <div class="form-group">
        <label>Stock Quantity:</label>
        <input type="number" name="stock_quantity" class="form-control" required min="0">
    </div>
    
    <div class="form-group">
        <label>Description:</label>
        <textarea name="description" class="form-control" rows="5"></textarea>
    </div>
    
    <div class="form-group">
        <label>Product Image:</label>
        <input type="file" name="product_image" accept="image/*" class="form-control" required>
        <small>Max size: 2MB. Allowed: JPG, PNG, GIF</small>
    </div>
    
    <button type="submit" class="btn btn-primary">Add Product</button>
    <a href="index.php" class="btn btn-secondary">Cancel</a>
</form>

<?php include '../../templates/footer.php'; ?>