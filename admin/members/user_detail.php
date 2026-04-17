<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

requireAdmin();

$id = get('id', 0);
$backTab = get('tab', 'member');

$stmt = $pdo->prepare("SELECT * FROM user WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("User not found.");
}

include '../../templates/header.php';
?>

<h1>User Details</h1>
<a href="index.php?tab=<?= h($backTab) ?>" class="back-btn">← Back to List</a>

<table class="detail-table">
     <tr><th>ID</th><td><?= h($user['id']) ?></td>
    </tr>
    <tr><th>Profile Photo</th>
        <td>
            <?php if (!empty($user['photo_url'])): ?>
                <img src="<?= BASE_URL . 'assets/uploads/profiles/' . h($user['photo_url']) ?>" class="detail-avatar">
            <?php else: ?>
                <div class="detail-avatar-placeholder">
                    <?= strtoupper(substr($user['full_name'] ?? $user['username'], 0, 1)) ?>
                </div>
            <?php endif; ?>
        </td>
    </tr>
    <tr><th>Username</th><td><?= h($user['username']) ?></td></tr>
    <tr><th>Full Name</th><td><?= h($user['full_name'] ?? '-') ?></td></tr>
    <tr><th>Email</th><td><?= h($user['email']) ?></td></tr>
    <tr><th>Phone</th><td><?= h($user['phone'] ?? '-') ?></td></tr>
    <tr><th>Address</th><td><?= h($user['address'] ?? '-') ?></td></tr>
    <tr><th>City</th><td><?= h($user['city'] ?? '-') ?></td></tr>
    <tr><th>Postal Code</th><td><?= h($user['postal_code'] ?? '-') ?></td></tr>
    <tr><th>Role</th><td><?= h($user['role']) ?></td></tr>
    <tr><th>Status</th>
        <td>
            <span class="status-badge <?= ($user['status'] ?? 'active') == 'active' ? 'status-active' : 'status-inactive' ?>">
                <?= h($user['status'] ?? 'active') ?>
            </span>
            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                <?php if ($user['status'] == 'active'): ?>
                    <a href="user_toggle_status.php?id=<?= $user['id'] ?>&tab=<?= h($backTab) ?>" 
                        class="block-btn confirm-btn"
                        data-confirm="Block this user? They will not be able to login.">Block User</a>
                <?php else: ?>
                    <a href="user_toggle_status.php?id=<?= $user['id'] ?>&tab=<?= h($backTab) ?>" 
                        class="unblock-btn confirm-btn"
                        data-confirm="Unblock this user? They will be able to login again.">Unblock User</a>
                <?php endif; ?>
            <?php endif; ?>
        </td>
    </tr>
    <tr><th>Registered</th><td><?= h($user['created_at']) ?></td></tr>
</table>

<?php include '../../templates/footer.php'; ?>