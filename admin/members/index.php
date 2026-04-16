<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

requireAdmin();

$activeTab = get('tab', 'member');
$search    = get('search', '');
$page      = get('page', 1);
$perPage   = 10;
$offset    = ($page - 1) * $perPage;

$stmt        = $pdo->query("SELECT COUNT(*) FROM user WHERE role = 'member'");
$memberCount = $stmt->fetchColumn();
$stmt        = $pdo->query("SELECT COUNT(*) FROM user WHERE role = 'admin'");
$adminCount  = $stmt->fetchColumn();

if ($activeTab == 'member') {
    $sql = "SELECT * FROM user WHERE role = 'member'";
} else {
    $sql = "SELECT * FROM user WHERE role = 'admin'";
}

$countSql = $sql;
if (!empty($search)) {
    $sql      .= " AND (username LIKE '%$search%' OR email LIKE '%$search%' OR full_name LIKE '%$search%' OR id LIKE '%$search%')";
    $countSql .= " AND (username LIKE '%$search%' OR email LIKE '%$search%' OR full_name LIKE '%$search%' OR id LIKE '%$search%')";
}

$total      = $pdo->query($countSql)->fetchColumn();
$totalPages = ceil($total / $perPage);

$sql  .= " ORDER BY id DESC LIMIT $offset, $perPage";
$users = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

include '../../templates/header.php';
?>

<h1>User Management</h1>

<!-- Tabs -->
<div class="members-tabs">
    <a href="?tab=member<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>"
       class="tab-link <?= $activeTab == 'member' ? 'tab-active' : '' ?>">
        👥 Members (<?= $memberCount ?>)
    </a>
    <a href="?tab=admin<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>"
       class="tab-link <?= $activeTab == 'admin' ? 'tab-active' : '' ?>">
        👑 Admins (<?= $adminCount ?>)
    </a>
</div>

<!-- Search -->
<div class="members-search-bar">
    <form method="GET" action="" class="members-search-form">
        <input type="hidden" name="tab" value="<?= h($activeTab) ?>">
        <input type="text" name="search"
               placeholder="Search by ID, Username, Name or Email..."
               value="<?= h($search) ?>">
        <button type="submit" class="members-search-submit">🔍 Search</button>
        <?php if (!empty($search)): ?>
            <a href="?tab=<?= h($activeTab) ?>" class="members-search-reset">Reset</a>
        <?php endif; ?>
    </form>
</div>

<!-- User table -->
<table class="members-table" border="1" cellpadding="10">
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
                        <img src="<?= BASE_URL . 'assets/uploads/profiles/' . h($user['photo_url']) ?>"
                             class="cart-thumb" style="border-radius: 50%;">
                    <?php else: ?>
                        <div class="member-avatar-placeholder">
                            <?= strtoupper(substr($user['full_name'] ?? $user['username'], 0, 1)) ?>
                        </div>
                    <?php endif; ?>
                </td>
                <td><?= h($user['username']) ?></td>
                <td><?= h($user['full_name'] ?? '-') ?></td>
                <td><?= h($user['email']) ?></td>
                <td><?= h($user['phone'] ?? '-') ?></td>
                <td>
                    <?php $status = $user['status'] ?? 'active'; ?>
                    <span class="member-status <?= $status == 'active' ? 'member-status-active' : 'member-status-inactive' ?>">
                        <?= h($status) ?>
                    </span>
                </td>
                <td class="member-actions">
                    <a href="user_detail.php?id=<?= $user['id'] ?>&tab=<?= h($activeTab) ?>"
                       class="btn btn-primary btn-sm">View</a>

                    <?php if ($user['id'] != $_SESSION['user_id']): ?>
                        <?php if ($user['status'] == 'active'): ?>
                            <a href="user_toggle_status.php?id=<?= $user['id'] ?>&tab=<?= h($activeTab) ?>"
                               class="btn-block-user confirm-btn"
                               data-confirm="Block this user? They will not be able to login.">Block</a>
                        <?php else: ?>
                            <a href="user_toggle_status.php?id=<?= $user['id'] ?>&tab=<?= h($activeTab) ?>"
                               onclick="return confirm('Unblock this user? They will be able to login again.')"
                               class="btn-unblock-user">Unblock</a>
                        <?php endif; ?>

                        <a href="user_delete.php?id=<?= $user['id'] ?>&tab=<?= h($activeTab) ?>"
                           onclick="return confirm('Delete this user?')"
                           class="btn-delete-user">Delete</a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr>
                <td colspan="8" class="members-empty">
                    <?= !empty($search)
                        ? "No results found for '" . h($search) . "'"
                        : "No $activeTab found." ?>
                </td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>

<!-- Pagination -->
<?php if ($totalPages > 1): ?>
<div class="members-pagination">
    <?php if ($page > 1): ?>
        <a href="?tab=<?= h($activeTab) ?>&page=<?= $page - 1 ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>"
           class="members-page-link">« Prev</a>
    <?php endif; ?>

    <?php for ($i = 1; $i <= min(5, $totalPages); $i++): ?>
        <a href="?tab=<?= h($activeTab) ?>&page=<?= $i ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>"
           class="members-page-link <?= $page == $i ? 'members-page-active' : '' ?>">
            <?= $i ?>
        </a>
    <?php endfor; ?>

    <?php if ($totalPages > 5): ?>
        <span class="members-page-ellipsis">...</span>
        <a href="?tab=<?= h($activeTab) ?>&page=<?= $totalPages ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>"
           class="members-page-link"><?= $totalPages ?></a>
    <?php endif; ?>

    <?php if ($page < $totalPages): ?>
        <a href="?tab=<?= h($activeTab) ?>&page=<?= $page + 1 ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>"
           class="members-page-link">Next »</a>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php include '../../templates/footer.php'; ?>