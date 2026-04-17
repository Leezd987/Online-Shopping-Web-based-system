<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/base.php';

// If already properly logged in via session, redirect away
if (isLoggedIn()) {
    header('Location: index.php');
    exit();
}

// Prevent remember_token from auto-logging in on the login page
// If user manually visits login.php, clear the cookie and token
if (isset($_COOKIE['remember_token'])) {
    $token = $_COOKIE['remember_token'];
    // Clear cookie
    setcookie('remember_token', '', time() - 3600, '/');
    // Clear token from database
    $clearToken = $pdo->prepare("UPDATE user SET remember_token = NULL WHERE remember_token = ?");
    $clearToken->execute([$token]);
    // Destroy session so base.php auto-login doesn't fire
    session_unset();
    session_destroy();
    session_start();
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
                if ($user['status'] === 'inactive') {
                    $error = 'Please verify your email before logging in. Check your email for the verification link.';
                    } else if ($user['status'] === 'blocked') {
                        $error = 'Your account has been blocked. Please contact support.';
                        } else {
        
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
                }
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

include 'templates/header.php';
?>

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
                           class="form-control" placeholder="Enter your username or email" required>
                </div>
                
                <div class="form-group">
                    <label>Password <span class="required">*</span></label>
                    <div class="password-wrapper">
                        <input type="password" name="password" id="login_password" 
                               class="form-control" placeholder="Enter your password" 
                               autocomplete="current-password" required>
                        <i class="fa-regular fa-eye toggle-password" onclick="togglePassword('login_password')"></i>
                    </div>
                </div>
                
                <div class="checkbox-group">
                    <label>
                        <input type="checkbox" name="remember"> Remember Me
                    </label>
                    <a href="member/reset.php" class="forgot-link">Forgot Password?</a>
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

<script>
    function togglePassword(fieldId) {
        const field = document.getElementById(fieldId);
        const icon = field.nextElementSibling;
        if (field.type === "password") {
            field.type = "text";
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            field.type = "password";
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }
</script>

<?php include 'templates/footer.php'; ?>