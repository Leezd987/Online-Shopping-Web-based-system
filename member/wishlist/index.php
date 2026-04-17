<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

requireLogin();

$userId = $_SESSION['user_id'];
$message = '';
$error = '';

// Multiple delete
if (isPost() && isset($_POST['delete_selected'])) {
    $selectedIds = $_POST['selected_ids'] ?? [];
    if (!empty($selectedIds)) {
        $placeholders = implode(',', array_fill(0, count($selectedIds), '?'));
        $stmt = $pdo->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id IN ($placeholders)");
        $stmt->execute(array_merge([$userId], $selectedIds));
        $message = count($selectedIds) . " item(s) removed from wishlist.";
    } else {
        $error = "No items selected.";
    }
    header("Location: index.php?message=" . urlencode($message) . "&error=" . urlencode($error));
    exit();
}

// Multiple selection (add to cart)
if (isPost() && isset($_POST['add_to_cart_selected'])) {
    $selectedIds = $_POST['selected_ids'] ?? [];
    $addedCount = 0;

    if (!empty($selectedIds)) {
        foreach ($selectedIds as $productId) {
            $stmt = $pdo->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
            $stmt->execute([$userId, $productId]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($existing) {
                $stmt = $pdo->prepare("UPDATE cart SET quantity = quantity + 1 WHERE id = ?");
                $stmt->execute([$existing['id']]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, 1)");
                $stmt->execute([$userId, $productId]);
            }
            $addedCount++;
        }
        if($addedCount > 0) {
            $message = $addedCount . " item(s) added to cart.";
            header("Location: index.php?message=" . urlencode($message));
            exit();
        }
    }
    header("Location: index.php");
    exit();
}

// Add to wishlist
if (get('action') == 'add' && get('product_id')) {
    $productId = get('product_id');
    $redirect = get('redirect', 'wishlist');

    // Check if it already exists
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

// Get wishlist list
$stmt = $pdo->prepare("SELECT w.*, p.name, p.price, p.image_url, p.stock_quantity
                        FROM wishlist w
                        JOIN product p ON w.product_id = p.id
                        WHERE w.user_id = ?
                        ORDER BY p.name ASC");
$stmt->execute([$userId]);
$wishlist = $stmt->fetchAll(PDO::FETCH_ASSOC);

include '../../templates/header.php';
?>

<h1>My Wishlist ⭐</h1>

<?php if ($messageFromGet = get('message')): ?>
    <div class="alert alert-success"><?= h($messageFromGet) ?></div>
    <script>history.replaceState({}, '', window.location.pathname);</script>
<?php endif; ?>
<?php if (get('error')): ?>
    <div class="alert alert-error"><?= h(get('error')) ?></div>
<?php endif; ?>

<?php if (count($wishlist) == 0): ?>
    <p>Your wishlist is empty. <a href="<?= BASE_URL ?>/products.php">Browse products</a> to add some!</p>
<?php else: ?>

<form method="POST" action="" id="wishlist-form">
    <table class="wishlist-table">
        <thead>
            <tr>
                <th class="wishlist-checkbox"><input type="checkbox" id="select-all" class="select-all checkbox"></th>
                <th class="wishlist-product">Product</th>
                <th class="wishlist-price">Price</th>
                <th class="wishlist-stock">Stock</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($wishlist as $item): ?>
            <?php $outOfStock = ($item['stock_quantity'] <= 0); ?>
            <tr>
                <td class="wishlist-checkbox-cell">
                    <input type="checkbox" name="selected_ids[]" value="<?= $item['product_id'] ?>" class="item-checkbox" <?= $outOfStock ? 'disabled' : '' ?>>
                </td>
                <td class="wishlist-product-cell">
                    <a href="<?= BASE_URL ?>product-detail.php?id=<?= $item['product_id'] ?>">
                        <?= h($item['name']) ?>
                    </a>
                    <?php if ($outOfStock): ?>
                        <span class="out-of-stock-label">(Out of Stock)</span>
                    <?php endif; ?>
                </td>
                <td class="wishlist-price-cell">RM <?= number_format($item['price'], 2) ?></td>
                <td class="wishlist-stock-cell"><?= $item['stock_quantity'] > 0 ? 'In Stock' : 'Out of Stock' ?></td>
             </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <div class="wishlist-actions">
        <button type="submit" name="add_to_cart_selected" value="1" class="btn-add-cart">🛒 Add Selected to Cart</button>
        <button type="submit" name="delete_selected" value="1" class="btn-delete-selected confirm-delete" data-confir="Delete selected items?">🗑️ Delete Selected</button>
    </div>
</form>

<script>
    // Get url message
    const urlParams = new URLSearchParams(window.location.search);
    const message = urlParams.get('message');
    const error = urlParams.get('error');

    if (message) {
        window.history.replaceState({}, document.title, window.location.pathname);
    }
    if (error) {
        window.history.replaceState({}, document.title, window.location.pathname);
    }
</script>
<script>
    // Select all function
    $(document).ready(function() {
        $('#select-all').on('change', function() {
            $('.item-checkbox').prop('checked', this.checked);
        });
    });
</script>
<?php endif; ?>

<?php include '../../templates/footer.php'; ?>