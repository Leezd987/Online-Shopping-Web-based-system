<?php
// member/profile/password.php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/validation.php';
require_once '../../includes/html_helpers.php';
requireMember();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $currentPw = $_POST['current_password']  ?? '';
    $newPw     = $_POST['new_password']      ?? '';
    $confirmPw = $_POST['confirm_password']  ?? '';

    $e = validateRequired($currentPw, 'Current password'); if ($e) $errors[] = $e;
    $e = validateRequired($newPw,     'New password');      if ($e) $errors[] = $e;
    $e = validateMinLength($newPw,    'New password', 8);   if ($e) $errors[] = $e;
    $e = validatePasswordMatch($newPw, $confirmPw);         if ($e) $errors[] = $e;

    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT password_hash FROM user WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($currentPw, $row['password_hash'])) {
            $errors[] = "Current password is incorrect.";
        } elseif ($newPw === $currentPw) {
            $errors[] = "New password must be different from your current password.";
        }
    }

    if (empty($errors)) {
        $hash = password_hash($newPw, PASSWORD_BCRYPT);
        $upd  = $pdo->prepare("UPDATE user SET password_hash = ? WHERE id = ?");
        $upd->execute([$hash, $_SESSION['user_id']]);

        $_SESSION['success'] = "Password changed successfully!";
        header('Location: index.php');
        exit();
    }
}

include '../../templates/header.php';
?>

<div class="breadcrumb">
    <a href="<?php echo BASE_URL; ?>index.php">Home</a> &rsaquo;
    <a href="index.php">My Profile</a> &rsaquo; Change Password
</div>

<h1 class="page-title">Change Password</h1>

<div class="profile-layout">

    <div class="profile-sidebar card">
        <div class="profile-avatar-placeholder">&#128274;</div>
        <p class="text-muted" style="font-size:12px; margin-top:6px; text-align:center;">
            Use at least 8 characters &mdash; mix of letters, numbers and symbols is strongest.
        </p>
    </div>

    <div style="flex:1;">
        <div class="profile-tabs">
            <a href="index.php"    class="profile-tab">Overview</a>
            <a href="edit.php"     class="profile-tab">Edit Profile</a>
            <a href="password.php" class="profile-tab active">Change Password</a>
        </div>

        <div class="card" style="max-width:480px;">
            <h3>Update Your Password</h3>

            <?php showErrors($errors); ?>

            <form method="POST" action="" id="pw-form">

                <?php inputField('Current Password',     'current_password', 'password', '', true); ?>
                <?php inputField('New Password',         'new_password',     'password', '', true, 'At least 8 characters'); ?>
                <?php inputField('Confirm New Password', 'confirm_password', 'password', '', true); ?>

                <div id="pw-strength" style="font-size:13px; margin-top:-10px; margin-bottom:16px;"></div>

                <div style="display:flex; gap:12px; margin-top:8px;">
                    <button type="submit" class="btn btn-primary">Change Password</button>
                    <a href="index.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(function () {
    $('#new_password').on('input', function () {
        var pw = $(this).val();
        if (!pw) { $('#pw-strength').text(''); return; }
        var score = 0;
        if (pw.length >= 8)          score++;
        if (/[A-Z]/.test(pw))        score++;
        if (/[0-9]/.test(pw))        score++;
        if (/[^A-Za-z0-9]/.test(pw)) score++;
        var labels = ['', 'Weak', 'Fair', 'Good', 'Strong'];
        var colors = ['', '#dc3545', '#e0a000', '#28a745', '#007bff'];
        var icons  = ['', 'Warning', 'OK', 'Good', 'Strong'];
        $('#pw-strength')
            .text('Strength: ' + labels[score])
            .css('color', colors[score]);
    });

    $('#pw-form').on('submit', function (e) {
        var pw   = $('#new_password').val();
        var conf = $('#confirm_password').val();
        if (pw.length < 8) {
            alert('New password must be at least 8 characters.');
            e.preventDefault(); return;
        }
        if (pw !== conf) {
            alert('Passwords do not match.');
            e.preventDefault();
        }
    });
});
</script>

<?php include '../../templates/footer.php'; ?>