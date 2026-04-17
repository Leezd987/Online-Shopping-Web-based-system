<?php

require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

requireAdmin();

$activeTab = get('tab', 'member');
$search = get('search', '');

// Get the number of members
$stmt = $pdo->query("SELECT COUNT(*) FROM user WHERE role = 'member'");
$memberCount = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM user WHERE role = 'admin'");
$adminCount = $stmt->fetchColumn();

// Get member list
if ($activeTab == 'member') {
    $sql = "SELECT * FROM user WHERE role = 'member'";
} else {
    $sql = "SELECT * FROM user WHERE role = 'admin'";
}

if (!empty($search)) {
    $sql .= " AND (id LIKE '%$search%' OR username LIKE '%$search%' OR email LIKE '%$search%' OR full_name LIKE '%$search%')";
}

$users = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

// Import header
include '../../templates/header.php';
?>

<h1>Member Management</h1>

<!-- Tabs -->
<div class="members-tabs">
    <a href="?tab=member<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" 
        class="tab-link <?= $activeTab == 'member' ? 'tab-active' : '' ?>">
        👥 Members (<?= $memberCount ?>)
    </a>
    <a href="?tab=admins<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" 
            class="tab link <?= $activeTab == 'admins' ? 'tab-active' : '' ?>">
        👑 Admins (<?= $adminCount ?>)
    </a>
</div>

<!-- Search -->
<form method="GET" action="" class="search-form">
    <input type="hidden" name="tab" value="<?= h($activeTab) ?>">
    <div class="search-wrapper">
        <input type="text" name="search" placeholder="🔍 Search by ID, Username, Email or Name..." 
               value="<?= h($search) ?>" class="search input">
        <button type="submit" class="search-btn">Search</button>
        <?php if (!empty($search)): ?>
            <a href="?tab=<?= h($activeTab) ?>" class="reset-btn">Reset</a>
        <?php endif; ?>
    </div>
</form>

<!-- User table -->
<table class="members-table">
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
                    <img src="<?=  BASE_URL . 'assets/uploads/profiles/' . h($user['photo_url']) ?>" class="avatar-img">
                <?php else: ?>
                    <span class="avatar-placeholder">📷</span>
                <?php endif; ?>
            </td>
            <td><?= h($user['username']) ?></td> 
            <td><?= h($user['full_name'] ?? '-') ?></td>
            <td><?= h($user['email']) ?></td>
            <td><?= h($user['phone'] ?? '-') ?></td>
            <td>
                <span class="status-badge <?= ($user['status'] ?? 'active') == 'active' ? 'status-active' : 'status-inactive' ?>">                
                    <?= h($user['status'] ?? 'active') ?>
                </span>
            </td>
            <td>
                <a href="member_detail.php?id=<?= $user['id'] ?>" class="view-btn">View</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php include '../../templates/footer.php'; ?>