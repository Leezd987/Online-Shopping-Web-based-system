<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

requireAdmin();

$action = get('action', 'list');
$id = get('id', 0);
$message = '';
$error = '';

// delete function
if ($action == 'delete' && $id > 0) {
    if ($id == $_SESSION['user_id']){
        $error = "You cannot delete your own account.";
    } else {
        $stmt = $pdo->prepare("DELETE FROM user WHERE id = ? AND role = 'admin'");
        $stmt->execute([$id]);
        $message = "Admin deleted successfully.";
    }
    header("Location: admin_crud.php?message=". urlencode($message) . "&error=" . urlencode($error));
    exit();
}

// create/update
if (isPost()) {
    $username = post('username');
    $email = post('email');
    $name = post('name');
    $phone = post('phone');
    $password = post('password');
    $status = post('status', 'active');

    if (empty($username) || empty($email) || empty($name)) {
        $error = "Username, Email and Name are required.";
    } else if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } else {
        if ($action == 'edit' && $id > 0) {
            if (!empty($password)) {
                $hashhed = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE user SET username=?, email=?, full_name=?, phone=?, password_hash=?, status=? WHERE id=? AND role='admin'");
                $stmt->execute([$username, $email, $name, $phone, $hashhed, $status, $id]);
            } else {
                $stmt = $pdo->prepare("UPDATE user SET username=?, email=?, full_name=?, phone=?, status=? WHERE id=? AND role='admin'");
                $stmt->execute([$username, $email, $name, $phone, $status, $id]);
            }
            $message = "Admin updated successfully.";
        } else {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM user WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            if ($stmt->fetchColumn() > 0) {
                $error = "Username or email already exists.";
            } else {
                $hashhed = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO user (username, email, full_name, phone, password_hash, role, status) VALUES (?, ?, ?, ?, ?, 'admin', ?)");
                $stmt->execute([$username, $email, $name, $phone, $hashhed, $status]);
                $message = "Admin created successfully.";
            }
        }
    }

    if(!empty($error)) {
        header("Location: admin_crud.php?action=$action&id=$id&error=" . urlencode($error));
    } else {
        header("Location: admin_crud.php?message=" . urlencode($message));
    }
    exit();
}

//get data for edit
$editData = null;
if ($action == 'edit' && $id > 0){
    $stmt = $pdo->prepare("SELECT * FROM user WHERE id = ? AND role = 'admin'");
    $stmt->execute([$id]);
    $editData = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$editData) {
        die("Admin not found.");
    }
}

//get all admins
$stmt = $pdo->query("SELECT * FROM user WHERE role = 'admin' ORDER BY id DESC");
$admins = $stmt->fetchAll(PDO::FETCH_ASSOC);

include '../../templates/header.php';
?>

<h1>Admin Management</h1>

<!-- show message -->
<?php if (get('message')): ?>
    <p class="alert-success"><?= h(get('message')) ?></p>
<?php endif; ?>
<?php if(get('error')): ?>
    <p class="alert-error"><?= h(get('error')) ?></p>
<?php endif; ?>

<!-- Add New Admin Button -->
<a href="admin_crud.php?action=create" class="btn-add">+ Add New Admin</a>

<!-- Admin List Table -->
<table class="admin-table">
    <thead>
        <tr>
            <th>ID</th>
            <th>Username</th>
            <th>Name</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($admins as $admin): ?>
        <tr>
            <td><?= h($admin['id']) ?></td>
            <td><?= h($admin['username']) ?></td>
            <td><?= h($admin['full_name'] ?? '-') ?></td>
            <td><?= h($admin['email']) ?></td>
            <td><?= h($admin['phone'] ?? '-') ?></td>
            <td>
                <span class="status-badge <?= $admin['status'] == 'active' ? 'status-active' : 'status-inactive' ?>">
                    <?= h($admin['status']) ?>
                </span>
            </td>
            <td>
                <a href="admin_crud.php?action=edit&id=<?= $admin['id'] ?>" class="edit-link">Edit</a>
                <?php if ($admin['id'] != $_SESSION['user_id']): ?>
                    | <a href="admin_crud.php?action=delete&id=<?= $admin['id'] ?>" 
                         class="delete-link confirm-delete"
                         data-confirm="Are you sure you want to delete this admin?">Delete</a>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<!-- ========== CREATE / EDIT FORM ========== -->
<?php if ($action == 'create' || $action == 'edit'): ?>
<div class="form-container">
    <h2><?= $action == 'create' ? 'Add New Admin' : 'Edit Admin' ?></h2>
    
    <form method="POST" action="">
        <div class="form-group">
            <label>Username *</label>
            <input type="text" name="username" value="<?= $editData ? h($editData['username']) : '' ?>" required class="form-control">
        </div>
        
        <div class="form-group">
            <label>Email *</label>
            <input type="email" name="email" value="<?= $editData ? h($editData['email']) : '' ?>" required class="form-control">
        </div>
        
        <div class="form-group">
            <label>Full Name *</label>
            <input type="text" name="name" value="<?= $editData ? h($editData['full_name'] ?? '') : '' ?>" required class="form-control">
        </div>
        
        <div class="form-group">
            <label>Phone</label>
            <input type="text" name="phone" value="<?= $editData ? h($editData['phone'] ?? '') : '' ?>" class="form-control">
        </div>
        
        <div class="form-group">
            <label>Password <?= $action == 'edit' ? '(leave blank to keep current)' : '*' ?></label>
            <input type="password" name="password" <?= $action == 'create' ? 'required' : '' ?> class="form-control">
        </div>
        
        <div class="form-group">
            <label>Status</label>
            <select name="status" class="form-select">
                <option value="active" <?= $editData && $editData['status'] == 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= $editData && $editData['status'] == 'inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
        </div>
        
        <button type="submit" class="btn-save">Save</button>
        <a href="admin_crud.php" class="btn-cancel">Cancel</a>
    </form>
</div>
<?php endif; ?>

<?php include '../../templates/footer.php'; ?>
