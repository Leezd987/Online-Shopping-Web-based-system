<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: index.php');
    exit();
}

$error = '';
$username = '';
$block_message = '';

// Clean old login attempts
$cleanup = $pdo->prepare("DELETE FROM login_attempts WHERE attempt_time < DATE_SUB(NOW(), INTERVAL 1 HOUR)");
$cleanup->execute();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password';
    } else {
        $email_input = $username;
        
        $check_block = $pdo->prepare("
            SELECT COUNT(*) as attempts 
            FROM login_attempts 
            WHERE email = ? AND attempt_time > DATE_SUB(NOW(), INTERVAL 15 MINUTE)
        ");
        $check_block->execute([$email_input]);
        $attempts = $check_block->fetch(PDO::FETCH_ASSOC)['attempts'];
        
        if ($attempts >= 3) {
            $block_message = 'Too many failed attempts. Please try again after 15 minutes.';
        } else {
            $stmt = $pdo->prepare("SELECT * FROM user WHERE username = ? OR email = ?");
            $stmt->execute([$username, $username]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password_hash'])) {
                $clear_attempts = $pdo->prepare("DELETE FROM login_attempts WHERE email = ?");
                $clear_attempts->execute([$user['email']]);
                
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['full_name'] = $user['full_name'];
                
                if ($remember) {
                    $token = bin2hex(random_bytes(32));
                    setcookie('remember_token', $token, time() + (86400 * 30), '/');
                    $updateStmt = $pdo->prepare("UPDATE user SET remember_token = ? WHERE id = ?");
                    $updateStmt->execute([$token, $user['id']]);
                }
                
                $updateLogin = $pdo->prepare("UPDATE user SET last_login = NOW() WHERE id = ?");
                $updateLogin->execute([$user['id']]);
                
                if ($user['role'] === 'admin') {
                    header('Location: admin/products/index.php');
                } else {
                    header('Location: index.php');
                }
                exit();
            } else {
                $error = 'Invalid username/email or password';
                
                $email_to_log = $email_input;
                $find_email = $pdo->prepare("SELECT email FROM user WHERE username = ? OR email = ?");
                $find_email->execute([$username, $username]);
                $user_email = $find_email->fetch();
                if ($user_email) {
                    $email_to_log = $user_email['email'];
                }
                
                $ip_address = $_SERVER['REMOTE_ADDR'];
                $insert_attempt = $pdo->prepare("INSERT INTO login_attempts (email, ip_address, attempt_time) VALUES (?, ?, NOW())");
                $insert_attempt->execute([$email_to_log, $ip_address]);
                
                $check_new_count = $pdo->prepare("
                    SELECT COUNT(*) as attempts 
                    FROM login_attempts 
                    WHERE email = ? AND attempt_time > DATE_SUB(NOW(), INTERVAL 15 MINUTE)
                ");
                $check_new_count->execute([$email_to_log]);
                $new_attempts = $check_new_count->fetch(PDO::FETCH_ASSOC)['attempts'];
                
                if ($new_attempts >= 3) {
                    $block_message = 'You have been temporarily blocked for 15 minutes due to too many failed attempts.';
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Online Fruit Store</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Times New Roman', Times, serif;
            background: #ffffff;
            min-height: 100vh;
        }

        .login-container {
            max-width: 500px;
            margin: 60px auto;
            padding: 0 20px;
        }

        .login-card {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .login-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .login-header h2 {
            margin: 0;
            font-size: 28px;
            font-weight: 600;
        }

        .login-header p {
            margin: 10px 0 0;
            opacity: 0.9;
            font-size: 14px;
        }

        .login-body {
            padding: 40px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
            font-size: 14px;
        }

        .form-group label .required {
            color: #e74c3c;
            margin-left: 3px;
        }

        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s ease;
            font-family: inherit;
        }

        .form-group input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-group small {
            display: block;
            margin-top: 5px;
            color: #888;
            font-size: 12px;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 25px;
        }

        .checkbox-group label {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            font-size: 14px;
            color: #555;
            font-weight: normal;
        }

        .checkbox-group input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
            margin: 0;
        }

        .forgot-link {
            font-size: 14px;
            color: #667eea;
            text-decoration: none;
        }

        .forgot-link:hover {
            text-decoration: underline;
        }

        .btn-login {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 14px 30px;
            border: none;
            border-radius: 8px;
            width: 100%;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            font-family: 'Times New Roman', Times, serif;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }

        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
        }

        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .alert-block {
            background-color: #fef3c7;
            color: #d97706;
            border: 1px solid #fde68a;
        }

        .register-link {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }

        .register-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }

        .register-link a:hover {
            text-decoration: underline;
        }

        hr {
            margin: 25px 0;
            border: none;
            border-top: 1px solid #eee;
        }

        @media (max-width: 768px) {
            .login-body {
                padding: 25px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <h2>Welcome Back!</h2>
                <p>Login to your account</p>
            </div>
            
            <div class="login-body">
                <?php if ($block_message): ?>
                    <div class="alert alert-block">
                        <?php echo htmlspecialchars($block_message); ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($error && !$block_message): ?>
                    <div class="alert alert-error">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!$block_message): ?>
                <form method="POST" action="">
                    <div class="form-group">
                        <label>Username or Email <span class="required">*</span></label>
                        <input type="text" name="username" value="<?php echo htmlspecialchars($username); ?>" 
                               placeholder="Enter your username or email" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Password <span class="required">*</span></label>
                        <input type="password" name="password" 
                               placeholder="Enter your password" required>
                    </div>
                    
                    <div class="checkbox-group">
                        <label>
                            <input type="checkbox" name="remember"> Remember Me
                        </label>
                        <a href="password-reset.php" class="forgot-link">Forgot Password?</a>
                    </div>
                    
                    <button type="submit" class="btn-login">Login</button>
                </form>
                <?php endif; ?>
                
                <div class="register-link">
                    Don't have an account? <a href="register.php">Register here</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>