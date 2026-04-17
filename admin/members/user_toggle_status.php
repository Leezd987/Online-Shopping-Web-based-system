<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

requireAdmin();

$id = get('id', 0);
$backTab = get('tab', 'member');

if ($id <= 0) {
    header("Location: index.php?tab=" . h($backTab) . "&error= Invalid user ID");
    exit();
}

// cannot ban own account
if ($id == $_SESSION['user_id']) {
    header("Location: index.php?tab=" . h($backTab) . "&error=You cannot block your own account");
    exit();
}

// get current status
$stmt = $pdo->prepare("SELECT status FROM user WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    header("Location: index.php?tab=" . h($backTab) . "&error=User not found");
    exit();
}

// swich status
$newStatus = ($user['status'] == 'active') ? 'inactive' : 'active';
$actionText = ($newStatus == 'inactive') ? 'blocked' : 'unblocked';
$stmt = $pdo->prepare("UPDATE user SET status = ? WHERE id = ?");
$stmt->execute([$newStatus, $id]);

header("Location: index.php?tab=" . h($backTab) . "&message=User " . $actionText . " successfully");
exit();

?>