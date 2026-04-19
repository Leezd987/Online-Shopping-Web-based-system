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
                    <a href="<?php echo BASE_URL; ?>/member/cart/index.php" class="nav-link">Cart
                        <span id="cart-count" class="cart-count-badge">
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
                    <a href="<?php echo BASE_URL; ?>/member/wishlist/index.php" class="nav-link">Wishlist</a>
                    <a href="<?php echo BASE_URL; ?>/member/orders/index.php" class="nav-link">My Orders</a>
                    <a href="<?php echo BASE_URL; ?>/member/profile/index.php" class="nav-link">Profile</a>
                <?php endif; ?>

                <!-- Admin Links -->
                <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
                    <a href="<?php echo BASE_URL; ?>/admin/products/index.php" class="nav-link">Manage Products</a>
                    <a href="<?php echo BASE_URL; ?>/admin/categories/index.php" class="nav-link">Manage Categories</a>
                    <a href="<?php echo BASE_URL; ?>/admin/orders/order_listing.php" class="nav-link">Manage Orders</a>
                    <a href="<?php echo BASE_URL; ?>/admin/members/index.php" class="nav-link">Manage Users</a>
                    <a href="<?php echo BASE_URL; ?>/admin/profile/index.php" class="nav-link">Profile</a>
                <?php endif; ?>

                <!-- Guest Links -->
                <?php if (!isset($_SESSION['user_id'])): ?>
                    <a href="<?php echo BASE_URL; ?>/login.php" class="nav-link">Login</a>
                    <a href="<?php echo BASE_URL; ?>/register.php" class="nav-link">Register</a>
                <?php endif; ?>
            </div>

            <!-- User Info / Logout -->
            <div class="site-nav-user">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <span class="welcome-text">Welcome, <?php echo $_SESSION['username']; ?></span>
                    <a href="<?php echo BASE_URL; ?>/logout.php" class="nav-link">Logout</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
</header>

<main class="site-main">