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
<a href="index.php?tab=<?= h($backTab) ?>" style="display: inline-block; margin-bottom: 20px; padding: 8px 16px; background: #007bff; color: #ffffff; text-decoration: none; border-radius: 5px;">← Back to List</a>

<table border="1" cellpadding="10" style="width: 100%; border-collapse: collapse;">
     <tr><th style="width: 150px;">ID</th><td><?= h($user['id']) ?></td>
    </tr>
    <tr><th>Profile Photo</th>
        <td>
            <?php if (!empty($user['photo_url'])): ?>
                <img src="<?= BASE_URL . 'assets/uploads/profiles/' . h($user['photo_url']) ?>" style="width: 150px; height: 150px; border-radius: 50%; object-fit: cover;">
            <?php else: ?>
                <div style="width: 150px; height: 150px; border-radius: 50%; background: #ccc; display: flex; align-items: center; justify-content: center;">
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
            <span style="padding: 3px 8px; border-radius: 3px; <?= ($user['status'] ?? 'active') == 'active' ? 'background: #28a745; color: white;' : 'background: #dc3545; color: white;' ?>">
                <?= h($user['status'] ?? 'active') ?>
            </span>
            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                <?php if ($user['status'] == 'active'): ?>
                    <a href="user_toggle_status.php?id=<?= $user['id'] ?>&tab=<?= h($backTab) ?>" 
                    onclick="return confirm('Block this user?')"
                    style="display: inline-block; padding: 4px 10px; background: #ffc107; color: #000; text-decoration: none; border-radius: 3px; font-size: 12px; margin-left: 10px;">
                        Block User
                    </a>
                <?php else: ?>
                    <a href="user_toggle_status.php?id=<?= $user['id'] ?>&tab=<?= h($backTab) ?>" 
                    onclick="return confirm('Unblock this user?')"
                    style="display: inline-block; padding: 4px 10px; background: #28a745; color: white; text-decoration: none; border-radius: 3px; font-size: 12px; margin-left: 10px;">
                        Unblock User
                    </a>
                <?php endif; ?>
            <?php endif; ?>
        </td>
    </tr>
    <tr><th>Registered</th><td><?= h($user['created_at']) ?></td></tr>
</table>

<?php include '../../templates/footer.php'; ?>