<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/_base.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    
    if (empty($email)) {
        $error = 'Please enter your email address';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM user WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user) {
            $pdo->prepare("DELETE FROM password_resets WHERE email = ?")->execute([$email]);
            
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+15 minutes'));
            
            $stmt = $pdo->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
            $stmt->execute([$email, $token, $expires]);
            
            $reset_link = base("member/token.php?token=" . $token);
            
            try {
                $mail = get_mail();
                $mail->addAddress($email, $user['full_name']);
                $mail->Subject = 'Reset Your Password';
                $mail->isHTML(true);
                $mail->Body = "
                    <h2>Reset Your Password</h2>
                    <p>Hello {$user['full_name']},</p>
                    <p>Click the link below to reset your password (valid for 15 minutes):</p>
                    <p><a href='{$reset_link}'>{$reset_link}</a></p>
                    <p>If you did not request this, please ignore this email.</p>
                ";
                
                $mail->send();
                $success = "Password reset link has been sent to your email address.";
            } catch (Exception $e) {
                $error = "Failed to send email. Please try again.";
            }
        } else {
            $error = "No account found with that email address";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Online Fruit Store</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="container" style="max-width: 500px; margin: 80px auto; padding: 0 20px;">
        <div class="card" style="padding: 30px; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.1);">
            <h2 style="text-align: center; margin-bottom: 20px;">Forgot Password</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if (!$success): ?>
            <form method="POST">
                <div class="form-group">
                    <label>Email Address <span class="required">*</span></label>
                    <input type="email" name="email" class="form-control" placeholder="Enter your email address" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block" style="width: 100%;">Send Reset Link</button>
            </form>
            <?php endif; ?>
            
            <p style="text-align: center; margin-top: 20px;">
                <a href="../login.php">Back to Login</a>
            </p>
        </div>
    </div>
</body>
</html>