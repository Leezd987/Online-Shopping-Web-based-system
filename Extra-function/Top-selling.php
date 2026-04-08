<?php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

// Get top 5 selling products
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

<style>
    .container {
        max-width: 1000px;
        margin: 20px auto;
        background: white;
        border-radius: 10px;
        padding: 20px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    h1 {
        border-bottom: 2px solid #ffc107;
        padding-bottom: 10px;
        margin-bottom: 20px;
    }
    .rank-1 { background: #fff3cd; }
    .rank-2 { background: #f8f9fa; }
    .rank-3 { background: #e9ecef; }
    table {
        width: 100%;
        border-collapse: collapse;
    }
    th, td {
        padding: 12px;
        text-align: left;
        border-bottom: 1px solid #ddd;
    }
    th {
        background: #f2f2f2;
    }
    .rank-icon {
        font-size: 24px;
    }
    .product-img {
        width: 50px;
        height: 50px;
        object-fit: cover;
        border-radius: 5px;
    }
    .bar-container {
        background: #e9ecef;
        border-radius: 10px;
        overflow: hidden;
        width: 150px;
    }
    .bar-fill {
        background: #28a745;
        height: 20px;
        border-radius: 10px;
        color: white;
        font-size: 11px;
        line-height: 20px;
        padding-left: 5px;
    }
</style>

<div class="container">
    <h1>🏆 Top Selling Products</h1>
    
    <?php if (empty($top_products)): ?>
        <p style="text-align: center; padding: 40px;">No sales data yet. Start selling!</p>
    <?php else: 
        $max_sold = $top_products[0]['total_sold'];
    ?>
        <table>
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
                            <img src="../../assets/uploads/products/<?php echo $product['image_url']; ?>" class="product-img">
                        <?php endif; ?>
                        <?php echo htmlspecialchars($product['name']); ?>
                    </td>
                    <td><strong><?php echo $product['total_sold']; ?></strong> units</td>
                    <td style="color: #28a745;">RM <?php echo number_format($product['total_revenue'], 2); ?></td>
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