<?php
require_once 'includes/config.php';

$error = '';
$success = '';

// Get token from URL
$token = $_GET['token'] ?? '';

if (empty($token)) {
    $error = 'No verification token provided.';
} else {
    // Check if token exists and is not expired
    $stmt = $pdo->prepare("
        SELECT ev.id, ev.user_id, u.email, u.status 
        FROM email_verifications ev
        JOIN user u ON ev.user_id = u.id
        WHERE ev.token = ? AND ev.expires_at > NOW() AND ev.verified_at IS NULL
    ");
    $stmt->execute([$token]);
    $verification = $stmt->fetch();

    if ($verification) {
        // Mark email as verified
        $updateVerified = $pdo->prepare("UPDATE email_verifications SET verified_at = NOW() WHERE token = ?");
        $updateVerified->execute([$token]);
        
        // Update user status (optional - set to active if needed)
        // $updateUser = $pdo->prepare("UPDATE user SET status = 'active' WHERE id = ?");
        // $updateUser->execute([$verification['user_id']]);
        
        $success = "Email verified successfully! You can now <a href='login.php'>login</a> to your account.";
    } else {
        $error = "Invalid or expired verification link. Please try registering again.";
    }
}
?>

<?php include 'templates/header.php'; ?>

<div style="max-width: 500px; margin: 50px auto;">
    <div style="background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); text-align: center;">
        <h2>Email Verification</h2>
        
        <?php if ($error): ?>
            <div style="background: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin-top: 15px;">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div style="background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin-top: 15px;">
                <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <div style="margin-top: 20px;">
            <a href="login.php" style="color: #007bff;">Go to Login</a>
        </div>
    </div>
</div>

<?php include 'templates/footer.php'; ?>