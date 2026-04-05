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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM user WHERE username = ? OR email = ?");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['full_name'] = $user['full_name'];
            
            //Remember me handling 
            if($remember){
                $token = bin2hex(random_bytes(32));
                setcookie('remember_token',$token,time() + (86400 * 3),'/');
                $updateStmt = $pdo->prepare("UPDATE user SET remember_token = ? WHERE id =?");
                $updateStmt->execute([$token,$user['id']]);
            }

            // FIXED: Correct redirect paths
            if ($user['role'] === 'admin') {
                header('Location: admin/products/index.php'); // Changed from dashboard
            } else {
                header('Location: index.php');
            }
            exit();
        } else {
            $error = 'Invalid username/email or password';
        }
    }
}
?>

<?php include 'templates/header.php'; ?>

<div class="login-container" style="max-width: 400px; margin: 50px auto;">
    <h2>Login</h2>
    
    <?php if ($error): ?>
        <div style="color: red; background: #ffeeee; padding: 10px; border-radius: 5px;">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>
    
    <form method="POST" action="">
        <div style="margin-bottom: 15px;">
            <label>Username or Email:</label>
            <input type="text" name="username" value="<?php echo htmlspecialchars($username); ?>" 
                   style="width: 100%; padding: 8px;" required>
        </div>
        
        <div style="margin-bottom: 15px;">
            <label>Password:</label>
            <input type="password" name="password" style="width: 100%; padding: 8px;" required>
        </div>
        
        <div style ="margin-bottom: 15px;">
            <label>
                <input type="checkbox" name ="remember"> Remember Me
            </label>
            
        <button type="submit" style="background: #007bff; color: white; padding: 10px 15px; border: none; border-radius: 5px;">
            Login
        </button>

        <div style="margin-top: 15px;">
            <a href="password-reset.php" style="color: #007bff;">Forgot Password?
    </a>
        </div>
    </form>
</div>

<?php include 'templates/footer.php'; ?>