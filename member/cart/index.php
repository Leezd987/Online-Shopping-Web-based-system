<?php
// member/cart/index.php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/cart_helper.php';

if (!isLoggedIn()) {
    $_SESSION['error'] = "Please login to view your cart.";
    header('Location: ../../login.php');
    exit();
}

$userId    = (int) $_SESSION['user_id'];
$cartItems = cartGetAll($pdo, $userId);
$subtotal  = cartTotal($cartItems);
$tax       = round($subtotal * 0.06, 2); // 6% SST
$total     = $subtotal + $tax;

include '../../templates/header.php';
?>

<h2>Shopping Cart</h2>

<?php if (!empty($_SESSION['success'])): ?>
    <div class="alert alert-success">
        <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
    </div>
<?php endif; ?>

<?php if (!empty($_SESSION['error'])): ?>
    <div class="alert alert-error">
        <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
    </div>
<?php endif; ?>

<?php if (empty($cartItems)): ?>

    <div class="empty-cart">
        <p>&#128722; Your cart is empty.</p>
        <a href="../../products.php" class="btn btn-primary">Browse Products</a>
    </div>

<?php else: ?>

    <div class="cart-layout">

        <!-- ── Cart items table ── -->
        <div class="cart-items">
            <table class="cart-table" id="cart-table">
                <thead>
                    <tr>
                        <th colspan="2">Product</th>
                        <th>Unit Price</th>
                        <th>Quantity</th>
                        <th>Subtotal</th>
                        <th>Remove</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cartItems as $item): ?>
                    <tr class="cart-row" data-cart-id="<?php echo $item['cart_id']; ?>">

                        <!-- Product image -->
                        <td class="cart-img-cell">
                            <?php if (!empty($item['image_url'])): ?>
                                <img src="../../assets/uploads/products/<?php echo htmlspecialchars($item['image_url']); ?>"
                                     alt="<?php echo htmlspecialchars($item['name']); ?>"
                                     class="cart-thumb">
                            <?php else: ?>
                                <div class="cart-thumb-placeholder">&#128247;</div>
                            <?php endif; ?>
                        </td>

                        <!-- Product name -->
                        <td>
                            <a href="../../product-detail.php?id=<?php echo $item['product_id']; ?>"
                               class="cart-product-name">
                                <?php echo htmlspecialchars($item['name']); ?>
                            </a>
                            <br>
                            <small class="text-muted">
                                <?php echo htmlspecialchars($item['category_name']); ?>
                            </small>
                        </td>

                        <!-- Unit price -->
                        <td>RM <?php echo number_format($item['price'], 2); ?></td>

                        <!-- Quantity -->
                        <td>
                            <input type="number"
                                   class="qty-input"
                                   value="<?php echo (int) $item['quantity']; ?>"
                                   min="1"
                                   max="<?php echo (int) $item['stock_quantity']; ?>"
                                   data-cart-id="<?php echo $item['cart_id']; ?>"
                                   data-price="<?php echo (float) $item['price']; ?>">
                        </td>

                        <!-- Subtotal (updated live by jQuery) -->
                        <td class="subtotal-cell" id="sub-<?php echo $item['cart_id']; ?>">
                            RM <?php echo number_format($item['subtotal'], 2); ?>
                        </td>

                        <!-- Remove -->
                        <td>
                            <button class="btn btn-danger btn-sm remove-btn"
                                    data-cart-id="<?php echo $item['cart_id']; ?>">
                                &times; Remove
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="cart-actions">
                <a href="../../products.php" class="btn btn-secondary">
                    &larr; Continue Shopping
                </a>
                <button id="clear-cart-btn" class="btn btn-danger">
                    &#128465; Clear Cart
                </button>
            </div>
        </div><!-- /.cart-items -->

        <!-- ── Order summary sidebar ── -->
        <div class="cart-summary-box">
            <h3>Order Summary</h3>

            <div class="summary-row">
                <span>Subtotal</span>
                <span id="summary-subtotal">RM <?php echo number_format($subtotal, 2); ?></span>
            </div>
            <div class="summary-row">
                <span>SST (6%)</span>
                <span id="summary-tax">RM <?php echo number_format($tax, 2); ?></span>
            </div>
            <div class="summary-row">
                <span>Shipping</span>
                <span>Free</span>
            </div>

            <hr>

            <div class="summary-row summary-total">
                <span>Total</span>
                <span id="summary-grand">RM <?php echo number_format($total, 2); ?></span>
            </div>

            <a href="checkout.php" class="btn btn-success btn-block">
                Proceed to Checkout &rarr;
            </a>
        </div><!-- /.cart-summary-box -->

    </div><!-- /.cart-layout -->

<?php endif; ?>

<?php include '../../templates/footer.php'; ?>