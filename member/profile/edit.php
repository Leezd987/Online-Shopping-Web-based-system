<?php
// member/profile/edit.php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/validation.php';
require_once '../../includes/html_helpers.php';
requireMember();

$stmt = $pdo->prepare("SELECT * FROM user WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

$errors   = [];
$pwErrors = [];
$fullName = $user['full_name'] ?? '';
$email    = $user['email'];
$phone    = $user['phone'] ?? '';
$address  = $user['address'] ?? '';

// ── Handle password change ───────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $currentPw = $_POST['current_password'] ?? '';
    $newPw     = $_POST['new_password']     ?? '';
    $confirmPw = $_POST['confirm_password'] ?? '';

    if ($e = validateRequired($currentPw, 'Current password')) $pwErrors[] = $e;
    if ($e = validateRequired($newPw, 'New password'))          $pwErrors[] = $e;
    if ($e = validateMinLength($newPw, 'New password', 8))      $pwErrors[] = $e;
    if (empty($pwErrors) && !preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/', $newPw))
        $pwErrors[] = "Password must contain: uppercase, lowercase, number, and special character (@\$!%*?&).";
    if ($e = validatePasswordMatch($newPw, $confirmPw))         $pwErrors[] = $e;

    if (empty($pwErrors)) {
        $stmt2 = $pdo->prepare("SELECT password_hash FROM user WHERE id = ?");
        $stmt2->execute([$_SESSION['user_id']]);
        $row = $stmt2->fetch();

        if (!password_verify($currentPw, $row['password_hash'])) {
            $pwErrors[] = "❌ Current password is incorrect.";
        } elseif ($newPw === $currentPw) {
            $pwErrors[] = "New password must be different from your current password.";
        }
    }

    if (empty($pwErrors)) {
        $hash  = password_hash($newPw, PASSWORD_BCRYPT);
        $stmt2 = $pdo->prepare("UPDATE user SET password_hash = ? WHERE id = ?");
        $stmt2->execute([$hash, $_SESSION['user_id']]);
        $_SESSION['success'] = "Password changed successfully!";
        header('Location: edit.php');
        exit();
    }
}

// ── Handle profile update ────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email    = trim($_POST['email']     ?? '');
    $phone    = trim($_POST['phone']     ?? '');
    $address  = trim($_POST['address']   ?? '');

    if ($e = validateRequired($fullName, 'Full name'))       $errors[] = $e;
    if ($e = validateMaxLength($fullName, 'Full name', 100)) $errors[] = $e;
    if (!empty($fullName) && !preg_match('/^[a-zA-Z\s]+$/', $fullName))
        $errors[] = "Full name must contain only English letters and spaces.";
    if ($e = validateRequired($email, 'Email'))              $errors[] = $e;
    if ($e = validateEmail($email))                          $errors[] = $e;

    if (empty($address)) {
        $errors[] = "Address is required.";
    } elseif (strlen($address) < 10) {
        $errors[] = "Please enter a complete address (at least 10 characters).";
    }

    if (!empty($phone) && !preg_match('/^\d{3}-\d{7,8}$/', $phone))
        $errors[] = "Phone number must be in format: 01X-XXXXXXX (3 digits, hyphen, 7–8 digits).";

    if (empty($errors)) {
        $chk = $pdo->prepare("SELECT id FROM user WHERE email = ? AND id != ?");
        $chk->execute([$email, $_SESSION['user_id']]);
        if ($chk->fetch()) $errors[] = "That email address is already in use by another account.";
    }

    // Photo upload
    $photoUrl     = $user['photo_url'];
    $photoChanged = false;

    if (!empty($_FILES['photo']['name'])) {
        $photoError = validateImageUpload($_FILES['photo']);
        if ($photoError) {
            $errors[] = $photoError;
        } else {
            $uploaded = saveUploadedImage($_FILES['photo'], UPLOAD_PATH_PROFILES, 'user_');
            if ($uploaded) {
                if (!empty($user['photo_url'])) {
                    $old = UPLOAD_PATH_PROFILES . $user['photo_url'];
                    if (file_exists($old)) unlink($old);
                }
                $photoUrl     = $uploaded;
                $photoChanged = true;
            } else {
                $errors[] = "Could not save the uploaded photo. Please try again.";
            }
        }
    }

    if (empty($errors)) {
        $upd = $pdo->prepare(
            "UPDATE user SET full_name = ?, email = ?, phone = ?, address = ?, photo_url = ? WHERE id = ?"
        );
        $upd->execute([$fullName, $email, $phone ?: null, $address, $photoUrl, $_SESSION['user_id']]);

        if ($photoChanged) {
            $_SESSION['success'] = "Profile photo updated successfully!";
        }

        header('Location: index.php');
        exit();
    }
} // end update_profile

include '../../templates/header.php';
?>

<h1 class="page-title">Edit Profile</h1>

<div class="profile-layout">

    <!-- Sidebar: avatar + upload -->
    <div class="profile-sidebar card">
        <?php
        $avatarSrc = !empty($user['photo_url'])
            ? BASE_URL . 'assets/uploads/profiles/' . htmlspecialchars($user['photo_url'])
            : '';
        ?>

        <div id="drop-zone">
            <?php if ($avatarSrc): ?>
                <img src="<?php echo $avatarSrc; ?>" alt="Profile Photo"
                     id="avatar-preview"
                     class="profile-avatar">
            <?php else: ?>
                <div class="profile-avatar-placeholder" id="avatar-placeholder">&#128100;</div>
                <img src="" alt="" class="profile-avatar avatar-preview-hidden" id="avatar-preview">
            <?php endif; ?>

            <p class="text-muted" id="drop-hint">
                Drag &amp; drop a photo here<br>or click below to choose
            </p>
        </div>

        <label for="photo-file" class="btn btn-secondary btn-sm choose-file-label"
               style="display:block; margin-top:10px; width:100%;
                      box-sizing:border-box; text-align:center; cursor:pointer;">
            Choose File
        </label>
        <small class="text-muted">
            Max 2MB &mdash; JPG, PNG, GIF or WEBP
        </small>
    </div>

    <div class="profile-content">
        <?php showErrors($errors); ?>

        <div class="card">
            <h3>Update Your Information</h3>

            <form method="POST" action="" enctype="multipart/form-data" id="edit-form">

                <input type="hidden" name="action" value="update_profile">
                <input type="file" id="photo-file" name="photo"
                       accept="image/jpeg,image/png,image/gif,image/webp">

                <div class="form-row">
                    <div class="form-group">
                        <label for="full_name">Full Name <span class="required">*</span></label>
                        <input type="text" id="full_name" name="full_name"
                               value="<?php echo htmlspecialchars($fullName); ?>"
                               class="form-control" required>
                        <small class="text-muted">Only letters and spaces</small>
                    </div>
                    <?php inputField('Email Address', 'email', 'email', $email, true); ?>
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="tel" id="phone" name="phone"
                           value="<?php echo htmlspecialchars($phone); ?>"
                           placeholder="e.g. 012-3456789"
                           class="form-control">
                    <small class="text-muted">
                        Format: <strong>01X-XXXXXXX</strong> (3 digits, hyphen, 7–8 digits)
                    </small>
                    <div id="phone-error" class="field-error"></div>
                </div>

                <div class="form-group">
                    <label for="address">Delivery Address <span class="required">*</span></label>
                    <textarea id="address" name="address" rows="3"
                              class="form-control" required
                              placeholder="e.g. 123, Jalan SS2/24, 47300 Petaling Jaya"><?php echo htmlspecialchars($address); ?></textarea>
                    <small class="text-muted">Please enter your complete address (at least 10 characters)</small>
                </div>

                <div style="display:flex; gap:12px; margin-top:10px;">
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                    <a href="index.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>

        <!-- ── Change Password card ─────────────────────────── -->
        <div class="card card--no-top-margin">
            <h3>Change Password</h3>

            <?php if (!empty($pwErrors)): ?>
                <div class="alert alert-error"><ul>
                    <?php foreach ($pwErrors as $e): ?>
                        <li><?php echo htmlspecialchars($e); ?></li>
                    <?php endforeach; ?>
                </ul></div>
            <?php endif; ?>

            <form method="POST" action="" id="pw-form">
                <input type="hidden" name="action" value="change_password">

                <div class="form-group">
                    <label for="current_password">Current Password</label>
                    <input type="password" id="current_password" name="current_password"
                           class="form-control" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <input type="password" id="new_password" name="new_password"
                               class="form-control" placeholder="Min 8 chars: A-Z, a-z, 0-9, @$!%*?&" required>
                        <div id="pw-strength"></div>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password"
                               class="form-control" required>
                        <div id="pw-match"></div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">Change Password</button>
            </form>
        </div>
    </div>
</div>

<?php include '../../templates/footer.php'; ?>