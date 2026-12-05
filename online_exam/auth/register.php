
<?php
session_start();

require_once "../config/db.php";

$error = "";
$name = "";
$email = "";

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["name"] ?? "");
    $email = strtolower(trim($_POST["email"] ?? ""));
    $password = $_POST["password"] ?? "";
    $confirm = $_POST["confirm_password"] ?? "";
    $token = $_POST["csrf_token"] ?? "";

    if (!is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)) {
        $error = "Invalid request. Refresh and try again.";

    } elseif (empty($name) || empty($email) || empty($password)) {
        $error = "All fields are required!";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email address!";

    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters!";

    } elseif ($password !== $confirm) {
        $error = "Passwords do not match!";

    } else {
        try {
            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $sql = "INSERT INTO users
                    (name, email, password_hash, role)
                    VALUES (?, ?, ?, 'student')";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                $name,
                $email,
                $hashedPassword
            ]);

            header("Location: register.php?success=1");
            exit;

        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) == 1062) {
                $error = "This email is already registered!";
            } else {
                error_log($e->getMessage());
                $error = "Registration failed. Try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Registration</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }

        .container {
            width: 350px;
            max-width: 90%;
            padding: 30px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px #00000015;
        }

        h2 {
            text-align: center;
            color: #1e293b;
        }

        input {
            width: 100%;
            padding: 12px;
            margin: 8px 0;
            box-sizing: border-box;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
        }

        button {
            width: 100%;
            padding: 12px;
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
        }

        .success { color: green; }
        .error { color: red; }
    </style>
</head>

<body>

<div class="container">

    <h2>Student Registration</h2>

    <?php if (isset($_GET['success'])): ?>
        <p class="success">Registration Successful!</p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p class="error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endif; ?>

    <form method="POST">

        <input type="hidden"
               name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

        <input type="text"
               name="name"
               placeholder="Full Name"
               value="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>"
               required>

        <input type="email"
               name="email"
               placeholder="Email Address"
               value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
               required>

        <input type="password"
               name="password"
               placeholder="Password (minimum 8 characters)"
               minlength="8"
               required>

        <input type="password"
               name="confirm_password"
               placeholder="Confirm Password"
               required>

        <button type="submit">
            Register
        </button>

    </form>

</div>

</body>
</html>
