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

<style>
/* ── Cart-specific styles ── */
.alert { padding: 10px 14px; border-radius: 4px; margin-bottom: 16px; font-size: 14px; }
.alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
.alert-error   { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }

.empty-cart { text-align: center; padding: 60px 20px; background: #f8f9fa; border-radius: 6px; }
.empty-cart p { font-size: 22px; color: #666; margin-bottom: 20px; }

.cart-layout {
    display: flex;
    gap: 30px;
    align-items: flex-start;
}
.cart-items { flex: 2; }

.cart-table { width: 100%; border-collapse: collapse; font-size: 14px; }
.cart-table th {
    background: #333; color: #fff;
    padding: 10px 12px; text-align: left;
}
.cart-table td {
    padding: 12px; border-bottom: 1px solid #eee;
    vertical-align: middle;
}
.cart-table tbody tr:hover { background: #fafafa; }

.cart-thumb {
    width: 64px; height: 64px;
    object-fit: cover; border-radius: 4px;
}
.cart-thumb-placeholder {
    width: 64px; height: 64px;
    background: #f0f0f0; border-radius: 4px;
    display: flex; align-items: center; justify-content: center;
    font-size: 26px; color: #bbb;
}
.cart-img-cell { width: 80px; }

.cart-product-name {
    font-weight: 600; color: #333; text-decoration: none;
}
.cart-product-name:hover { color: #007bff; }
.text-muted { color: #888; font-size: 12px; }

.qty-input {
    width: 64px; padding: 5px 8px;
    border: 1px solid #ccc; border-radius: 4px;
    text-align: center; font-size: 14px;
}

.cart-actions {
    display: flex; gap: 12px; margin-top: 16px;
}

/* ── Summary box ── */
.cart-summary-box {
    flex: 1;
    background: #f8f9fa;
    border: 1px solid #ddd;
    border-radius: 6px;
    padding: 22px;
    position: sticky;
    top: 20px;
}
.cart-summary-box h3 { margin-top: 0; margin-bottom: 18px; }

.summary-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 10px;
    font-size: 14px;
}
.summary-total {
    font-size: 18px;
    font-weight: bold;
    margin-top: 10px;
}
.btn-block {
    display: block; width: 100%;
    text-align: center; margin-top: 18px;
    box-sizing: border-box;
}

/* ── Shared button styles (if not in style.css) ── */
.btn {
    display: inline-block;
    padding: 8px 18px;
    border: none; border-radius: 4px;
    font-size: 14px; font-weight: 600;
    cursor: pointer; text-decoration: none;
    transition: opacity .15s;
}
.btn:hover { opacity: .85; }
.btn-primary  { background: #007bff; color: #fff; }
.btn-secondary{ background: #6c757d; color: #fff; }
.btn-success  { background: #28a745; color: #fff; }
.btn-danger   { background: #dc3545; color: #fff; }
.btn-sm { padding: 5px 12px; font-size: 13px; }
</style>

<script>
$(function () {

    var TAX_RATE = 0.06;

    /* ─── Recalculate subtotals + summary from DOM ─── */
    function refreshTotals() {
        var subtotal = 0;

        $('.qty-input').each(function () {
            var qty   = parseInt($(this).val(), 10) || 0;
            var price = parseFloat($(this).data('price')) || 0;
            var cartId = $(this).data('cart-id');
            var lineSub = qty * price;
            subtotal += lineSub;
            $('#sub-' + cartId).text('RM ' + lineSub.toFixed(2));
        });

        var tax   = subtotal * TAX_RATE;
        var total = subtotal + tax;

        $('#summary-subtotal').text('RM ' + subtotal.toFixed(2));
        $('#summary-tax').text('RM ' + tax.toFixed(2));
        $('#summary-grand').text('RM ' + total.toFixed(2));
    }

    /* ─── Quantity change → AJAX save ─── */
    $('.qty-input').on('change', function () {
        var $input = $(this);
        var cartId = $input.data('cart-id');
        var qty    = parseInt($input.val(), 10);
        var max    = parseInt($input.attr('max'), 10);

        // Clamp
        if (isNaN(qty) || qty < 1) { $input.val(1);   qty = 1; }
        if (qty > max)             { $input.val(max);  qty = max;
            alert('Only ' + max + ' units available in stock.'); }

        $.post('update_qty.php', { cart_id: cartId, quantity: qty }, function (res) {
            if (res.success) {
                refreshTotals();
            } else {
                alert(res.message || 'Could not update quantity.');
                location.reload();
            }
        }, 'json').fail(function () {
            alert('Request failed. Please refresh and try again.');
        });
    });

    /* ─── Remove button → AJAX ─── */
    $(document).on('click', '.remove-btn', function () {
        if (!confirm('Remove this item from your cart?')) return;
        var cartId = $(this).data('cart-id');
        var $row   = $(this).closest('.cart-row');

        $.post('remove.php', { cart_id: cartId }, function (res) {
            if (res.success) {
                $row.fadeOut(300, function () {
                    $(this).remove();
                    if ($('#cart-table tbody .cart-row').length === 0) {
                        location.reload(); // show empty state
                    } else {
                        refreshTotals();
                    }
                });
            } else {
                alert(res.message || 'Could not remove item.');
            }
        }, 'json');
    });

    /* ─── Clear cart ─── */
    $('#clear-cart-btn').on('click', function () {
        if (!confirm('Remove all items from your cart?')) return;
        $.post('clear.php', {}, function (res) {
            if (res.success) location.reload();
        }, 'json');
    });

});
</script>

<?php include '../../templates/footer.php'; ?>