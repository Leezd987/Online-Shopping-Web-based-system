<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

requireAdmin();

$activeTab = get('tab', 'member');
$search = get('search', '');
$page = get('page', 1);
$perPage = 10;
$offset = ($page - 1) * $perPage;

// get quantity
$stmt = $pdo->query("SELECT COUNT(*) FROM user WHERE role = 'member'");
$memberCount = $stmt->fetchColumn();
$stmt = $pdo->query("SELECT COUNT(*) FROM user WHERE role = 'admin'");
$adminCount = $stmt->fetchColumn();

if ($activeTab == 'member') {
    $sql = "SELECT * FROM user WHERE role = 'member'";
} else {
    $sql = "SELECT * FROM user WHERE role = 'admin'";
}

$countSql = $sql;
if (!empty($search)) {
    $sql .= " AND (username LIKE '%$search%' OR email LIKE '%$search%' OR full_name LIKE '%$search%' OR id LIKE '%$search%')";
    $countSql .= " AND (username LIKE '%$search%' OR email LIKE '%$search%' OR full_name LIKE '%$search%' OR id LIKE '%$search%')";
}

$total = $pdo->query($countSql)->fetchColumn();
$totalPages = ceil($total / $perPage);

$sql .= " ORDER BY id DESC LIMIT $offset, $perPage";
$users = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

include '../../templates/header.php';
?>

<h1>User Management</h1>

<!-- tab -->
<div style="margin-bottom: 20px; border-bottom: 1px solid #ddd; padding-bottom: 10px;">
    <a href="?tab=member<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" 
       style="padding: 10px 20px; text-decoration: none; display: inline-block; <?= $activeTab == 'member' ? 'background: #007bff; color: white; border-radius: 5px;' : 'color: #333;' ?>">
        👥 Members (<?= $memberCount ?>)
    </a>
    <a href="?tab=admin<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" 
       style="padding: 10px 20px; text-decoration: none; display: inline-block; <?= $activeTab == 'admin' ? 'background: #007bff; color: white; border-radius: 5px;' : 'color: #333;' ?>">
        👑 Admins (<?= $adminCount ?>)
    </a>
</div>

<!-- search -->
<div style="margin-bottom: 20px; padding: 15px; background: #f9f9f9; border-radius: 5px;">
    <form method="GET" action="" style="display: flex; gap: 10px;">
        <input type="hidden" name="tab" value="<?= h($activeTab) ?>">
        <input type="text" name="search" placeholder="Search by ID, Username, Name or Email..." 
               value="<?= h($search) ?>" style="flex: 1; padding: 8px;">
        <button type="submit" style="padding: 8px 16px; background: #007bff; color: white; border: none; border-radius: 5px;">🔍 Search</button>
        <?php if (!empty($search)): ?>
            <a href="?tab=<?= h($activeTab) ?>" style="padding: 8px 16px; background: #6c757d; color: white; text-decoration: none; border-radius: 5px;">Reset</a>
        <?php endif; ?>
    </form>
</div>

<!-- member list -->
<table border="1" cellpadding="10" style="width: 100%; border-collapse: collapse;">
    <thead>
        <tr>
            <th>ID</th>
            <th>Profile Photo</th>
            <th>Username</th>
            <th>Full Name</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Status</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        <?php if (count($users) > 0): ?>
            <?php foreach ($users as $user): ?>
            <tr>
                <td><?= h($user['id']) ?></td>
                <td>
                    <?php if (!empty($user['photo_url'])): ?>
                        <img src="<?= BASE_URL . 'assets/uploads/profiles/' . h($user['photo_url']) ?>" style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover;">
                    <?php else: ?>
                        <div style="width: 40px; height: 40px; border-radius: 50%; background: #ccc; display: inline-flex; align-items: center; justify-content: center;">
                            <?= strtoupper(substr($user['full_name'] ?? $user['username'], 0, 1)) ?>
                        </div>
                    <?php endif; ?>
                </td>
                <td><?= h($user['username']) ?></td>
                <td><?= h($user['full_name'] ?? '-') ?></td>
                <td><?= h($user['email']) ?></td>
                <td><?= h($user['phone'] ?? '-') ?></td>
                <td>
                    <span style="padding: 3px 8px; border-radius: 3px; <?= ($user['status'] ?? 'active') == 'active' ? 'background: #28a745; color: white;' : 'background: #dc3545; color: white;' ?>">
                        <?= h($user['status'] ?? 'active') ?>
                    </span>
                </td>
                <td style="white-space: nowrap;">
                    <a href="user_detail.php?id=<?= $user['id'] ?>&tab=<?= h($activeTab) ?>" 
                    style="display: inline-block; padding: 6px 16px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; font-size: 14px;">View</a>
                    <?php if ($user['id'] != $_SESSION['user_id']): ?>
                        <!-- block/unblock button -->
                        <?php if ($user['status'] == 'active'): ?>
                            <a href="user_toggle_status.php?id=<?= $user['id'] ?>&tab=<?= h($activeTab) ?>" 
                            onclick="return confirm('Block this user? They will not be able to login.')"
                            style="display: inline-block; padding: 6px 14px; background: #ffc107; color: #000; text-decoration: none; border-radius: 5px; font-size: 14px; margin-left: 8px;">
                                Block
                            </a>
                        <?php else: ?>
                            <a href="user_toggle_status.php?id=<?= $user['id'] ?>&tab=<?= h($activeTab) ?>" 
                            onclick="return confirm('Unblock this user? They will be able to login again.')"
                            style="display: inline-block; padding: 6px 14px; background: #28a745; color: white; text-decoration: none; border-radius: 5px; font-size: 14px; margin-left: 8px;">
                                Unblock
                            </a>
                        <?php endif; ?>
                        
                        <a href="user_delete.php?id=<?= $user['id'] ?>&tab=<?= h($activeTab) ?>" 
                        onclick="return confirm('Delete this user?')"
                        style="display: inline-block; padding: 6px 14px; background: #dc3545; color: white; text-decoration: none; border-radius: 5px; font-size: 14px; margin-left: 8px;">
                            Delete
                        </a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr>
                <td colspan="8" style="text-align: center; padding: 40px;">
                    <?= !empty($search) ? "No results found for '" . h($search) . "'" : "No $activeTab found." ?>
                </td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>

<?php if ($totalPages > 1): ?>
<div style="margin-top: 20px; text-align: center;">
    <?php if ($page > 1): ?>
        <a href="?tab=<?= h($activeTab) ?>&page=<?= $page - 1 ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" 
           style="padding: 5px 10px; margin: 0 2px; border: 1px solid #ddd; text-decoration: none; color: #007bff;">
            « Prev
        </a>
    <?php endif; ?>
    
    <?php for ($i = 1; $i <= min(5, $totalPages); $i++): ?>
        <a href="?tab=<?= h($activeTab) ?>&page=<?= $i ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" 
           style="padding: 5px 10px; margin: 0 2px; border: 1px solid #ddd; text-decoration: none; <?= $page == $i ? 'background: #007bff; color: white;' : 'color: #007bff;' ?>">
            <?= $i ?>
        </a>
    <?php endfor; ?>
    
    <?php if ($totalPages > 5): ?>
        <span style="padding: 5px 10px;">...</span>
        <a href="?tab=<?= h($activeTab) ?>&page=<?= $totalPages ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" 
           style="padding: 5px 10px; margin: 0 2px; border: 1px solid #ddd; text-decoration: none; color: #007bff;">
            <?= $totalPages ?>
        </a>
    <?php endif; ?>
    
    <?php if ($page < $totalPages): ?>
        <a href="?tab=<?= h($activeTab) ?>&page=<?= $page + 1 ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" 
           style="padding: 5px 10px; margin: 0 2px; border: 1px solid #ddd; text-decoration: none; color: #007bff;">
            Next »
        </a>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php include '../../templates/footer.php'; ?>