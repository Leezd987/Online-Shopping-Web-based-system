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

// Clean old login attempts (older than 1 hour)
$cleanup = $pdo->prepare("DELETE FROM login_attempts WHERE attempt_time < DATE_SUB(NOW(), INTERVAL 1 HOUR)");
$cleanup->execute();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password';
    } else {
        // Get email from username input (for blocking check)
        $email_input = $username;
        
        // Check if this email is blocked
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
            // Normal login check
            $stmt = $pdo->prepare("SELECT * FROM user WHERE username = ? OR email = ?");
            $stmt->execute([$username, $username]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password_hash'])) {
                // Login success! Clear failed attempts
                $clear_attempts = $pdo->prepare("DELETE FROM login_attempts WHERE email = ?");
                $clear_attempts->execute([$user['email']]);
                
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['full_name'] = $user['full_name'];
                
                // Remember me handling
                if ($remember) {
                    $token = bin2hex(random_bytes(32));
                    setcookie('remember_token', $token, time() + (86400 * 30), '/');
                    $updateStmt = $pdo->prepare("UPDATE user SET remember_token = ? WHERE id = ?");
                    $updateStmt->execute([$token, $user['id']]);
                }
                
                // Update last login time
                $updateLogin = $pdo->prepare("UPDATE user SET last_login = NOW() WHERE id = ?");
                $updateLogin->execute([$user['id']]);
                
                if ($user['role'] === 'admin') {
                    header('Location: admin/products/index.php');
                } else {
                    header('Location: index.php');
                }
                exit();
            } else {
                // Login failed! Record to login_attempts table
                $error = 'Invalid username/email or password';
                
                // Get email address (if username was entered)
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
                
                // Check new attempt count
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

<?php include 'templates/header.php'; ?>

<div class="login-container" style="max-width: 400px; margin: 50px auto;">
    <div style="background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
        <h2 style="text-align: center; margin-bottom: 20px;">Login</h2>
        
        <?php if ($block_message): ?>
            <div style="background: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin-bottom: 15px; border: 1px solid #f5c6cb;">
                <?php echo htmlspecialchars($block_message); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error && !$block_message): ?>
            <div style="background: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin-bottom: 15px; border: 1px solid #f5c6cb;">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <?php if (!$block_message): ?>
        <form method="POST" action="">
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold;">Username or Email:</label>
                <input type="text" name="username" value="<?php echo htmlspecialchars($username); ?>" 
                       style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;" required>
            </div>
            
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold;">Password:</label>
                <input type="password" name="password" 
                       style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;" required>
            </div>
            
            <div style="margin-bottom: 15px;">
                <label>
                    <input type="checkbox" name="remember"> Remember Me
                </label>
            </div>
            
            <button type="submit" style="background: #007bff; color: white; padding: 10px 15px; border: none; border-radius: 5px; width: 100%; cursor: pointer; font-size: 16px;">
                Login
            </button>
            
            <div style="margin-top: 15px; text-align: center;">
                <a href="password-reset.php" style="color: #007bff; text-decoration: none;">Forgot Password?</a>
            </div>
        </form>
        <?php endif; ?>
        
        <div style="margin-top: 15px; text-align: center;">
            Don't have an account? <a href="register.php" style="color: #007bff; text-decoration: none;">Register here</a>
        </div>
    </div>
</div>

<?php include 'templates/footer.php'; ?>