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
    exit('Invalid request. Refresh and try again.');
}
$examId = filter_var($_POST['exam_id'] ?? null, FILTER_VALIDATE_INT);
if (!$examId || $examId < 1) {
    http_response_code(400);
    exit('Invalid exam ID');
}

try {
    $pdo->beginTransaction();
    // Lock the enrolled student's row to prevent double-starts in concurrent tabs.
    $stmt = $pdo->prepare(
        "SELECT en.enrollment_id, en.status AS enrollment_status,
                e.status AS exam_status, e.start_time, e.end_time
         FROM enrollments en
         JOIN exams e ON e.exam_id = en.exam_id
         WHERE en.student_id = ? AND en.exam_id = ?
         FOR UPDATE"
    );
    $stmt->execute([(int)$user['user_id'], $examId]);
    $enrollment = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$enrollment || $enrollment['enrollment_status'] !== 'enrolled') {
        throw new RuntimeException('You are not enrolled in this exam.');
    }

    $stmt = $pdo->prepare('SELECT attempt_id FROM attempts WHERE enrollment_id = ?');
    $stmt->execute([(int)$enrollment['enrollment_id']]);
    $attemptId = (int)$stmt->fetchColumn();

    if ($attemptId === 0) {
        $now = examNow();
        if ($enrollment['exam_status'] !== 'published'
            || $now < $enrollment['start_time'] || $now >= $enrollment['end_time']) {
            throw new RuntimeException('This exam is not currently open.');
        }
        $count = $pdo->prepare('SELECT COUNT(*) FROM exam_questions WHERE exam_id = ?');
        $count->execute([$examId]);
        if ((int)$count->fetchColumn() < 1) {
            throw new RuntimeException('There are no assigned questions.');
        }
        $stmt = $pdo->prepare(
            "INSERT INTO attempts (enrollment_id, started_at, status)
             VALUES (?, ?, 'in_progress')"
        );
        $stmt->execute([(int)$enrollment['enrollment_id'], $now]);
        $attemptId = (int)$pdo->lastInsertId();
    }
    $pdo->commit();
    header('Location: take_exam.php?attempt_id=' . $attemptId);
    exit;
} catch (RuntimeException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(400);
    exit(escapeHtml($e->getMessage()) . ' <a href="exams.php">Back to exams</a>');
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log($e->getMessage());
    http_response_code(500);
    exit('Unable to start exam. <a href="exams.php">Back</a>');
}
