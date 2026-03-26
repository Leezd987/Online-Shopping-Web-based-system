<?php

require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

requireAdmin();

$activeTab = get('tab', 'member');
$search = get('search', '');

// get the number of members
$stmt = $pdo->query("SELECT COUNT(*) FROM user WHERE role = 'member'");
$memberCount = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM user WHERE role = 'admin'");
$adminCount = $stmt->fetchColumn();

// get member list
if ($activeTab == 'member') {
    $sql = "SELECT * FROM user WHERE role = 'member'";
} else {
    $sql = "SELECT * FROM user WHERE role = 'admin'";
}

if (!empty($search)) {
    $sql .= " AND (username LIKE '&$search%' OR email LIKE '%$search%' OR name LIKE '%$search%')";
}

$users = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

// import header
include '../../templates/header.php';
?>

<h1>Member Management</h1>

<div>
    <a href="?tab=member<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>">Member (<?= $memberCount ?>)</a>
    <A href="?tab=admins<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>">Admins (<?= $adminCount ?>)</a>
</div>

<form method="GET" action="">
    <input type="hidden" name="tab" value="<?= h($activeTab) ?>">
    <input type="text" name="search" placeholder="Search..." value="<?= h($search) ?>">
    <button type="submit">Search</button>
    <?php if (!empty($search)): ?>
        <a href="?tab=<?= h($activeTab) ?>">Reser</a>
    <?php endif; ?>
</form>


<table border="1" cellpadding="10">
    <thread>
        <tr>
            <th>ID</th>
            <th>Photo</th>
            <th>Username</th>
            <th>Name</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Status</th>
            <td>Action</td>
        </tr>
    </thread>
    <tbody>
        <?php foreach ($users as $user): ?>
        <tr>
            <td><?=  h($user['id']) ?></td>
            <td>
                <?php if (!empty($user['photo_url'])): ?>
                    <img src="<?=  BASE_URL . 'assets/uploads/profiles/' . h($user['photo_url']) ?>" width="50" height="50">
                <?php else: ?>
                    📷
                <?php endif; ?>
            </td>
            <td><?= h($user['username']) ?></td> 
            <td><?= h($user['name'] ?? '-') ?></td>
            <td><?= h($user['email']) ?></td>
            <td><?= h($user['phone'] ?? '-') ?></td>
            <td><?= h($user['status'] ?? 'active') ?></td>
            <td><a href="member_detail.php?id=<?= $user['id'] ?>">View</a></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php include '../../templates/footer.php'; ?>

