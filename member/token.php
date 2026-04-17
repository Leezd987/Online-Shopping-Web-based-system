<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

$error = '';
$success = '';
$token = $_GET['token'] ?? '';

if (empty($token)) {
    header('Location: reset.php');
    exit();
}

// delete expiry token
$pdo->prepare("DELETE FROM password_resets WHERE expires_at < NOW()")->execute();

// search token
$stmt = $pdo->prepare("SELECT * FROM password_resets WHERE token = ?");
$stmt->execute([$token]);
$reset = $stmt->fetch();

if (!$reset) {
    $error = "Invalid or expired reset link. Please request a new one.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $reset) {
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    
    if (strlen($password) < 8) {
        $error = "Password must be at least 8 characters";
    } elseif ($password !== $confirm) {
        $error = "Passwords do not match";
    } else {
        // update password
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE user SET password_hash = ? WHERE email = ?");
        $stmt->execute([$hashed, $reset['email']]);
        
        // delete token already use
        $pdo->prepare("DELETE FROM password_resets WHERE token = ?")->execute([$token]);
        
        $success = "Password reset successfully! You can now login.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Online Fruit Store</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="container" style="max-width: 500px; margin: 80px auto; padding: 0 20px;">
        <div class="card" style="padding: 30px; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.1);">
            <h2 style="text-align: center; margin-bottom: 20px;">Reset Password</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
                <p style="text-align: center;"><a href="../login.php">Go to Login</a></p>
            <?php endif; ?>
            
            <?php if (!$success && $reset): ?>
            <form method="POST">
                <div class="form-group">
                    <label>New Password <span class="required">*</span></label>
                    <input type="password" name="password" class="form-control" placeholder="Enter new password" required>
                </div>
                <div class="form-group">
                    <label>Confirm Password <span class="required">*</span></label>
                    <input type="password" name="confirm_password" class="form-control" placeholder="Confirm new password" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block" style="width: 100%;">Reset Password</button>
            </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>