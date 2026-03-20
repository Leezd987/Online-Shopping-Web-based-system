<?php
// includes/cart_helper.php
// Works with the `cart` table: (id, user_id, product_id, quantity)

/**
 * Get all cart rows for a user, joined with product + category details.
 * Returns array of rows, each including a computed `subtotal` column.
 */
function cartGetAll(PDO $pdo, int $userId): array {
    $stmt = $pdo->prepare(
        "SELECT c.id AS cart_id,
                c.product_id,
                c.quantity,
                p.name,
                p.price,
                p.stock_quantity,
                p.image_url,
                cat.name AS category_name,
                (p.price * c.quantity) AS subtotal
         FROM cart c
         JOIN product p ON c.product_id = p.id
         LEFT JOIN category cat ON p.category_id = cat.id
         WHERE c.user_id = ?
         ORDER BY c.id ASC"
    );
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

/**
 * Count how many distinct product lines are in the user's cart.
 * Used by the nav badge.
 */
function cartCount(PDO $pdo, int $userId): int {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM cart WHERE user_id = ?");
    $stmt->execute([$userId]);
    return (int) $stmt->fetchColumn();
}

/**
 * Add qty units of $productId to the cart.
 * If the product is already in the cart, increment the quantity.
 */
function cartAdd(PDO $pdo, int $userId, int $productId, int $qty = 1): void {
    $stmt = $pdo->prepare(
        "SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?"
    );
    $stmt->execute([$userId, $productId]);
    $row = $stmt->fetch();

    if ($row) {
        $stmt = $pdo->prepare(
            "UPDATE cart SET quantity = quantity + ? WHERE id = ?"
        );
        $stmt->execute([$qty, $row['id']]);
    } else {
        $stmt = $pdo->prepare(
            "INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)"
        );
        $stmt->execute([$userId, $productId, $qty]);
    }
}

/**
 * Set the exact quantity of a cart row (identified by cart.id, not product_id).
 * Pass qty = 0 to delete the row.
 */
function cartSetQty(PDO $pdo, int $cartId, int $userId, int $qty): void {
    if ($qty <= 0) {
        $stmt = $pdo->prepare(
            "DELETE FROM cart WHERE id = ? AND user_id = ?"
        );
        $stmt->execute([$cartId, $userId]);
    } else {
        $stmt = $pdo->prepare(
            "UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?"
        );
        $stmt->execute([$qty, $cartId, $userId]);
    }
}

/**
 * Remove one product from the cart by cart row id.
 */
function cartRemove(PDO $pdo, int $cartId, int $userId): void {
    $stmt = $pdo->prepare(
        "DELETE FROM cart WHERE id = ? AND user_id = ?"
    );
    $stmt->execute([$cartId, $userId]);
}

/**
 * Remove all items from the user's cart.
 */
function cartClear(PDO $pdo, int $userId): void {
    $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
    $stmt->execute([$userId]);
}

/**
 * Sum all subtotals from a cartGetAll() result set.
 */
function cartTotal(array $items): float {
    return (float) array_sum(array_column($items, 'subtotal'));
}