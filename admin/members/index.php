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

// ========== CREATE / UPDATE / DELETE ==========
$action = get('action', '');
$editId = get('edit_id', 0);
$deleteId = get('delete_id', 0);
$message = '';
$error = '';

// Delete
if ($deleteId > 0 && $activeTab == 'admin') {
    if ($deleteId == $_SESSION['user_id']) {
        $error = "You cannot delete your own account.";
    } else {
        $stmt = $pdo->prepare("DELETE FROM user WHERE id = ? AND role = 'admin'");
        $stmt->execute([$deleteId]);
        $message = "Admin deleted successfully.";
    }
    header("Location: index.php?tab=admin&message=" . urlencode($message) . "&error=" . urlencode($error));
    exit();
}

// Create/Update
if (isPost() && isset($_POST['save_admin'])) {
    $username = post('username');
    $email = post('email');
    $name = post('name');
    $phone = post('phone');
    $password = post('password');
    $status = post('status', 'active');
    $adminId = post('admin_id', 0);

    if (empty($username) || empty($email) || empty($name)) {
        $error = "Username, Email and Name are required.";
    } else if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } else {
        if ($adminId > 0) {
            // Update
            if (!empty($password)) {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE user SET username=?, email=?, full_name=?, phone=?, password_hash=?, status=? WHERE id=? AND role='admin'");
                $stmt->execute([$username, $email, $name, $phone, $hashed, $status, $adminId]);
            } else {
                $stmt = $pdo->prepare("UPDATE user SET username=?, email=?, full_name=?, phone=?, status=? WHERE id=? AND role='admin'");
                $stmt->execute([$username, $email, $name, $phone, $status, $adminId]);
            }
            $message = "Admin updated successfully.";
        } else {
            // Create
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM user WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            if ($stmt->fetchColumn() > 0) {
                $error = "Username or email already exists.";
            } else {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO user (username, email, full_name, phone, password_hash, role, status) VALUES (?, ?, ?, ?, ?, 'admin', ?)");
                $stmt->execute([$username, $email, $name, $phone, $hashed, $status]);
                $message = "Admin created successfully.";
            }
        }
    }
    header("Location: index.php?tab=admin&message=" . urlencode($message) . "&error=" . urlencode($error));
    exit();
}

// Get editing data
$editAdmin = null;
if ($editId > 0 && $activeTab == 'admin') {
    $stmt = $pdo->prepare("SELECT * FROM user WHERE id = ? AND role = 'admin'");
    $stmt->execute([$editId]);
    $editAdmin = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get quantity
$stmt = $pdo->query("SELECT COUNT(*) FROM user WHERE role = 'member'");
$memberCount = $stmt->fetchColumn();
$stmt = $pdo->query("SELECT COUNT(*) FROM user WHERE role = 'admin'");
$adminCount = $stmt->fetchColumn();

// Get user list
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

<!-- Messsage -->
<?php if (get('message')): ?>
    <div class="alert alert-success"><?= h(get('message')) ?></div>
<?php endif; ?>
<?php if (get('error')): ?>
    <div class="alert alert-error"><?= h(get('error')) ?></div>
<?php endif; ?>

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
<table class="members-table">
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
                    <?php if (!empty($user['photo_url']) && $user['photo_url'] != 'default.jpg'): ?>
                        <img src="<?= BASE_URL . 'assets/uploads/profiles/' . h($user['photo_url']) ?>" class="avatar-img">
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
                    <span class="member-status <?= ($user['status'] ?? 'active') == 'active' ? 'member-status-active' : 'member-status-inactive' ?>">
                        <?= h($user['status'] ?? 'active') ?>
                    </span>
                </td>
                <td class="member-actions">
                    <a href="user_detail.php?id=<?= $user['id'] ?>&tab=<?= h($activeTab) ?>" class="btn btn-primary btn-sm">View</a>
                    
                    <a href="user_edit.php?id=<?= $user['id'] ?>&tab=<?= h($activeTab) ?>" class="btn btn-warning btn-sm">Edit</a>
    
                    <?php if ($user['id'] != $_SESSION['user_id']): ?>
                        <?php if ($activeTab == 'admin'): ?>
                            <a href="?tab=admin&delete_id=<?= $user['id'] ?>" 
                            class="btn btn-danger btn-sm confirm-btn"
                            data-confirm="Delete this admin?">Delete</a>
                        <?php endif; ?>
                        
                        <?php if ($activeTab == 'member'): ?>
                            <?php if ($user['role'] == 'member'): ?>
                                <a href="user_toggle_role.php?id=<?= $user['id'] ?>&tab=member" 
                                class="btn btn-warning btn-sm confirm-btn"
                                data-confirm="Promote to Admin?">Make as Admin</a>
                            <?php else: ?>
                                <a href="user_toggle_role.php?id=<?= $user['id'] ?>&tab=member" 
                                class="btn btn-secondary btn-sm confirm-btn"
                                data-confirm="Demote to Member?">Make as Member</a>
                            <?php endif; ?>
                            <?php if (($user['status'] ?? 'active') == 'active'): ?>
                                <a href="user_toggle_status.php?id=<?= $user['id'] ?>&tab=member" 
                                class="btn btn-warning btn-sm confirm-btn"
                                data-confirm="Block this user? They will not be able to login.">Block</a>
                            <?php else: ?>
                                <a href="user_toggle_status.php?id=<?= $user['id'] ?>&tab=member" 
                                class="btn btn-success btn-sm confirm-btn"
                                data-confirm="Unblock this user? They will be able to login again.">Unblock</a>
                            <?php endif; ?>
                            
                            <a href="user_delete.php?id=<?= $user['id'] ?>&tab=member" 
                            class="btn btn-danger btn-sm confirm-btn"
                            data-confirm="Delete this user?">Delete</a>
                        <?php endif; ?>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr>
                <td colspan="8" class="members-empty">
                    <?= !empty($search) ? "No results found for '" . h($search) . "'" : "No $activeTab found." ?>
                </td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>

<!-- Pagination -->
<?php if ($totalPages > 1): ?>
<div class="members-pagination">
    <?php if ($page > 1): ?>
        <a href="?tab=<?= h($activeTab) ?>&page=<?= $page - 1 ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" class="members-page-link">« Prev</a>
    <?php endif; ?>

    <?php for ($i = 1; $i <= min(5, $totalPages); $i++): ?>
        <a href="?tab=<?= h($activeTab) ?>&page=<?= $i ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>"
           class="members-page-link <?= $page == $i ? 'members-page-active' : '' ?>"><?= $i ?></a>
    <?php endfor; ?>

    <?php if ($totalPages > 5): ?>
        <span class="members-page-ellipsis">...</span>
        <a href="?tab=<?= h($activeTab) ?>&page=<?= $totalPages ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" class="members-page-link"><?= $totalPages ?></a>
    <?php endif; ?>

    <?php if ($page < $totalPages): ?>
        <a href="?tab=<?= h($activeTab) ?>&page=<?= $page + 1 ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" class="members-page-link">Next »</a>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Only Admin Tab displays Create/Edit Form -->
<?php if ($activeTab == 'admin'): ?>
<div class="form-container">
    <h2><?= $editAdmin ? 'Create New Account' : 'Add New Account' ?></h2>
    
    <form method="POST" action="">
        <input type="hidden" name="admin_id" value="<?= $editAdmin ? $editAdmin['id'] : 0 ?>">
        
        <div class="form-group">
            <label>Username *</label>
            <input type="text" name="username" value="<?= $editAdmin ? h($editAdmin['username']) : '' ?>" required class="form-control">
        </div>
        
        <div class="form-group">
            <label>Email *</label>
            <input type="email" name="email" value="<?= $editAdmin ? h($editAdmin['email']) : '' ?>" required class="form-control">
        </div>
        
        <div class="form-group">
            <label>Full Name *</label>
            <input type="text" name="name" value="<?= $editAdmin ? h($editAdmin['full_name'] ?? '') : '' ?>" required class="form-control">
        </div>
        
        <div class="form-group">
            <label>Phone</label>
            <input type="text" name="phone" value="<?= $editAdmin ? h($editAdmin['phone'] ?? '') : '' ?>" class="form-control">
        </div>
        
        <div class="form-group">
            <label>Password <?= $editAdmin ? '(leave blank to keep current)' : '*' ?></label>
            <input type="password" name="password" <?= !$editAdmin ? 'required' : '' ?> class="form-control">
        </div>
        
        <div class="form-group">
            <label>Status</label>
            <select name="status" class="form-select">
                <option value="active" <?= $editAdmin && $editAdmin['status'] == 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= $editAdmin && $editAdmin['status'] == 'inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
        </div>
        
        <button type="submit" name="save_admin" class="btn-save">Create Account</button>
        <?php if ($editAdmin): ?>
            <a href="?tab=admin" class="btn-cancel">Cancel</a>
        <?php endif; ?>
    </form>
</div>
<?php endif; ?>

<?php include '../../templates/footer.php'; ?>