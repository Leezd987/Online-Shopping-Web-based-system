<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

requireAdmin();

$id = get('id', 0);
$backTab = get('tab', 'member');

if ($id <= 0) {
    header("Location: index.php?tab=" . h($backTab) . "&error=Invalid user ID");
    exit();
}

// cannot change own account role
if ($id == $_SESSION['user_id']) {
    header("Location: index.php?tab=" . h($backTab) . "&error=You cannot change your own role");
    exit();
}

// get current role
$stmt = $pdo->prepare("SELECT role FROM user WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    header("Location: index.php?tab=" . h($backTab) . "&error=User not found");
    exit();
}

// change role
$newRole = ($user['role'] == 'member') ? 'admin' : 'member';
$actionText = ($newRole == 'admin') ? 'promoted to Admin' : 'demoted to Member';

$stmt = $pdo->prepare("UPDATE user SET role = ? WHERE id = ?");
$stmt->execute([$newRole, $id]);

header("Location: index.php?tab=" . h($backTab) . "&message=User " . $actionText . " successfully");
exit();
?>