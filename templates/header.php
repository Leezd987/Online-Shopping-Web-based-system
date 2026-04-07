<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Online Shop</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/style.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
</head>
<body>
    
    <header>
        <nav style="background: #333; color: white; padding: 15px;">
            <div style="max-width: 1200px; margin: 0 auto; display: flex; justify-content: space-between;">
                <div>
                    <a href="<?php echo BASE_URL; ?>/index.php" style="color: white; margin-right: 15px;">Home</a>
                    <a href="<?php echo BASE_URL; ?>/products.php" style="color: white; margin-right: 15px;">Products</a>
                    
                    <?php if (isset($_SESSION['user_role'])): ?>
                        <?php if ($_SESSION['user_role'] === 'member'): ?>
                            <a href="<?php echo BASE_URL; ?>/member/cart/index.php" style="color: white; margin-right: 15px;">Cart 
                                <span id="cart-count" style="background: #ffc107; color: #000; padding: 2px 6px; border-radius: 10px; font-size: 12px;">
                                    <?php
                                    if (isset($_SESSION['user_id'])) {
                                        $stmt = $pdo->prepare("SELECT SUM(quantity) FROM cart WHERE user_id = ?");
                                        $stmt->execute([$_SESSION['user_id']]);
                                        echo (int) $stmt->fetchColumn();
                                    } else {
                                        echo '0';
                                    }
                                    ?>
                                </span>
                            </a>
                            <a href="<?php echo BASE_URL; ?>/member/orders/index.php" style="color: white; margin-right: 15px;">My Orders</a>
                            <a href="<?php echo BASE_URL; ?>/member/profile/index.php" style="color: white; margin-right: 15px;">Profile</a>
                        <?php endif; ?>
                        
                        <?php if ($_SESSION['user_role'] === 'admin'): ?>
                            <a href="<?php echo BASE_URL; ?>/admin/products/index.php" style="color: white; margin-right: 15px;">Manage Products</a>
                            <a href="<?php echo BASE_URL; ?>/admin/orders/order_listing.php" style="color: white; margin-right: 15px;">Manage Orders</a>
                            <a href="<?php echo BASE_URL; ?>/admin/members/index.php" style="color: white; margin-right: 15px;">Manage Members</a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                
                <div>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <span style="color: white; margin-right: 15px;">Welcome, <?php echo $_SESSION['username']; ?></span>
                        <a href="<?php echo BASE_URL; ?>/logout.php" style="color: white;">Logout</a>
                    <?php else: ?>
                        <a href="<?php echo BASE_URL; ?>/login.php" style="color: white; margin-right: 15px;">Login</a>
                        <a href="<?php echo BASE_URL; ?>/register.php" style="color: white;">Register</a>
                    <?php endif; ?>
                </div>
            </div>
        </nav>
    </header>
    <main style="max-width: 1200px; margin: 20px auto; padding: 0 15px;">