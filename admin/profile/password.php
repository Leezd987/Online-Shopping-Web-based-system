<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

requireAdmin();

$userId = $_SESSION['user_id'];
$message = '';
$error = '';

if (isPost()) {
    $current_password = post('current_password');
    $new_password = post('new_password');
    $confirm_password = post('confirm_password');
    
    $stmt = $pdo->prepare("SELECT password_hash FROM user WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!password_verify($current_password, $user['password_hash'])) {
        $error = "Current password is incorrect.";
    } elseif (strlen($new_password) < 8) {
        $error = "New password must be at least 8 characters.";
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/', $new_password)) {
        $error = "Password must contain: uppercase, lowercase, number, and special character (@$!%*?&).";
    } elseif ($new_password !== $confirm_password) {
        $error = "New passwords do not match.";
    } else {
        $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE user SET password_hash = ? WHERE id = ?");
        $stmt->execute([$new_hash, $userId]);
        $message = "Password changed successfully.";
    }
}

include '../../templates/header.php';
?>

<h1 class="page-title">Change Password</h1>

<?php if ($message): ?>
    <div class="alert alert-success"><?= h($message) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-error"><?= h($error) ?></div>
<?php endif; ?>

<div class="profile-layout">

    <div class="profile-sidebar card">
        <div class="profile-avatar-placeholder">🔒</div>
        <p class="text-muted">Minimum 8 characters — must include uppercase, lowercase, a number, and a special character (@$!%*?&).</p>
    </div>

    <div style="flex:1;">
        <div class="card">
            <h3>Update Your Password</h3>

            <form method="POST" action="" id="pw-form">
                <div class="form-group">
                    <label>Current Password</label>
                    <input type="password" name="current_password" required class="form-control">
                </div>

                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" name="new_password" id="new_password" required class="form-control">
                    <div id="pw-strength" class="pw-strength-hint"></div>
                </div>

                <div class="form-group">
                    <label>Confirm New Password</label>
                    <input type="password" name="confirm_password" id="confirm_password" required class="form-control">
                    <div id="pw-match" class="pw-match-hint"></div>
                </div>

                <div style="display:flex; gap:12px; margin-top:8px;">
                    <button type="submit" class="btn btn-primary">Change Password</button>
                    <a href="index.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../../templates/footer.php'; ?>