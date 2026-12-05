<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/quiz_lib.php';
$user = requireRole($pdo, 'student');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function jsonReply(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonReply(405, ['ok' => false, 'message' => 'POST required']);
}
if (!validCsrf($_POST['csrf_token'] ?? null)) {
    jsonReply(403, ['ok' => false, 'message' => 'Invalid session token']);
}
$attemptId = filter_var($_POST['attempt_id'] ?? null, FILTER_VALIDATE_INT);
$questionId = filter_var($_POST['question_id'] ?? null, FILTER_VALIDATE_INT);
$answerValue = $_POST['answer'] ?? null;
if (!$attemptId || !$questionId || !is_string($answerValue)) {
    jsonReply(400, ['ok' => false, 'message' => 'Invalid answer request']);
}

try {
    $pdo->beginTransaction();
    $attempt = loadStudentAttempt($pdo, $attemptId, (int)$user['user_id'], true);
    if (!$attempt) {
        throw new RuntimeException('Attempt not found.');
    }
    if ($attempt['attempt_status'] !== 'in_progress') {
        throw new RuntimeException('Exam is already submitted.');
    }
    if (time() >= attemptDeadline($attempt)) {
        finishExamAttempt($pdo, $attempt, true);
        $pdo->commit();
        jsonReply(409, ['ok' => false, 'expired' => true, 'message' => 'Time is up']);
    }
    saveExamAnswer($pdo, $attempt, $questionId, $answerValue);
    $pdo->commit();
    jsonReply(200, ['ok' => true, 'message' => 'Answer saved']);
} catch (RuntimeException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    jsonReply(400, ['ok' => false, 'message' => $e->getMessage()]);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log($e->getMessage());
    jsonReply(500, ['ok' => false, 'message' => 'Unable to save answer']);
}
