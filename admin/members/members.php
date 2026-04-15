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
    $sql .= " AND (id LIKE '%$search%' OR username LIKE '%$search%' OR email LIKE '%$search%' OR full_name LIKE '%$search%')";
}

$users = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

// import header
include '../../templates/header.php';
?>

<h1>Member Management</h1>

<div style="margin-bottom: 20px; border-bottom: 1px solid #ddd; padding-bottom: 10px;">
    <a href="?tab=member<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" 
       style="display: inline-block; padding: 10px 20px; text-decoration: none; border-radius: 5px 5px 0 0; 
              <?= $activeTab == 'member' ? 'background: #007bff; color: white;' : 'background: #f1f1f1; color: #333;' ?>">
        👥 Members (<?= $memberCount ?>)
    </a>
    <a href="?tab=admins<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" 
       style="display: inline-block; padding: 10px 20px; text-decoration: none; border-radius: 5px 5px 0 0; 
              <?= $activeTab == 'admins' ? 'background: #007bff; color: white;' : 'background: #f1f1f1; color: #333;' ?>">
        👑 Admins (<?= $adminCount ?>)
    </a>
</div>

<form method="GET" action="" style="margin-bottom: 20px;">
    <input type="hidden" name="tab" value="<?= h($activeTab) ?>">
    <div style="display: flex; gap: 10px; align-items: center;">
        <input type="text" name="search" placeholder="🔍 Search by ID, Username, Email or Name..." 
               value="<?= h($search) ?>" 
               style="flex: 1; padding: 12px 15px; border: 1px solid #ddd; border-radius: 25px; font-size: 14px; outline: none;">
        <button type="submit" style="padding: 12px 24px; background: #007bff; color: white; border: none; border-radius: 25px; cursor: pointer;">Search</button>
        <?php if (!empty($search)): ?>
            <a href="?tab=<?= h($activeTab) ?>" style="padding: 12px 24px; background: #6c757d; color: white; text-decoration: none; border-radius: 25px;">Reset</a>
        <?php endif; ?>
    </div>
</form>


<table border="1" cellpadding="10">
    <thread>
        <tr>
            <th>ID</th>
            <th>Profile Photo</th>
            <th>Username</th>
            <th>Full Name</th>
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
            <td><?= h($user['full_name'] ?? '-') ?></td>
            <td><?= h($user['email']) ?></td>
            <td><?= h($user['phone'] ?? '-') ?></td>
            <td><?= h($user['status'] ?? 'active') ?></td>
            <td><a href="member_detail.php?id=<?= $user['id'] ?>" style="display: inline-block; padding: 4px 10px; background: #007bff; color: white; text-decoration: none; border-radius: 3px; font-size: 12px;">View</a></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php include '../../templates/footer.php'; ?>