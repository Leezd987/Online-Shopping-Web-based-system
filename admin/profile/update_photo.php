<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

requireAdmin();

$userId = $_SESSION['user_id'];
$message = '';
$error = '';

$stmt = $pdo->prepare("SELECT * FROM user WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Delete profile photo
if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    $uploadDir = __DIR__ . '/../../assets/uploads/profiles/';
    
    if (!empty($user['photo_url']) && file_exists($uploadDir . $user['photo_url'])) {
        unlink($uploadDir . $user['photo_url']);
    }
    
    $stmt = $pdo->prepare("UPDATE user SET photo_url = NULL WHERE id = ?");
    $stmt->execute([$userId]);
    
    header("Location: update_photo.php?message=" . urlencode("Profile photo deleted successfully."));
    exit();
}

// Upload profile photo
if (isPost()) {
    $file = $_FILES['photo'] ?? null;
    
    if ($file && $file['error'] === UPLOAD_ERR_OK) {
        $fileTmp = $file['tmp_name'];
        $fileSize = $file['size'];
        $fileType = mime_content_type($fileTmp);
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $allowedExt = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (!in_array($fileType, $allowedTypes) || !in_array($extension, $allowedExt)) {
            $error = "Only JPG, PNG, GIF, WEBP images are allowed.";
        } elseif ($fileSize > 2 * 1024 * 1024) {
            $error = "File size must be less than 2MB.";
        } else {
            $uploadDir = __DIR__ . '/../../assets/uploads/profiles/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            $newFileName = 'admin_' . $userId . '_' . time() . '.' . $extension;
            $uploadPath = $uploadDir . $newFileName;
            
            if (move_uploaded_file($fileTmp, $uploadPath)) {
                if (!empty($user['photo_url']) && file_exists($uploadDir . $user['photo_url'])) {
                    unlink($uploadDir . $user['photo_url']);
                }
                
                $stmt = $pdo->prepare("UPDATE user SET photo_url = ? WHERE id = ?");
                $stmt->execute([$newFileName, $userId]);
                $message = "Profile photo updated successfully!";
                
                $stmt = $pdo->prepare("SELECT * FROM user WHERE id = ?");
                $stmt->execute([$userId]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
            } else {
                $error = "Failed to upload file.";
            }
        }
    } else {
        $error = "Please select a file to upload.";
    }
}

include '../../templates/header.php';
?>

<h1 class="page-title">Update Profile Photo</h1>

<?php if (get('message')): ?>
    <div class="alert alert-success"><?= h(get('message')) ?></div>
<?php endif; ?>
<?php if ($message): ?>
    <div class="alert alert-success"><?= h($message) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-error"><?= h($error) ?></div>
<?php endif; ?>

<div class="profile-layout">

    <div class="profile-sidebar card">
        <?php
        $photoUrl = $user['photo_url'] ?? '';
        if (!empty($photoUrl) && $photoUrl !== 'default.jpg'):
        ?>
            <img src="<?= BASE_URL ?>assets/uploads/profiles/<?= h($photoUrl) ?>"
                 alt="Profile Photo"
                 class="profile-avatar">
        <?php else: ?>
            <div class="profile-avatar-placeholder">👤</div>
        <?php endif; ?>
        <strong><?= h($user['username']) ?></strong>
        <p class="text-muted"><?= h($user['email']) ?></p>
    </div>

    <div class="profile-content">
        <div class="card">
            <h3>Upload New Photo</h3>

            <form method="POST" action="" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Choose Photo:</label>
                    <input type="file" name="photo" accept="image/jpeg,image/png,image/gif,image/webp" required>
                    <small class="text-muted">Max 2MB — JPG, PNG, GIF, WEBP</small>
                </div>

                <div class="form-actions-upload">
                    <button type="submit" class="btn btn-primary">Upload Photo</button>
                    <a href="index.php" class="btn btn-secondary">Cancel</a>
                    <?php if (!empty($photoUrl) && $photoUrl !== 'default.jpg'): ?>
                        <a href="?action=delete" class="btn btn-danger" 
                        data-confirm="Are you sure you want to delete your profile photo?">
                        Delete Photo
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../../templates/footer.php'; ?>