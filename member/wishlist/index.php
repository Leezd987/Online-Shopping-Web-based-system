<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

requireLogin();

$userId = $_SESSION['user_id'];
$message = '';
$error = '';

//add to wishlist
if (get('action') == 'add' && get('product_id')) {
    $productId = get('product_id');
    $redirect = get('redirect', 'wishlist');

    //check if it already exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id = ? AND product_id =?");
    $stmt->execute([$userId, $productId]);

    if($stmt->fetchColumn() == 0) {
        $stmt = $pdo->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)");
        $stmt->execute([$userId, $productId]);
        $message = "Product has been added to wishlist successfully.";
    } else {
        $message = "Product already in wishlist.";
    }

    if ($redirect == 'product') {
        header("Location: " . BASE_URL . "products.php?message=" . urlencode($message));
    } else {
        header("Location: index.php?message=" . urlencode($message));
    } 
    exit();
}

//delete from wishlist
if (get('action') == 'remove' && get('product_id')) {
    $productId = get('product_id');
    $stmt = $pdo->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$userId, $productId]);
    $message = "Product has been removed from wishlist successfully.";
    header("Location: index.php?message=" . urlencode($message));
    exit();
}

//get wishlist list
$stmt = $pdo->prepare("SELECT w.*, p.name, p.price, p.image_url, p.stock_quantity
                        FROM wishlist w
                        JOIN product p ON w.product_id = p.id
                        WHERE w.user_id = ?
                        ORDER BY w.created_at DESC");
$stmt->execute([$userId]);
$wishlist = $stmt->fetchAll(PDO::FETCH_ASSOC);

include '../../templates/header.php';
?>

<h1>My Wishlist ⭐</h1>

<?php if (get('message')): ?>
    <p style="color: green; padding: 10px; background: #d4edda; border-radius: 5px;"><?= h(get('message')) ?></p>
<?php endif; ?>
<?php if (get('error')): ?>
    <p style="color: red; padding: 10px; background: #f8d7da; border-radius: 5px;"><?= h(get('error')) ?></p>
<?php endif; ?>

<?php if (count($wishlist) == 0 ): ?>
    <p>Your wishlist is empty. <a href="<?= BASE_URL ?>/products.php">Browse products</a> to add some!</p>
<?php else: ?>
<table border="1" cellpadding="10" style="width: 100%; border-collapse: collapse;">
    <thead>
        <tr>
            <th>Product</th>
            <th>Price</th>
            <th>Stock</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($wishlist as $item): ?>
        <tr>
            <td>
                <a href="<?= BASE_URL ?>product-detail.php?id=<?= $item['product_id'] ?>">
                    <?= h($item['name']) ?>
                </a>
            </td>
            <td>RM <?= number_format($item['price'], 2) ?></td>
            <td><?= $item['stock_quantity'] > 0 ? 'In Stock' : 'Out of Stock' ?></td>
            <td>
                <a href="?action=remove&product_id=<?= $item['product_id'] ?>" 
                    onclick="return confirm('Remove from wishlist?')"
                    style="color: #dc3545;">Remove</a>
                <a href="<?= BASE_URL ?>/member/cart/add.php?product_id=<?= $item['product_id'] ?>" 
                    style="color: #28a745; margin-left: 10px;">Add to Cart</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

<?php include '../../templates/footer.php'; ?>