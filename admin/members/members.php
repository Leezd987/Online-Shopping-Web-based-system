<?php

require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

authAdmin();

$activeTab = get ('tab', 'member');
$search = get('search', '');

// get the number of members
$stmt = $pdo->query("SELECT COUNT(*) FROM user WHERE role = 'member'");
$memberCount = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM user WHERE role = 'admin'");
$adminCount = $stmt->fetchColumn();
?>

<!DOCTYPE html>
<html>
    <head>
        <title>Member Management</title>
        <link rel="stylesheet" href="../assets/css/style.css">
    </head>
</html>
<body>
    <h1>Member Management</h1>

    <p>Member Count: <?=  $memberCount  ?></p>
    <p>Admin Count: <?=  $AdminCount ?></p>
    <p>Active Tab: <?=  $activeTav ?></p>
    <p>Search: <?= $search ?></p>
</body>