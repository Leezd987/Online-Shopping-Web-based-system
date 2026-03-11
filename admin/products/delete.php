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

try {
    // Start transaction
    $pdo->beginTransaction();
    
    // First, get the image filename to delete the file
    $stmt = $pdo->prepare("SELECT image_url FROM product WHERE id = ?");
    $stmt->execute([$id]);
    $product = $stmt->fetch();
    
    if ($product) {
        // Delete the image file if it exists
        if (!empty($product['image_url'])) {
            $image_path = "../../assets/uploads/products/" . $product['image_url'];
            if (file_exists($image_path)) {
                unlink($image_path); // Delete the file
            }
        }
        
        // Delete the product from database
        $stmt = $pdo->prepare("DELETE FROM product WHERE id = ?");
        $stmt->execute([$id]);
        
        // Commit transaction
        $pdo->commit();
        
        $_SESSION['success'] = "Product deleted successfully!";
    } else {
        $_SESSION['error'] = "Product not found";
    }
    
} catch (PDOException $e) {
    // Rollback if something went wrong
    $pdo->rollBack();
    $_SESSION['error'] = "Error deleting product: " . $e->getMessage();
}

// Redirect back to product list
header('Location: index.php');
exit();
?>