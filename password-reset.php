<?php
session_start();
require_once 'includes/config.php';

$step = isset($_GET['step']) ? $_GET['step'] : 'request';
$error = '';
$success = '';
$token = isset($_GET['token']) ? $_GET['token'] : '';

// STEP 1: User enters email to request reset
if ($step == 'request' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email'] ?? '');
    
    if (empty($email)) {
        $error = 'Please enter your email address';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format';
    } else {
        // Check if email exists
        $stmt = $pdo->prepare("SELECT id, username FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Generate reset token
            $reset_token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Save token to database
            $updateStmt = $pdo->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE email = ?");
            if ($updateStmt->execute([$reset_token, $expires, $email])) {
                // Create reset link
                $resetLink = "http://" . $_SERVER['HTTP_HOST'] . "/ONLINE-SHOP/password-reset.php?step=reset&token=" . $reset_token;
                
                $success = "Password reset link has been generated!<br>
                            <strong>Reset Link:</strong> <a href='$resetLink' target='_blank'>Click here to reset your password</a><br>
                            <small>(This link expires in 1 hour. In production, this would be sent to your email.)</small>";
            } else {
                $error = "Failed to generate reset token. Please try again.";
            }
        } else {
            $error = "Email address not found in our records.";
        }
    }
}

// STEP 2: User clicks reset link and sets new password
if ($step == 'reset' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $token = $_POST['token'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validate password
    if (strlen($new_password) < 6) {
        $error = "Password must be at least 6 characters";
    } elseif ($new_password !== $confirm_password) {
        $error = "Passwords do not match";
    } else {
        // Verify token is valid and not expired
        $stmt = $pdo->prepare("SELECT id FROM users WHERE reset_token = ? AND reset_expires > NOW()");
        $stmt->execute([$token]);
        
        if ($stmt->rowCount() > 0) {
            // HASH the new password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            // Update password and clear reset token
            $updateStmt = $pdo->prepare("UPDATE users SET password_hash = ?, reset_token = NULL, reset_expires = NULL WHERE reset_token = ?");
            
            if ($updateStmt->execute([$hashed_password, $token])) {
                $success = "Password has been reset successfully! You can now <a href='login.php'>login</a> with your new password.";
                $step = 'complete';
            } else {
                $error = "Failed to reset password. Please try again.";
            }
        } else {
            $error = "Invalid or expired reset token. Please request a new password reset.";
        }
    }
}
?>

<?php include 'templates/header.php'; ?>

<div class="container" style="max-width: 500px; margin: 50px auto;">
    
    <?php if ($step == 'request'): ?>
        <div class="card">
            <h2 style="text-align: center;">Forgot Password?</h2>
            <p style="text-align: center;">Enter your email address to reset your password.</p>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="?step=request">
                <div class="form-group">
                    <label>Email Address:</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">Send Reset Link</button>
                
                <div style="text-align: center; margin-top: 15px;">
                    <a href="login.php">Back to Login</a>
                </div>
            </form>
        </div>
        
    <?php elseif ($step == 'reset' && !$success): ?>
        <div class="card">
            <h2 style="text-align: center;">Reset Your Password</h2>
            <p style="text-align: center;">Please enter your new password below.</p>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <form method="POST" action="?step=reset">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                
                <div class="form-group">
                    <label>New Password:</label>
                    <input type="password" name="new_password" class="form-control" required minlength="6">
                    <small>Password must be at least 6 characters</small>
                </div>
                
                <div class="form-group">
                    <label>Confirm New Password:</label>
                    <input type="password" name="confirm_password" class="form-control" required>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">Reset Password</button>
            </form>
        </div>
        
    <?php elseif ($step == 'complete'): ?>
        <div class="card">
            <div class="alert alert-success" style="text-align: center;">
                <?php echo $success; ?>
            </div>
        </div>
    <?php endif; ?>
    
</div>

<style>
.card {
    background: white;
    padding: 30px;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}
.form-group {
    margin-bottom: 15px;
}
.form-group label {
    display: block;
    margin-bottom: 5px;
    font-weight: bold;
}
.form-control {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 16px;
}
.form-group small {
    display: block;
    margin-top: 5px;
    color: #666;
    font-size: 12px;
}
.btn {
    padding: 10px 20px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-size: 16px;
}
.btn-primary {
    background-color: #007bff;
    color: white;
}
.btn-block {
    width: 100%;
}
.alert {
    padding: 12px;
    margin-bottom: 20px;
    border-radius: 4px;
}
.alert-success {
    background-color: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}
.alert-error {
    background-color: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}
</style>

<?php include 'templates/footer.php'; ?>