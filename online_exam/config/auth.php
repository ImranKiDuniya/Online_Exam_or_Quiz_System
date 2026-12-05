
<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS'])
            && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}

function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validCsrf($token): bool {
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function dashboardUrl(string $role): string {
    return match ($role) {
        'admin' => '/online_exam/admin/dashboard.php',
        'teacher' => '/online_exam/teacher/dashboard.php',
        'student' => '/online_exam/student/dashboard.php',
        default => '/online_exam/auth/login.php'
    };
}

function loggedInUser(PDO $pdo): ?array {
    $id = filter_var(
        $_SESSION['user_id'] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!$id) {
        return null;
    }

    $stmt = $pdo->prepare(
        "SELECT user_id, name, email, role
         FROM users WHERE user_id = ? LIMIT 1"
    );
    $stmt->execute([$id]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        unset($_SESSION['user_id']);
        return null;
    }

    return $user;
}

function requireRole(PDO $pdo, string $role): array {
    $user = loggedInUser($pdo);

    if (!$user) {
        header("Location: /online_exam/auth/login.php");
        exit;
    }

    if ($user['role'] !== $role) {
        http_response_code(403);
        exit("403 - Access Denied");
    }

    return $user;
}

function escapeHtml(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
