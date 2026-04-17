<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

requireAdmin();

$id = get('id', 0);

// Get member info
$stmt = $pdo->prepare("SELECT * FROM user WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("User not found.");
}

$backTab = get('tab', 'member');

// Include header
include '../../templates/header.php';
?>

<h1>User Details</h1>
<a href="members.php?tab=<?= h($backTab) ?>">← Back to List</a>

<table class="detail-table">
    <tr><th>ID</th><td><?= h($user['id']) ?></td></tr>
    <tr>
        <th>Photo</th>
        <td>
            <?php if (!empty($user['photo_url'])): ?>
                <img src="<?= BASE_URL . 'assets/uploads/profiles/' . h($user['photo_url']) ?>" class="detail-avatar">
            <?php else: ?>
                <div class="detail-avatar-placeholder">No photo</div>
            <?php endif; ?>
        </td>
    </tr>
    <tr><th>Username</th><td><?= h($user['username']) ?></td></tr>
    <tr><th>Full Name</th><td><?= h($user['full_name'] ?? '-') ?></td></tr>
    <tr><th>Email</th><td><?= h($user['email']) ?></td></tr>
    <tr><th>Phone</th><td><?= h($user['phone'] ?? '-') ?></td></tr>
    <tr><th>Address</th><td><?= h($user['address'] ?? '-') ?></td></tr>
    <tr><th>City</th><td><?= h($user['city'] ?? '-') ?></td></tr>
    <tr><th>Postal Code</th><td><?= h($user['postal_code'] ?? '-') ?></td></tr></table>
    <tr><th>Role: </th><td><?= h($user['role']) ?></td></tr>
    <tr><th>Status: </th><td><?= h($user['status'] ?? 'active') ?></td></tr>
    <tr><th>Registered: </th><td><?= h($user['created_at']) ?></td></tr>
</table>

<?php include '../../templates/footer.php'; ?>