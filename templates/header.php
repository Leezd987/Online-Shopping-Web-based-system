<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyElectronics</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/style.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
</head>
<body>
    
<header>
    <nav style="background: #333; color: white; padding: 15px;">
        <div style="max-width: 1200px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center;">
            
            <!-- Logo / Site Title -->
            <a href="<?php echo BASE_URL; ?>/index.php" style="color: white; text-decoration: none; font-size: 20px; font-weight: bold;">
                🛒 MyElectronics
            </a>
            
            <!-- Navigation Links -->
            <div style="display: flex; gap: 20px;">
                <a href="<?php echo BASE_URL; ?>/index.php" style="color: white; text-decoration: none;">Home</a>
                
                <!-- Show Products link for members and guests only (not admin) -->
                <?php if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin'): ?>
                    <a href="<?php echo BASE_URL; ?>/products.php" style="color: white; text-decoration: none;">Products</a>
                <?php endif; ?>
                
                <!-- Member Links -->
                <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'member'): ?>
                    <a href="<?php echo BASE_URL; ?>/member/cart/index.php" style="color: white; text-decoration: none;">Cart</a>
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
                    <a href="<?php echo BASE_URL; ?>/member/wishlist/index.php" style="color: white; text-decoration: none;">Wishlist</a>
                    <a href="<?php echo BASE_URL; ?>/member/orders/index.php" style="color: white; text-decoration: none;">My Orders</a>
                    <a href="<?php echo BASE_URL; ?>/member/profile/index.php" style="color: white; text-decoration: none;">Profile</a>
                <?php endif; ?>
                
                <!-- Admin Links -->
                <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
                    <a href="<?php echo BASE_URL; ?>/admin/products/index.php" style="color: white; text-decoration: none;">Manage Products</a>
                    <a href="<?php echo BASE_URL; ?>/admin/orders/order_listing.php" style="color: white; text-decoration: none;">Manage Orders</a>
                    <a href="<?php echo BASE_URL; ?>/admin/members/index.php" style="color: white; text-decoration: none;">Manage Members</a>
                    <a href="<?php echo BASE_URL; ?>/admin/members/admin_crud.php" style="color: white; text-decoration: none;">Manage Admins</a>
                <?php endif; ?>
                
                <!-- Guest Links -->
                <?php if (!isset($_SESSION['user_id'])): ?>
                    <a href="<?php echo BASE_URL; ?>/login.php" style="color: white; text-decoration: none;">Login</a>
                    <a href="<?php echo BASE_URL; ?>/register.php" style="color: white; text-decoration: none;">Register</a>
                <?php endif; ?>
            </div>
            
            <!-- User Info / Logout -->
            <div>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <span style="color: white; margin-right: 15px;">Welcome, <?php echo $_SESSION['username']; ?></span>
                    <a href="<?php echo BASE_URL; ?>/logout.php" style="color: white; text-decoration: none;">Logout</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
</header>

<main style="max-width: 1200px; margin: 20px auto; padding: 0 15px;">