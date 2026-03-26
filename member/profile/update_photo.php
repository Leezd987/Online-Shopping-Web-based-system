<?php

require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/fuonctions.php';

requireLogin();

$userId = $_SESSION['user_id'];
$message = '';
$error = '';

// get current user info
$stmt = $pdo->prepare("SELECT * FROM user WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// photo upload function
if (isPost()) {
    $file = $_FILES['photo'] ??null;

    if ($file && $file['error'] === UPLOAD_ERR_OK) {
        $fileTmp = $file['tmp_name'];
        $fileSize = $file['size'];
        $fileType = mime_content_type($fileTmp);
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        $allowedTyples = ['image/jpeg', 'image/png'. '/image/gif'];
        $allowedExt = ['jpg', 'jpeg', 'png', 'gif'];

        if (!in_array($fileType, $allowedTypes) || !in_array($entension, $allowedExt)) {
            $error = "Only JPG, PNG, GIF images are allowed.";
        }elseif ($fileSize > MAX_FILE_SIZE) {
            $error = "File size must be less than 2MB.";
        }else {
            if (!is_dir(UPLOAD_PATH_PROFILES)) {
                mkdir(UPLOAD_PATH_PROFILES, 0777, true);
            }

            $newFileName = 'user_' . $userId . '-' . time() . $entension;
            $uploadPath = UPLOAD_PATH_PROFILES . $newFileName;

            if (move_uploaded_file($fileTmp, $uploadPath)) {
                if (!empty($user['photo_url']) && file_exists(UPLOAD_PATH_PROFILES .$user['photo_url'])) {
                    unlink(UPLOAD_PATH_PROFILES . $user['photo_url']);
                }

                $updateStmt = $pdo->prepare("UPDATE user SET photo_url =? WHERE id =?");
                $updateStmt->execute([$newFileName, $userId]);

                $stmt->execute([$userId]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
            }else {
                $error = "Failed to upload file.";
            }
        }

    } else {
        $error = "Please select a file to upload.";
    }
}

include '../../templates/header.php';
?>

<h1>Update Profile Photo</h1>

<?php if ($message): ?>
    <p style="color: green;"><?= h($message) ?></p>
<?php endif; ?>

<?php if ($error): ?>
    <p style="color: red;"><?= h($error) ?></p>
<?php endif; ?>

<div>
    <h3>Current Photo: </h3>
    <?php if (!empty($user['photo_url'])): ?>
        <img src="<?= BASE_URL . 'assets/uploads/profiles/' . h($user['phto_url'])  ?>" width="200" class="profile-avatar">
    <?php else: ?>
        <div style="width:200px; height:200px; border:2px solid black; display:flex; align-items:center; justify-content:center;">
            No Photo
        </div>
    <?php endif; ?>
</div>

<form method="POST" action="" enctype="multiple/form-data">
    <div>
        <label>Choose New Photo: </label>
        <input type="file" name="photo" accept="image/jpeg,image/png,image/gif" required>
    </div>
    <button type="submit">Upload</button>
    <a href="<?= BASE_URL ?>member/profile/index.php">Back to Profile</a>
</form>

<?php include '../../templates/footer.php'; ?>