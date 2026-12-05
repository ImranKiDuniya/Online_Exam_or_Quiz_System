<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/quiz_lib.php';
$user = requireRole($pdo, 'student');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}
if (!validCsrf($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Invalid form token');
}
$attemptId = filter_var($_POST['attempt_id'] ?? null, FILTER_VALIDATE_INT);
if (!$attemptId || $attemptId < 1) {
    http_response_code(400);
    exit('Invalid attempt ID');
}
$answers = $_POST['answers'] ?? [];
if (!is_array($answers) || count($answers) > 500) {
    http_response_code(400);
    exit('Invalid answer list');
}

try {
    $pdo->beginTransaction();
    $attempt = loadStudentAttempt($pdo, $attemptId, (int)$user['user_id'], true);
    if (!$attempt) {
        throw new RuntimeException('Attempt not found');
    }
    if ($attempt['attempt_status'] === 'in_progress') {
        $expired = time() >= attemptDeadline($attempt);
        if (!$expired) {
            // Final form submission works even when JavaScript auto-save is disabled.
            foreach ($answers as $questionId => $value) {
                if (!ctype_digit((string)$questionId) || (int)$questionId < 1) {
                    throw new RuntimeException('Invalid question number');
                }
                if (!is_string($value)) {
                    throw new RuntimeException('Invalid answer value');
                }
                saveExamAnswer($pdo, $attempt, (int)$questionId, $value);
            }
        }
        // After expiry, only answers that were already saved are graded.
        finishExamAttempt($pdo, $attempt, $expired);
    }
    $pdo->commit();
    header('Location: take_exam.php?attempt_id=' . $attemptId);
    exit;
} catch (RuntimeException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(400);
    exit(escapeHtml($e->getMessage()) . ' <a href="take_exam.php?attempt_id=' . $attemptId . '">Back to exam</a>');
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log($e->getMessage());
    http_response_code(500);
    exit('Submission failed. Please retry before the deadline.');
}
