<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

// Check if user is admin
if (!isAdmin()) {
    header('Location: ../../login.php');
    exit();
}

// Check if ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error'] = "Product ID not provided";
    header('Location: index.php');
    exit();
}

$id = $_GET['id'];

// Get product data
$stmt = $pdo->prepare("SELECT * FROM product WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    $_SESSION['error'] = "Product not found";
    header('Location: index.php');
    exit();
}

// Get categories for dropdown
$categories = $pdo->query("SELECT * FROM category ORDER BY name")->fetchAll();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $category_id = $_POST['category_id'] ?? '';
    $price = $_POST['price'] ?? '';
    $stock = $_POST['stock_quantity'] ?? '';
    $description = trim($_POST['description'] ?? '');
    
    // Validation
    if (empty($name) || empty($category_id) || empty($price) || $stock === '' || $stock === null) {
        $error = 'All fields except image are required';
    } elseif (!is_numeric($price) || $price <= 0) {
        $error = 'Price must be a positive number';
    } elseif (!is_numeric($stock) || $stock < 0) {
        $error = 'Stock must be a non-negative number';
    } else {
        try {
            // Check if new image uploaded
            if ($_FILES['product_image']['size'] > 0) {
                // Validate image
                $check = getimagesize($_FILES["product_image"]["tmp_name"]);
                if ($check === false) {
                    $error = "File is not an image.";
                } else {
                    // Delete old image if exists
                    if (!empty($product['image_url'])) {
                        $old_image_path = "../../assets/uploads/products/" . $product['image_url'];
                        if (file_exists($old_image_path)) {
                            unlink($old_image_path);
                        }
                    }
                    
                    // Upload new image
                    $target_dir = "../../assets/uploads/products/";
                    if (!file_exists($target_dir)) {
                        mkdir($target_dir, 0777, true);
                    }
                    
                    $image_extension = strtolower(pathinfo($_FILES["product_image"]["name"], PATHINFO_EXTENSION));
                    $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
                    
                    if (!in_array($image_extension, $allowed_types)) {
                        $error = "Only JPG, JPEG, PNG & GIF files are allowed.";
                    } elseif ($_FILES["product_image"]["size"] > 2000000) {
                        $error = "File size must be less than 2MB.";
                    } else {
                        $image_filename = uniqid() . '.' . $image_extension;
                        $target_file = $target_dir . $image_filename;
                        
                        if (move_uploaded_file($_FILES["product_image"]["tmp_name"], $target_file)) {
                            // Update with new image
                            $sql = "UPDATE product SET category_id=?, name=?, description=?, price=?, stock_quantity=?, image_url=? WHERE id=?";
                            $stmt = $pdo->prepare($sql);
                            $stmt->execute([$category_id, $name, $description, $price, $stock, $image_filename, $id]);
                            $success = "Product updated successfully with new image!";
                        } else {
                            $error = "Error uploading file.";
                        }
                    }
                }
            } else {
                // Update without changing image
                $sql = "UPDATE product SET category_id=?, name=?, description=?, price=?, stock_quantity=? WHERE id=?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$category_id, $name, $description, $price, $stock, $id]);
                $success = "Product updated successfully!";
            }
            
            if ($success) {
                $_SESSION['success'] = $success;
                header('Location: index.php');
                exit();
            }
            
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

include '../../templates/header.php';
?>

<div style="max-width: 800px; margin: 0 auto;">
    <h2>Edit Product</h2>
    
    <?php if ($error): ?>
        <div style="background: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin-bottom: 15px;">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>
    
    <form method="POST" enctype="multipart/form-data" style="background: #f9f9f9; padding: 20px; border-radius: 5px;">
        <div style="margin-bottom: 15px;">
            <label style="display: block; margin-bottom: 5px; font-weight: bold;">Product Name:</label>
            <input type="text" name="name" value="<?php echo htmlspecialchars($product['name']); ?>" 
                   style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px;" required>
        </div>
        
        <div style="margin-bottom: 15px;">
            <label style="display: block; margin-bottom: 5px; font-weight: bold;">Category:</label>
            <select name="category_id" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px;" required>
                <option value="">Select Category</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?php echo $category['id']; ?>" 
                        <?php echo $category['id'] == $product['category_id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($category['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div style="margin-bottom: 15px;">
            <label style="display: block; margin-bottom: 5px; font-weight: bold;">Price (RM):</label>
            <input type="number" step="0.01" name="price" value="<?php echo $product['price']; ?>" 
                   style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px;" required>
        </div>
        
        <div style="margin-bottom: 15px;">
            <label style="display: block; margin-bottom: 5px; font-weight: bold;">Stock Quantity:</label>
            <input type="number" name="stock_quantity" value="<?php echo $product['stock_quantity']; ?>" 
                 min="0" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px;" required>
        </div>
        
        <div style="margin-bottom: 15px;">
            <label style="display: block; margin-bottom: 5px; font-weight: bold;">Description:</label>
            <textarea name="description" rows="5" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px;"><?php echo htmlspecialchars($product['description']); ?></textarea>
        </div>
        
        <div style="margin-bottom: 15px;">
            <label style="display: block; margin-bottom: 5px; font-weight: bold;">Current Image:</label>
            <?php if ($product['image_url']): ?>
                <img src="../../assets/uploads/products/<?php echo $product['image_url']; ?>" 
                     style="max-width: 200px; max-height: 200px; border: 1px solid #ddd; padding: 5px;">
            <?php else: ?>
                <p>No image</p>
            <?php endif; ?>
        </div>
        
        <div style="margin-bottom: 20px;">
            <label style="display: block; margin-bottom: 5px; font-weight: bold;">Change Image (optional):</label>
            <input type="file" name="product_image" accept="image/*">
            <small style="color: #666; display: block; margin-top: 5px;">Max size: 2MB. Allowed: JPG, PNG, GIF</small>
        </div>
        
        <div style="display: flex; gap: 10px;">
            <button type="submit" style="background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 3px; cursor: pointer;">
                Update Product
            </button>
            <a href="index.php" style="background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; border-radius: 3px;">
                Cancel
            </a>
        </div>
    </form>
</div>

<?php include '../../templates/footer.php'; ?>