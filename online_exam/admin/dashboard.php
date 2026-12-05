
<?php

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/auth.php";

$user = requireRole($pdo, 'admin');

$totalUsers = (int)$pdo
    ->query("SELECT COUNT(*) FROM users")
    ->fetchColumn();

$totalExams = (int)$pdo
    ->query("SELECT COUNT(*) FROM exams")
    ->fetchColumn();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet"
          href="../assets/css/style.css">
</head>
<body>

<div class="container">

    <div class="header">
        <h1>Admin Dashboard</h1>

        <form method="POST"
              action="../auth/logout.php">

            <input type="hidden" name="csrf_token"
                   value="<?= escapeHtml(csrfToken()) ?>">

            <button class="btn-danger" type="submit">
                Logout
            </button>
        </form>
    </div>

    <div class="card">
        <h2>Welcome, <?= escapeHtml($user['name']) ?>!</h2>
        <p>Role: Administrator</p>
        <p>Email: <?= escapeHtml($user['email']) ?></p>
    </div>

    <div class="grid">
        <div class="card">
            <h3>Total Users</h3>
            <div class="metric"><?= $totalUsers ?></div>
        </div>

        <div class="card">
            <h3>Total Exams</h3>
            <div class="metric"><?= $totalExams ?></div>
        </div>

        <div class="card">
            <h3>User Management</h3>
            <p class="muted">
                Manage Users feature coming next.
            </p>
        </div>
    </div>

</div>

</body>
</html>
