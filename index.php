<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
include 'templates/header.php';
?>

<div style="padding: 20px;">
    <h1>Welcome to MyElectronics</h1>
    <p>Your One-stop Shop For Electronics!</p>
    
    <?php if (isLoggedIn()): ?>
        <p>Hello, <?php echo htmlspecialchars($_SESSION['username']); ?>!</p>
    <?php else: ?>
        <p>Please <a href="login.php">LdEFWogin</a> or <a href="register.php">Register</a> To Start Shopping.</p>
    <?php endif; ?>
    
    <div style="margin-top: 30px;">
        <a href="products.php" style="background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">
            Browse Products
        </a>
    </div>
</div>

<?php include 'templates/footer.php'; ?>