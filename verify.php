<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

$error = '';
$success = '';
$token = $_GET['token'] ?? '';

if (empty($token)) {
    header('Location: index.php');
    exit();
}

// Delete expired tokens
$pdo->prepare("DELETE FROM email_verifications WHERE expires_at < NOW()")->execute();

// Find token
$stmt = $pdo->prepare("SELECT * FROM email_verifications WHERE token = ?");
$stmt->execute([$token]);
$verification = $stmt->fetch();

if (!$verification) {
    $error = "Invalid or expired verification link.";
} else {
    // Update user status to active
    $stmt = $pdo->prepare("UPDATE user SET status = 'active' WHERE id = ?");
    $stmt->execute([$verification['user_id']]);
    
    // Delete used token
    $pdo->prepare("DELETE FROM email_verifications WHERE token = ?")->execute([$token]);
    
    $success = "Email verified successfully! You can now login.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verification - Online Shop</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="container verification-container">
        <div class="card verification-card">
            <h2 class="verification-title">Email Verification</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
                <p class="verification-link"><a href="login.php">Go to Login</a></p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>