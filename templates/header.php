<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyElectronics</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/style.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <script>
        var BASE_URL = '<?php echo BASE_URL; ?>';
    </script>
    <script src="<?php echo BASE_URL; ?>assets/js/script.js"></script>
</head>
<body>
    
<header>
    <nav class="site-nav">
        <div class="site-nav-inner">

            <!-- Logo / Site Title -->
            <a href="<?php echo BASE_URL; ?>/index.php" class="site-nav-logo">
                🛒 MyElectronics
            </a>

            <!-- Navigation Links -->
            <div class="site-nav-links">
                <a href="<?php echo BASE_URL; ?>/index.php">Home</a>

                <!-- Show Products link for members and guests only (not admin) -->
                <?php if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin'): ?>
                    <a href="<?php echo BASE_URL; ?>/products.php">Products</a>
                <?php endif; ?>

                <!-- Member Links -->
                <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'member'): ?>
                    <a href="<?php echo BASE_URL; ?>/member/cart/index.php" style="color: white; text-decoration: none;">Cart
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
                    <a href="<?php echo BASE_URL; ?>/admin/categories/index.php" style="color: white; text-decoration: none;">Manage Categories</a>
                    <a href="<?php echo BASE_URL; ?>/admin/orders/order_listing.php" style="color: white; text-decoration: none;">Manage Orders</a>
                    <a href="<?php echo BASE_URL; ?>/admin/members/index.php" style="color: white; text-decoration: none;">Manage Users</a>
                     <a href="<?php echo BASE_URL; ?>/admin/profile/index.php">Profile</a>
                <?php endif; ?>

                <!-- Guest Links -->
                <?php if (!isset($_SESSION['user_id'])): ?>
                    <a href="<?php echo BASE_URL; ?>/login.php">Login</a>
                    <a href="<?php echo BASE_URL; ?>/register.php">Register</a>
                <?php endif; ?>
            </div>

            <!-- User Info / Logout -->
            <div class="site-nav-user">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <span>Welcome, <?php echo $_SESSION['username']; ?></span>
                    <a href="<?php echo BASE_URL; ?>/logout.php">Logout</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
</header>

<main class="site-main">