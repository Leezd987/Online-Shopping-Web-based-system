<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

requireAdmin();

$userId = $_SESSION['user_id'];
$message = '';
$error = '';

$stmt = $pdo->prepare("SELECT * FROM user WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$full_name = $user['full_name'] ?? '';
$phone = $user['phone'] ?? '';
$address = $user['address'] ?? '';
$city = $user['city'] ?? '';
$postal_code = $user['postal_code'] ?? '';

if (isPost()) {
    $full_name = post('full_name');
    $phone = post('phone');
    $address = post('address');
    $city = post('city');
    $postal_code = post('postal_code');
    
    if (empty($full_name)) {
        $error = "Full name is required.";
    } else {
        $stmt = $pdo->prepare("UPDATE user SET full_name = ?, phone = ?, address = ?, city = ?, postal_code = ? WHERE id = ?");
        $stmt->execute([$full_name, $phone, $address, $city, $postal_code, $userId]);
        $message = "Profile updated successfully.";
        
        $stmt = $pdo->prepare("SELECT * FROM user WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

include '../../templates/header.php';
?>

<h1 class="page-title">Edit Profile</h1>

<?php if ($message): ?>
    <div class="alert alert-success"><?= h($message) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-error"><?= h($error) ?></div>
<?php endif; ?>

<div class="profile-layout">

    <div class="profile-sidebar card">
        <?php
        $photoUrl = $user['photo_url'] ?? '';
        if (!empty($photoUrl) && $photoUrl !== 'default.jpg'):
        ?>
            <img src="<?= BASE_URL ?>assets/uploads/profiles/<?= h($photoUrl) ?>"
                 alt="Profile Photo"
                 class="profile-avatar">
        <?php else: ?>
            <div class="profile-avatar-placeholder">👤</div>
        <?php endif; ?>
        <strong><?= h($user['username']) ?></strong>
        <p class="text-muted"><?= h($user['email']) ?></p>
        <a href="update_photo.php" class="btn btn-secondary btn-sm">Update Photo</a>
    </div>

    <div style="flex:1;">
        <div class="card">
            <h3>Update Your Information</h3>

            <form method="POST" action="">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" value="<?= h($user['username']) ?>" disabled class="form-control">
                </div>

                <div class="form-group">
                    <label>Email</label>
                    <input type="email" value="<?= h($user['email']) ?>" disabled class="form-control">
                </div>

                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="full_name" value="<?= h($full_name) ?>" required class="form-control">
                </div>

                <div class="form-group">
                    <label>Phone</label>
                    <input type="text" name="phone" value="<?= h($phone) ?>" class="form-control" id="phone">
                    <small class="text-muted">Format: 01X-XXXXXXX (3 digits, hyphen, 7–8 digits)</small>
                    <div id="phone-error" class="field-error"></div>
                </div>

                <div class="form-group">
                    <label>Address</label>
                    <textarea name="address" rows="3" class="form-control"><?= h($address) ?></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>City</label>
                        <input type="text" name="city" value="<?= h($city) ?>" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Postal Code</label>
                        <input type="text" name="postal_code" value="<?= h($postal_code) ?>" class="form-control">
                    </div>
                </div>

                <div style="display:flex; gap:12px; margin-top:10px;">
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                    <a href="index.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../../templates/footer.php'; ?>