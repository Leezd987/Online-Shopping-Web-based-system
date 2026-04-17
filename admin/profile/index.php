<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

requireAdmin();

$stmt = $pdo->prepare("SELECT * FROM user WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

include '../../templates/header.php';
?>

<h1 class="page-title">My Profile</h1>

<?php if (get('message')): ?>
    <div class="alert alert-success"><?= h(get('message')) ?></div>
<?php endif; ?>
<?php if (get('error')): ?>
    <div class="alert alert-error"><?= h(get('error')) ?></div>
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
        <p class="text-muted">Joined <?= date('M Y', strtotime($user['created_at'])) ?></p>
        <a href="update_photo.php" class="btn btn-secondary btn-sm">Update Photo</a>
    </div>

    <div class="profile-content">
        <div class="card">
            <h3>Account Information</h3>
            <table class="data-table">
                <tbody>
                    <tr><td class="table-label;"><strong>Username</strong></td><td><?= h($user['username']) ?></td></tr>
                    <tr><td><strong>Full Name</strong></td><td><?= h($user['full_name'] ?? '—') ?></td></tr>
                    <tr><td><strong>Email</strong></td><td><?= h($user['email']) ?></td></tr>
                    <tr><td><strong>Phone</strong></td><td><?= h($user['phone'] ?? '—') ?></td></tr>
                    <tr><td><strong>Address</strong></td><td><?= nl2br(h($user['address'] ?? '—')) ?></td></tr>
                    <tr><td><strong>City</strong></td><td><?= h($user['city'] ?? '—') ?></td></tr>
                    <tr><td><strong>Postal Code</strong></td><td><?= h($user['postal_code'] ?? '—') ?></td></tr>
                    <tr><td><strong>Role</strong></td><td><?= ucfirst(h($user['role'])) ?></td></tr>
                </tbody>
            </table>
            <div class="mt-16">
                <a href="edit.php" class="btn btn-primary">Edit Profile</a>
                <a href="password.php" class="btn btn-secondary">Change Password</a>
            </div>
        </div>
    </div>

</div>

<?php include '../../templates/footer.php'; ?>