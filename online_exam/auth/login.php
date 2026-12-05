
<?php

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/auth.php";

$error = "";
$email = "";

$currentUser = loggedInUser($pdo);

if ($currentUser) {
    header("Location: " . dashboardUrl($currentUser['role']));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if (!validCsrf($_POST['csrf_token'] ?? null)) {
        $error = "Invalid request. Refresh and try again.";

    } elseif (
        !filter_var($email, FILTER_VALIDATE_EMAIL)
        || $password === ''
    ) {
        $error = "Enter a valid email and password.";

    } else {

        $stmt = $pdo->prepare(
            "SELECT user_id, email, password_hash, role
             FROM users
             WHERE email = ?
             LIMIT 1"
        );

        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (
            $user &&
            password_verify($password, $user['password_hash'])
        ) {
            session_regenerate_id(true);

            $_SESSION = [
                'user_id' => (int)$user['user_id']
            ];

            header("Location: " . dashboardUrl($user['role']));
            exit;

        } else {
            $error = "Invalid email or password.";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Login - Online Exam System</title>

    <link rel="stylesheet"
          href="../assets/css/style.css">
</head>

<body>

<div class="container">
    <div class="card auth-card">

        <h2 class="center">Online Exam System</h2>
        <p class="muted center">Login to your account</p>

        <?php if (isset($_GET['logged_out'])): ?>
            <p class="success">
                Logged out successfully.
            </p>
        <?php endif; ?>

        <?php if ($error): ?>
            <p class="error">
                <?= escapeHtml($error) ?>
            </p>
        <?php endif; ?>

        <form method="POST">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= escapeHtml(csrfToken()) ?>">

            <input type="email"
                   name="email"
                   placeholder="Email Address"
                   value="<?= escapeHtml($email) ?>"
                   required>

            <input type="password"
                   name="password"
                   placeholder="Password"
                   required>

            <button type="submit" class="btn-full">
                Login
            </button>

        </form>

        <p class="center">
            Don't have an account?
            <a href="register.php">Register</a>
        </p>

    </div>
</div>

</body>
</html>
