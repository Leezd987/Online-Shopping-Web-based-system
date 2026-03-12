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

// ── Handle password change (separate submit button) ──────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $currentPw = $_POST['current_password'] ?? '';
    $newPw     = $_POST['new_password']     ?? '';
    $confirmPw = $_POST['confirm_password'] ?? '';

    if ($e = validateRequired($currentPw, 'Current password')) $pwErrors[] = $e;
    if ($e = validateRequired($newPw, 'New password'))          $pwErrors[] = $e;
    if ($e = validateMinLength($newPw, 'New password', 8))      $pwErrors[] = $e;
    if ($e = validatePasswordMatch($newPw, $confirmPw))         $pwErrors[] = $e;

    if (empty($pwErrors)) {
        $stmt2 = $pdo->prepare("SELECT password_hash FROM user WHERE id = ?");
        $stmt2->execute([$_SESSION['user_id']]);
        $row = $stmt2->fetch();

        if (!password_verify($currentPw, $row['password_hash'])) {
            $pwErrors[] = "Current password is incorrect.";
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

    // --- Server-side validation ---
    if ($e = validateRequired($fullName, 'Full name'))       $errors[] = $e;
    if ($e = validateMaxLength($fullName, 'Full name', 100)) $errors[] = $e;
    if ($e = validateRequired($email, 'Email'))              $errors[] = $e;
    if ($e = validateEmail($email))                          $errors[] = $e;

    // Strict phone: must contain a hyphen, digits after hyphen must be 7 or 8
    if (!empty($phone)) {
        if (strpos($phone, '-') === false) {
            $errors[] = "Phone number must include a hyphen (e.g. 012-3456789).";
        } else {
            $parts      = explode('-', $phone, 2);
            $afterHyphen = preg_replace('/\D/', '', $parts[1] ?? '');
            $len         = strlen($afterHyphen);
            if ($len < 7 || $len > 8) {
                $errors[] = "Phone number must have 7 or 8 digits after the hyphen (e.g. 012-3456789).";
            }
        }
    }

    // Email uniqueness
    if (empty($errors)) {
        $chk = $pdo->prepare("SELECT id FROM user WHERE email = ? AND id != ?");
        $chk->execute([$email, $_SESSION['user_id']]);
        if ($chk->fetch()) $errors[] = "That email address is already in use by another account.";
    }

    // Photo upload
    $photoUrl = $user['photo_url'];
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
                $photoUrl = $uploaded;
            } else {
                $errors[] = "Could not save the uploaded photo. Please try again.";
            }
        }
    }

    if (empty($errors)) {
        $upd = $pdo->prepare(
            "UPDATE user SET full_name = ?, email = ?, phone = ?, address = ?, photo_url = ? WHERE id = ?"
        );
        $upd->execute([$fullName, $email, $phone ?: null, $address ?: null, $photoUrl, $_SESSION['user_id']]);
        $_SESSION['success'] = "Profile updated successfully!";
        header('Location: index.php');
        exit();
    }
} // end update_profile

include '../../templates/header.php';
?>

<h1 class="page-title">Edit Profile</h1>

<div class="profile-layout">

    <!-- Sidebar: drag-and-drop avatar upload zone -->
    <div class="profile-sidebar card">
        <?php
        $avatarSrc = !empty($user['photo_url'])
            ? BASE_URL . 'assets/uploads/profiles/' . htmlspecialchars($user['photo_url'])
            : '';
        ?>

        <!-- Drop zone (click handled by JS to open file picker) -->
        <div id="drop-zone">
            <?php if ($avatarSrc): ?>
                <img src="<?php echo $avatarSrc; ?>" alt="Profile Photo"
                     src="<?php echo BASE_URL . 'assets/uploads/profiles/' . htmlspecialchars($user['photo_url']); ?>"
                     alt="Profile Photo"
                     class="profile-avatar profile-avatar">
            <?php else: ?>
                <div class="profile-avatar-placeholder" id="avatar-placeholder">&#128100;</div>
                <img src="" alt="" class="profile-avatar" id="avatar-preview" style="display:none;">
            <?php endif; ?>

            <p class="text-muted" id="drop-hint" style="font-size:12px; margin-top:8px;">
                Drag &amp; drop a photo here<br>or click below to choose
            </p>
        </div>

        <!--
            A <label for="photo-file"> is the ONLY reliable cross-browser way to
            open a file picker without a direct click on the input itself.
            No JS needed — the browser handles it natively.
        -->
        <label for="photo-file" class="btn btn-secondary btn-sm"
               style="display:block; margin-top:10px; width:100%;
                      box-sizing:border-box; text-align:center; cursor:pointer;">
            Choose File
        </label>
        <small class="text-muted" style="display:block; margin-top:6px;">
            Max 2MB &mdash; JPG, PNG, GIF or WEBP
        </small>
    </div>

    <div style="flex:1;">
        <?php showErrors($errors); ?>

        <div class="card">
            <h3>Update Your Information</h3>

            <form method="POST" action="" enctype="multipart/form-data" id="edit-form">

                <!-- The real file input lives here INSIDE the form so it is always submitted -->
                <input type="hidden" name="action" value="update_profile">
                <input type="file" id="photo-file" name="photo"
                       accept="image/jpeg,image/png,image/gif,image/webp"
                       style="display:none;">

                <div class="form-row">
                    <?php inputField('Full Name', 'full_name', 'text', $fullName, true); ?>
                    <?php inputField('Email Address', 'email', 'email', $email, true); ?>
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="tel" id="phone" name="phone"
                           value="<?php echo htmlspecialchars($phone); ?>"
                           placeholder="e.g. 012-3456789"
                           class="form-control">
                    <small class="text-muted">
                        Format: <strong>prefix-number</strong> with 7–8 digits after the hyphen
                        (e.g. 012-3456789 or 03-88801234)
                    </small>
                    <div id="phone-error" class="field-error" style="color:#dc3545; font-size:13px; margin-top:4px; display:none;"></div>
                </div>

                <?php textareaField('Delivery Address', 'address', $address, 3); ?>

                <div style="display:flex; gap:12px; margin-top:10px;">
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                    <button type="index.php" class="btn btn-secondary">Cancel</button>
                </div>
            </form>
        </div>

        <!-- ── Change Password card ─────────────────────────── -->
        <div class="card" style="margin-top:0;">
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
                               class="form-control" placeholder="At least 8 characters" required>
                        <div id="pw-strength" style="font-size:13px; margin-top:5px;"></div>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password"
                               class="form-control" required>
                        <div id="pw-match" style="font-size:13px; margin-top:5px;"></div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">Change Password</button>
            </form>
        </div>
    </div>
</div>

<style>
#drop-zone {
    border: 2px dashed #ccc;
    border-radius: 10px;
    padding: 14px 10px;
    text-align: center;
    cursor: pointer;
    transition: border-color .2s, background .2s;
}
#drop-zone.drag-over {
    border-color: #e94560;
    background: #fff0f3;
}
#drop-zone.drag-over #drop-hint {
    color: #e94560;
}
</style>

<script>
$(function () {

    var ALLOWED = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    var MAX_SIZE = 2 * 1024 * 1024;
    var fileInput = document.getElementById('photo-file');

    // ── Handle a chosen File object ──────────────────────────
    function applyFile(file) {
        if (!file) return;
        if (ALLOWED.indexOf(file.type) === -1) {
            alert('Only JPG, PNG, GIF and WEBP images are allowed.');
            return;
        }
        if (file.size > MAX_SIZE) {
            alert('File size must not exceed 2MB.');
            return;
        }
        var reader = new FileReader();
        reader.onload = function (ev) {
            $('#avatar-placeholder').hide();
            $('#avatar-preview').attr('src', ev.target.result).show();
            $('#drop-hint').text('Photo ready — click Save Changes to upload');
        };
        reader.readAsDataURL(file);
    }

    // ── Native file-picker change ────────────────────────────
    // The "Choose File" label points to #photo-file, so the browser
    // opens the picker natively. We just preview the result here.
    $(fileInput).on('change', function () {
        applyFile(this.files[0]);
    });

    // ── Clicking the drop zone opens the file picker ─────────
    // Use a real click on the input (not jQuery trigger) via a
    // temporary label trick: we dispatch a MouseEvent so the browser
    // treats it as a trusted gesture.
    $('#drop-zone').on('click', function () {
        fileInput.click();
    });

    // ── Drag-and-drop ────────────────────────────────────────
    $('#drop-zone').on('dragover dragenter', function (e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).addClass('drag-over');
    });

    $('#drop-zone').on('dragleave dragend', function (e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).removeClass('drag-over');
    });

    $('#drop-zone').on('drop', function (e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).removeClass('drag-over');
        var file = e.originalEvent.dataTransfer.files[0];
        if (!file) return;
        // Inject dropped file into the real input so it submits with the form
        try {
            var dt = new DataTransfer();
            dt.items.add(file);
            fileInput.files = dt.files;
        } catch (ex) { /* DataTransfer not supported — file won't submit but preview will show */ }
        applyFile(file);
    });

    // ── Phone validation ─────────────────────────────────────
    function validatePhone(val) {
        if (!val) return null; // optional field

        if (val.indexOf('-') === -1) {
            return 'Phone number must include a hyphen (e.g. 012-3456789).';
        }
        var parts       = val.split('-');
        var afterHyphen = parts[1].replace(/\D/g, '');
        if (afterHyphen.length < 7 || afterHyphen.length > 8) {
            return 'Phone number must have 7 or 8 digits after the hyphen.';
        }
        return null;
    }

    $('#phone').on('input blur', function () {
        var msg = validatePhone($.trim($(this).val()));
        if (msg) {
            $('#phone-error').text(msg).show();
            $(this).css('border-color', '#dc3545');
        } else {
            $('#phone-error').hide();
            $(this).css('border-color', '');
        }
    });

    // ── Profile form submit guard ────────────────────────────
    $('#edit-form').on('submit', function (e) {
        var name  = $.trim($('#full_name').val());
        var email = $.trim($('#email').val());
        var phone = $.trim($('#phone').val());

        if (!name) {
            alert('Full name is required.');
            e.preventDefault(); return;
        }
        if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            alert('Please enter a valid email address.');
            e.preventDefault(); return;
        }
        var phoneMsg = validatePhone(phone);
        if (phoneMsg) {
            $('#phone-error').text(phoneMsg).show();
            $('#phone').css('border-color', '#dc3545');
            e.preventDefault();
        }
    });

    // ── Password strength indicator ──────────────────────────
    $('#new_password').on('input', function () {
        var pw = $(this).val();
        if (!pw) { $('#pw-strength').text(''); return; }
        var score = 0;
        if (pw.length >= 8)          score++;
        if (/[A-Z]/.test(pw))        score++;
        if (/[0-9]/.test(pw))        score++;
        if (/[^A-Za-z0-9]/.test(pw)) score++;
        var labels = ['', '⚠️ Weak', '🟡 Fair', '🟢 Good', '✅ Strong'];
        var colors = ['', '#dc3545', '#e0a000', '#28a745', '#007bff'];
        $('#pw-strength').text('Strength: ' + labels[score]).css('color', colors[score]);
        // also re-check match
        $('#confirm_password').trigger('input');
    });

    // ── Password match indicator ─────────────────────────────
    $('#confirm_password').on('input', function () {
        var pw   = $('#new_password').val();
        var conf = $(this).val();
        if (!conf) { $('#pw-match').text(''); return; }
        if (pw === conf) {
            $('#pw-match').text('✅ Passwords match').css('color', '#28a745');
        } else {
            $('#pw-match').text('❌ Passwords do not match').css('color', '#dc3545');
        }
    });

    // ── Password form submit guard ───────────────────────────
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