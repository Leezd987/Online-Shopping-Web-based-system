<?php
// member/profile/index.php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/html_helpers.php';
requireMember();
 
$stmt = $pdo->prepare("SELECT * FROM user WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();
 
include '../../templates/header.php';
?>
 
<h1 class="page-title">My Profile</h1>
 
<?php showFlash('success'); showFlash('error'); ?>
 
<div class="profile-layout">
 
    <div class="profile-sidebar card">
        <?php
        $photoUrl = $user['photo_url'] ?? '';
        if (!empty($photoUrl) && $photoUrl !== 'default.jpg'):
        ?>
            <img src="<?php echo BASE_URL; ?>assets/uploads/profiles/<?php echo htmlspecialchars($photoUrl); ?>"
                 alt="Profile Photo"
                 class="profile-avatar">
        <?php else: ?>
            <div class="profile-avatar-placeholder">&#128100;</div>
        <?php endif; ?>
        <strong style="display:block; margin-bottom:4px;">
            <?php echo htmlspecialchars($user['username']); ?>
        </strong>
        <p class="text-muted"><?php echo htmlspecialchars($user['email']); ?></p>
        <p class="text-muted" style="margin-top:6px;">
            Joined <?php echo date('M Y', strtotime($user['created_at'])); ?>
        </p>
    </div>
 
    <div style="flex:1;">
        <div class="card">
            <h3>Account Information</h3>
            <table class="data-table">
                <tbody>
                    <tr>
                        <td style="width:160px;"><strong>Username</strong></td>
                        <td><?php echo htmlspecialchars($user['username']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Full Name</strong></td>
                        <td><?php echo htmlspecialchars(!empty($user['full_name']) ? $user['full_name'] : '—'); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Email</strong></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Phone</strong></td>
                        <td><?php echo htmlspecialchars(!empty($user['phone']) ? $user['phone'] : '—'); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Address</strong></td>
                        <td><?php echo nl2br(htmlspecialchars(!empty($user['address']) ? $user['address'] : '—')); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Role</strong></td>
                        <td><?php echo ucfirst($user['role']); ?></td>
                    </tr>
                </tbody>
            </table>
            <div class="mt-16">
                <a href="edit.php" class="btn btn-primary">Edit Profile</a>
            </div>
        </div>
    </div>
 
</div>
 
<?php include '../../templates/footer.php'; ?>
