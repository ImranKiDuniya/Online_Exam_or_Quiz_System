<?php
// Replaces only student/exams.php from Day 5; adds Start/Resume exam actions.
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/quiz_lib.php';
$user = requireRole($pdo, 'student');
$studentId = (int)$user['user_id'];
$error = '';

// Enrollment is only allowed before the exam starts.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $examId = filter_var($_POST['exam_id'] ?? null, FILTER_VALIDATE_INT);
    if (!validCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid request. Refresh the page.';
    } elseif (!$examId || $examId < 1) {
        $error = 'Invalid exam.';
    } else {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                'SELECT exam_id, status, start_time FROM exams WHERE exam_id = ? FOR UPDATE'
            );
            $stmt->execute([$examId]);
            $exam = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$exam || $exam['status'] !== 'published' || $exam['start_time'] <= examNow()) {
                throw new RuntimeException('Exam is not open for enrollment.');
            }
            // Never reset an enrollment with an existing attempt.
            $stmt = $pdo->prepare(
                'SELECT en.enrollment_id, a.attempt_id
                 FROM enrollments en
                 LEFT JOIN attempts a ON a.enrollment_id = en.enrollment_id
                 WHERE en.exam_id = ? AND en.student_id = ?'
            );
            $stmt->execute([$examId, $studentId]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($existing && $existing['attempt_id'] !== null) {
                throw new RuntimeException('This exam already has an attempt.');
            }
            $stmt = $pdo->prepare(
                "INSERT INTO enrollments (student_id, exam_id, status)
                 VALUES (?, ?, 'enrolled')
                 ON DUPLICATE KEY UPDATE status = 'enrolled'"
            );
            $stmt->execute([$studentId, $examId]);
            $pdo->commit();
            header('Location: exams.php?enrolled=1');
            exit;
        } catch (RuntimeException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = $e->getMessage();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log($e->getMessage());
            $error = 'Enrollment failed. Try again.';
        }
    }
}
$stmt = $pdo->prepare(
    "SELECT e.exam_id, e.title, e.start_time, e.end_time,
            e.duration_minutes, e.passing_marks, s.subject_name,
            (SELECT COUNT(*) FROM exam_questions eq WHERE eq.exam_id = e.exam_id) AS question_count,
            (SELECT COALESCE(SUM(eq.marks), 0) FROM exam_questions eq WHERE eq.exam_id = e.exam_id) AS total_marks,
            en.status AS enrollment_status,
            a.attempt_id, a.status AS attempt_status
     FROM exams e
     JOIN subjects s ON s.subject_id = e.subject_id
     LEFT JOIN enrollments en ON en.exam_id = e.exam_id AND en.student_id = ?
     LEFT JOIN attempts a ON a.enrollment_id = en.enrollment_id
     WHERE e.status = 'published'
     ORDER BY e.start_time, e.exam_id"
);
$stmt->execute([$studentId]);
$exams = $stmt->fetchAll(PDO::FETCH_ASSOC);
$now = examNow();
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Available Exams</title><link rel="stylesheet" href="../assets/css/style.css">
<style>.exam{padding:18px 0;border-bottom:1px solid #e2e8f0}.note{color:#64748b}.exam form{margin:10px 0}</style>
</head><body><div class="container"><div class="header"><h1>Available DBMS Exams</h1>
<a href="dashboard.php" class="btn">Student Dashboard</a></div>
<div class="card"><p class="note">All exam times use Bangladesh local time (Asia/Dhaka). You must enroll before the exam starts. Start Exam is available only during the scheduled window.</p>
<?php if (isset($_GET['enrolled'])): ?><p class="success">Enrollment successful!</p><?php endif; ?>
<?php if ($error): ?><p class="error"><?= escapeHtml($error) ?></p><?php endif; ?>
<?php if (!$exams): ?><p>No published exams yet. Ask your teacher to publish an exam.</p><?php endif; ?>
<?php foreach ($exams as $e): ?>
<div class="exam"><h2><?= escapeHtml($e['title']) ?></h2>
<p><strong>Subject:</strong> <?= escapeHtml($e['subject_name']) ?> | <strong>Questions:</strong> <?= (int)$e['question_count'] ?> | <strong>Marks:</strong> <?= escapeHtml((string)$e['total_marks']) ?></p>
<p class="note">Starts: <?= escapeHtml($e['start_time']) ?> | Ends: <?= escapeHtml($e['end_time']) ?> | Duration: <?= (int)$e['duration_minutes'] ?> minutes</p>
<?php if ($e['enrollment_status'] === 'enrolled'): ?>
    <?php if ($e['attempt_id'] !== null): ?>
        <p class="success">Enrolled • Attempt <?= escapeHtml($e['attempt_status']) ?></p>
        <a class="btn" href="take_exam.php?attempt_id=<?= (int)$e['attempt_id'] ?>">
        <?= $e['attempt_status'] === 'in_progress' ? 'Resume Exam' : 'View Submission' ?>
        </a>
    <?php elseif ($now < $e['start_time']): ?>
        <p class="success">Enrolled ✓ — Exam has not started yet.</p>
    <?php elseif ($now >= $e['end_time']): ?>
        <p class="note">Exam window ended; no attempt was started.</p>
    <?php else: ?>
        <p class="success">Enrolled ✓ — Exam is open now.</p>
        <form method="POST" action="start_exam.php">
        <input type="hidden" name="csrf_token" value="<?= escapeHtml(csrfToken()) ?>">
        <input type="hidden" name="exam_id" value="<?= (int)$e['exam_id'] ?>">
        <button type="submit">Start Exam</button></form>
    <?php endif; ?>
<?php elseif ($now >= $e['start_time']): ?>
    <p class="note">Enrollment closed (start time has passed).</p>
<?php else: ?>
    <form method="POST">
    <input type="hidden" name="csrf_token" value="<?= escapeHtml(csrfToken()) ?>">
    <input type="hidden" name="exam_id" value="<?= (int)$e['exam_id'] ?>">
    <button type="submit">Enroll in <?= escapeHtml($e['title']) ?></button></form>
<?php endif; ?>
</div>
<?php endforeach; ?></div></div></body></html>
