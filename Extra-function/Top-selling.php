<?php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

$stmt = $pdo->prepare("
    SELECT p.id, p.name, p.price, p.image_url,
           SUM(o.quantity) as total_sold,
           SUM(o.quantity * o.unit_price) as total_revenue
    FROM orders o
    LEFT JOIN product p ON o.product_id = p.id
    GROUP BY o.product_id
    ORDER BY total_sold DESC
    LIMIT 5
");
$stmt->execute();
$top_products = $stmt->fetchAll();

include '../../templates/header.php';
?>

<div class="top-container">
    <h1>🏆 Top Selling Products</h1>
    
    <?php if (empty($top_products)): ?>
        <p class="empty-message">No sales data yet. Start selling!</p>
    <?php else: 
        $max_sold = $top_products[0]['total_sold'];
    ?>
        <table class="top-table">
            <thead>
                <tr>
                    <th>Rank</th>
                    <th>Product</th>
                    <th>Units Sold</th>
                    <th>Revenue</th>
                    <th>Popularity</th>
                </tr>
            </thead>
            <tbody>
                <?php $rank = 1; ?>
                <?php foreach ($top_products as $product): ?>
                <tr class="rank-<?php echo $rank; ?>">
                    <td>
                        <?php if ($rank == 1): ?>
                            <span class="rank-icon">🥇</span>
                        <?php elseif ($rank == 2): ?>
                            <span class="rank-icon">🥈</span>
                        <?php elseif ($rank == 3): ?>
                            <span class="rank-icon">🥉</span>
                        <?php else: ?>
                            #<?php echo $rank; ?>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($product['image_url']): ?>
                            <img src="../../assets/uploads/products/<?php echo htmlspecialchars($product['image_url']); ?>" 
                                 class="product-img"
                                 alt="<?php echo htmlspecialchars($product['name']); ?>">
                        <?php endif; ?>
                        <?php echo htmlspecialchars($product['name']); ?>
                    </td>
                    <td><strong><?php echo $product['total_sold']; ?></strong> units</td>
                    <td class="revenue-cell">RM <?php echo number_format($product['total_revenue'], 2); ?></td>
                    <td>
                        <div class="bar-container">
                            <div class="bar-fill" style="width: <?php echo ($product['total_sold'] / $max_sold) * 100; ?>%;">
                                <?php echo round(($product['total_sold'] / $max_sold) * 100); ?>%
                            </div>
                        </div>
                    </td>
                </tr>
                <?php $rank++; ?>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php include '../../templates/footer.php'; ?>