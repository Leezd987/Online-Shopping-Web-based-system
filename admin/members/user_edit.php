<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

requireAdmin();

$id = get('id', 0);
$backTab = get('tab', 'member');
$message = '';
$error = '';

// Get user details
$stmt = $pdo->prepare("SELECT * FROM user WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("User not found.");
}

// Handle form submission
if (isPost()) {
    $full_name = post('full_name');
    $phone = post('phone');
    $address = post('address');
    $city = post('city');
    $postal_code = post('postal_code');
    
    if (empty($full_name)) {
        $error = "Full name is required.";
    } else {
        $stmt = $pdo->prepare("UPDATE user SET full_name = ?, phone = ?, address = ?, city = ?, postal_code = ? WHERE id = ?");
        $stmt->execute([$full_name, $phone, $address, $city, $postal_code, $id]);
        $message = "User updated successfully.";
        
        // Retrieve user information
        $stmt = $pdo->prepare("SELECT * FROM user WHERE id = ?");
        $stmt->execute([$id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

include '../../templates/header.php';
?>

<h1>Edit User</h1>
<a href="index.php?tab=<?= h($backTab) ?>" class="back-btn">← Back to List</a>

<?php if ($message): ?>
    <div class="alert alert-success"><?= h($message) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-error"><?= h($error) ?></div>
<?php endif; ?>

<div class="edit-user-form">
    <form method="POST" action="">
        <div class="form-group">
            <label>Username</label>
            <input type="text" value="<?= h($user['username']) ?>" disabled class="form-control">
        </div>
        
        <div class="form-group">
            <label>Email</label>
            <input type="email" value="<?= h($user['email']) ?>" disabled class="form-control">
        </div>
        
        <div class="form-group">
            <label>Full Name *</label>
            <input type="text" name="full_name" value="<?= h($user['full_name'] ?? '') ?>" required class="form-control">
        </div>
        
        <div class="form-group">
            <label>Phone</label>
            <input type="text" name="phone" value="<?= h($user['phone'] ?? '') ?>" class="form-control">
        </div>
        
        <div class="form-group">
            <label>Address</label>
            <textarea name="address" rows="3" class="form-control"><?= h($user['address'] ?? '') ?></textarea>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label>City</label>
                <input type="text" name="city" value="<?= h($user['city'] ?? '') ?>" class="form-control">
            </div>
            <div class="form-group">
                <label>Postal Code</label>
                <input type="text" name="postal_code" value="<?= h($user['postal_code'] ?? '') ?>" class="form-control">
            </div>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save Changes</button>
            <a href="index.php?tab=<?= h($backTab) ?>" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php include '../../templates/footer.php'; ?>