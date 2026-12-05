<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
// Reuse the timezone convention of the Day 6 quiz.
date_default_timezone_set('Asia/Dhaka');

$user = requireRole($pdo, 'teacher');
$teacherId = (int)$user['user_id'];
$attemptId = filter_var($_GET['attempt_id'] ?? $_POST['attempt_id'] ?? null, FILTER_VALIDATE_INT);
if (!$attemptId || $attemptId < 1) {
    http_response_code(400);
    exit('Invalid attempt ID');
}

function teacherAttempt(PDO $pdo, int $attemptId, int $teacherId): ?array
{
    $stmt = $pdo->prepare(
        "SELECT a.attempt_id, a.status AS attempt_status, a.submitted_at,
                u.name AS student_name, u.email AS student_email,
                e.exam_id, e.title AS exam_title, e.passing_marks,
                r.result_status, r.obtained_marks, r.total_marks, r.published_at
         FROM attempts a
         JOIN enrollments en ON en.enrollment_id = a.enrollment_id
         JOIN users u ON u.user_id = en.student_id
         JOIN exams e ON e.exam_id = en.exam_id
         LEFT JOIN results r ON r.attempt_id = a.attempt_id
         WHERE a.attempt_id = ? AND e.created_by = ?"
    );
    $stmt->execute([$attemptId, $teacherId]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

$attempt = teacherAttempt($pdo, $attemptId, $teacherId);
if (!$attempt) {
    http_response_code(404);
    exit('Attempt not found or not authorized');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid request token. Refresh and try again.';
    } else {
        try {
            $answerId = filter_var($_POST['answer_id'] ?? null, FILTER_VALIDATE_INT);
            $rawMarks = $_POST['awarded_marks'] ?? null;
            if (!$answerId || $answerId < 1 || !is_string($rawMarks)
                || !preg_match('/^\d{1,4}(?:\.\d{1,2})?$/D', trim($rawMarks))) {
                throw new RuntimeException('Enter valid marks (up to 2 decimal places).');
            }
            $marks = (float)$rawMarks;
            $pdo->beginTransaction();
            // Serialize grading for the attempt; also guards against grading an active attempt.
            $lock = $pdo->prepare('SELECT status FROM attempts WHERE attempt_id = ? FOR UPDATE');
            $lock->execute([$attemptId]);
            $lockedStatus = $lock->fetchColumn();
            if (!in_array($lockedStatus, ['submitted', 'auto_submitted'], true)) {
                throw new RuntimeException('Only submitted attempts may be graded.');
            }
            // Never trust answer_id from the browser: verify exam ownership and question type.
            $stmt = $pdo->prepare(
                "SELECT ans.answer_id, ans.answer_text, eq.marks AS max_marks
                 FROM answers ans
                 JOIN exam_questions eq ON eq.question_id = ans.question_id
                 JOIN questions q ON q.question_id = eq.question_id
                 JOIN exams e ON e.exam_id = eq.exam_id
                 JOIN enrollments en ON en.exam_id = e.exam_id
                 JOIN attempts a ON a.enrollment_id = en.enrollment_id
                 WHERE a.attempt_id = ? AND ans.attempt_id = a.attempt_id
                   AND ans.answer_id = ? AND e.created_by = ?
                   AND q.question_type = 'short_answer'"
            );
            $stmt->execute([$attemptId, $answerId, $teacherId]);
            $answer = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$answer || trim((string)$answer['answer_text']) === '') {
                throw new RuntimeException('No submitted short answer to grade.');
            }
            if ($marks > (float)$answer['max_marks']) {
                throw new RuntimeException('Awarded marks cannot exceed the question marks.');
            }

            $stmt = $pdo->prepare(
                'UPDATE answers SET awarded_marks = ?, graded_at = ? WHERE answer_id = ? AND attempt_id = ?'
            );
            $stmt->execute([
                number_format($marks, 2, '.', ''),
                date('Y-m-d H:i:s'),
                $answerId,
                $attemptId
            ]);

            // Calculate grade using ALL assigned questions, including unanswered = zero.
            $statsStmt = $pdo->prepare(
                "SELECT COALESCE(SUM(eq.marks),0) AS total_marks,
                        COALESCE(SUM(COALESCE(ans.awarded_marks,0)),0) AS obtained_marks,
                        COALESCE(SUM(CASE
                            WHEN q.question_type = 'short_answer'
                              AND ans.answer_text IS NOT NULL
                              AND TRIM(ans.answer_text) <> ''
                              AND ans.awarded_marks IS NULL
                            THEN 1 ELSE 0 END),0) AS pending_count
                 FROM attempts a
                 JOIN enrollments en ON en.enrollment_id = a.enrollment_id
                 JOIN exams e ON e.exam_id = en.exam_id
                 JOIN exam_questions eq ON eq.exam_id = e.exam_id
                 JOIN questions q ON q.question_id = eq.question_id
                 LEFT JOIN answers ans ON ans.attempt_id = a.attempt_id
                                       AND ans.question_id = eq.question_id
                 WHERE a.attempt_id = ? AND e.created_by = ?"
            );
            $statsStmt->execute([$attemptId, $teacherId]);
            $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
            $pending = (int)$stats['pending_count'] > 0;
            $obtained = (float)$stats['obtained_marks'];
            $total = (float)$stats['total_marks'];
            $status = $pending ? 'pending' : (
                $obtained >= (float)$attempt['passing_marks'] ? 'pass' : 'fail'
            );
            $published = $pending ? null : date('Y-m-d H:i:s');
            $upsert = $pdo->prepare(
                "INSERT INTO results
                   (attempt_id, total_marks, obtained_marks, result_status, published_at)
                 VALUES (?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                   total_marks = VALUES(total_marks),
                   obtained_marks = VALUES(obtained_marks),
                   result_status = VALUES(result_status),
                   published_at = VALUES(published_at)"
            );
            $upsert->execute([
                $attemptId,
                number_format($total, 2, '.', ''),
                number_format($obtained, 2, '.', ''),
                $status,
                $published
            ]);
            $pdo->commit();
            header('Location: grade.php?attempt_id=' . $attemptId . '&saved=1');
            exit;
        } catch (RuntimeException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = $e->getMessage();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log($e->getMessage());
            $error = 'Could not save grading. Please retry.';
        }
    }
}

$attempt = teacherAttempt($pdo, $attemptId, $teacherId);
$stmt = $pdo->prepare(
    "SELECT eq.question_order, eq.marks AS max_marks, q.question_text,
            q.question_type, ans.answer_id, ans.answer_text,
            ans.awarded_marks, ans.graded_at
     FROM exam_questions eq
     JOIN questions q ON q.question_id = eq.question_id
     LEFT JOIN answers ans ON ans.question_id = eq.question_id
                            AND ans.attempt_id = ?
     WHERE eq.exam_id = ?
     ORDER BY eq.question_order"
);
$stmt->execute([$attemptId, (int)$attempt['exam_id']]);
$questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Grade Attempt - Online Exam System</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
.grade-item{padding:20px 0;border-bottom:1px solid #e2e8f0}
.grade-item textarea{width:100%;min-height:100px;padding:12px;border:1px solid #cbd5e1;border-radius:8px;font:inherit;background:#f8fafc}
.grade-item input[type=number]{max-width:160px;padding:10px}
.grade-item form{display:flex;gap:12px;align-items:center;flex-wrap:wrap}
.grade-label{color:#64748b;font-size:14px}
</style>
</head><body><main class="container">
<div class="header"><h1>Manual Grading</h1><a class="btn" href="results.php">Teacher Results</a></div>
<div class="card">
<h2><?= escapeHtml($attempt['exam_title']) ?></h2>
<p><strong>Student:</strong> <?= escapeHtml($attempt['student_name']) ?> (<?= escapeHtml($attempt['student_email']) ?>)</p>
<p><strong>Attempt:</strong> <?= (int)$attemptId ?> | <strong>Status:</strong> <?= escapeHtml($attempt['attempt_status']) ?></p>
<p><strong>Result:</strong> <?= escapeHtml($attempt['result_status'] ?? 'not available') ?>
<?php if ($attempt['result_status'] !== 'pending' && $attempt['result_status'] !== null): ?>
— <?= escapeHtml((string)$attempt['obtained_marks']) ?> / <?= escapeHtml((string)$attempt['total_marks']) ?>
<?php else: ?>— waiting for manual grading<?php endif; ?></p>
<?php if (isset($_GET['saved'])): ?><p class="success">Marks saved. Result recalculated.</p><?php endif; ?>
<?php if ($error !== ''): ?><p class="error"><?= escapeHtml($error) ?></p><?php endif; ?>
</div>
<div class="card" style="margin-top:22px">
<h2>Question-by-question grading</h2>
<?php foreach ($questions as $q): ?>
<section class="grade-item">
<h3>Q<?= (int)$q['question_order'] ?>: <?= nl2br(escapeHtml($q['question_text'])) ?></h3>
<p class="grade-label">Type: <?= escapeHtml($q['question_type']) ?> | Maximum: <?= escapeHtml((string)$q['max_marks']) ?></p>
<?php if ($q['question_type'] === 'short_answer'): ?>
<p><strong>Student answer:</strong></p>
<textarea readonly><?= escapeHtml((string)($q['answer_text'] ?? '')) ?></textarea>
<?php if (trim((string)($q['answer_text'] ?? '')) === ''): ?>
<p class="muted">Not answered — 0 marks.</p>
<?php elseif (!in_array($attempt['attempt_status'], ['submitted', 'auto_submitted'], true)): ?>
<p class="muted">Wait until the attempt is submitted.</p>
<?php else: ?>
<form method="post">
<input type="hidden" name="csrf_token" value="<?= escapeHtml(csrfToken()) ?>">
<input type="hidden" name="attempt_id" value="<?= (int)$attemptId ?>">
<input type="hidden" name="answer_id" value="<?= (int)$q['answer_id'] ?>">
<label>Awarded marks (0 to <?= escapeHtml((string)$q['max_marks']) ?>):
<input type="number" name="awarded_marks" min="0" max="<?= escapeHtml((string)$q['max_marks']) ?>" step="0.01" required value="<?= $q['awarded_marks'] === null ? '' : escapeHtml((string)$q['awarded_marks']) ?>"></label>
<button type="submit"><?= $q['awarded_marks'] === null ? 'Save Grade' : 'Update Grade' ?></button>
</form>
<p class="grade-label"><?= $q['awarded_marks'] === null ? 'Pending teacher review' : 'Graded: ' . escapeHtml((string)$q['awarded_marks']) ?></p>
<?php endif; ?>
<?php else: ?>
<p class="muted">Automatically graded: <?= escapeHtml((string)($q['awarded_marks'] ?? '0')) ?> / <?= escapeHtml((string)$q['max_marks']) ?></p>
<?php endif; ?>
</section>
<?php endforeach; ?>
</div>
</main></body></html>
