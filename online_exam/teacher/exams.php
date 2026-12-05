<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
date_default_timezone_set('Asia/Dhaka');
$user = requireRole($pdo, 'teacher');
$teacherId = (int)$user['user_id'];
$error = '';
$subjects = $pdo->query("SELECT subject_id, subject_name FROM subjects ORDER BY subject_name")
    ->fetchAll(PDO::FETCH_ASSOC);
$subjectIds = array_map(fn($s) => (int)$s['subject_id'], $subjects);

$titles = [
    'DBMS CT-1',
    'DBMS CT-2',
    'DBMS CT-3',
    'CAO CT-1',
    'CAO CT-2',
    'Signal CT-1',
    'Signal CT-2',
    'DC CT-1',
    'DC CT-2',
    'DEPT CT-1',
    'DEPT CT-2',
    'STAT CT-1',
    'STAT CT-2'
];


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'] ?? '';
    $subjectId = filter_var($_POST['subject_id'] ?? null, FILTER_VALIDATE_INT);
    $duration = filter_var($_POST['duration_minutes'] ?? null, FILTER_VALIDATE_INT);
    $passing = filter_var($_POST['passing_marks'] ?? null, FILTER_VALIDATE_FLOAT);
    $description = trim((string)($_POST['description'] ?? ''));
    $startInput = (string)($_POST['start_time'] ?? '');
    $endInput = (string)($_POST['end_time'] ?? '');
    $start = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $startInput);
    $end = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $endInput);

    if (!validCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid form request. Refresh the page.';
    } elseif (!in_array($title, $titles, true) ||
              !in_array((int)$subjectId, $subjectIds, true)) {
        $error = 'Select a valid exam title and subject.';
    } elseif ($duration === false || $duration < 1 || $duration > 240) {
        $error = 'Duration must be between 1 and 240 minutes.';
    } elseif ($passing === false || $passing < 0 || $passing > 9999.99) {
        $error = 'Enter a valid passing mark.';
    } elseif (!$start || !$end || $start->format('Y-m-d\TH:i') !== $startInput ||
              $end->format('Y-m-d\TH:i') !== $endInput) {
        $error = 'Select valid exam dates and times.';
    } elseif ($start <= new DateTimeImmutable('now')) {
        $error = 'Exam start time must be in the future.';
    } elseif ($end->getTimestamp() - $start->getTimestamp() < $duration * 60) {
        $error = 'Exam window must be at least as long as the duration.';
    } elseif (strlen($description) > 2000) {
        $error = 'Description is too long.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM exams WHERE created_by = ? AND subject_id = ? AND title = ?'
        );
        $stmt->execute([$teacherId, $subjectId, $title]);
        if ((int)$stmt->fetchColumn() > 0) {
            $error = 'You have already created this CT for this subject.';
        } else {
            try {
                $stmt = $pdo->prepare(
                    "INSERT INTO exams
                     (subject_id, created_by, title, description,
                      duration_minutes, passing_marks, start_time, end_time, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'draft')"
                );
                $stmt->execute([
                    $subjectId, $teacherId, $title, $description, $duration,
                    number_format($passing, 2, '.', ''),
                    $start->format('Y-m-d H:i:s'),
                    $end->format('Y-m-d H:i:s')
                ]);
                $newId = (int)$pdo->lastInsertId();
                header('Location: assign_questions.php?exam_id=' . $newId . '&created=1');
                exit;
            } catch (PDOException $e) {
                error_log($e->getMessage());
                $error = 'Unable to create exam. Check the database connection.';
            }
        }
    }
}

$stmt = $pdo->prepare(
    'SELECT e.exam_id, e.title, e.status, e.duration_minutes,
            e.passing_marks, e.start_time, e.end_time, s.subject_name,
            (SELECT COUNT(*) FROM exam_questions eq WHERE eq.exam_id = e.exam_id) AS question_count,
            (SELECT COALESCE(SUM(eq.marks), 0) FROM exam_questions eq WHERE eq.exam_id = e.exam_id) AS total_marks
     FROM exams e JOIN subjects s ON s.subject_id = e.subject_id
     WHERE e.created_by = ? ORDER BY e.exam_id DESC'
);
$stmt->execute([$teacherId]);
$exams = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Manage Exams</title><link rel="stylesheet" href="../assets/css/style.css">
<style>label{display:block;margin-top:12px;font-weight:600}select,textarea{width:100%;padding:12px;margin:8px 0;border:1px solid #cbd5e1;border-radius:8px} .exam{border-bottom:1px solid #ddd;padding:18px 0}.note{color:#64748b;font-size:14px}</style>
</head><body><div class="container">
<div class="header"><h1>DBMS CT Exam Management</h1><a class="btn" href="dashboard.php">Teacher Dashboard</a></div>
<div class="card"><h2>Create an Exam</h2><p class="note">Bangladesh local time (Asia/Dhaka). Exams start as drafts; add questions before publishing.</p>
<?php if ($error): ?><p class="error"><?= escapeHtml($error) ?></p><?php endif; ?>
<?php if (!$subjects): ?><p class="error">No subjects available. Add the DBMS subject in phpMyAdmin first.</p><?php endif; ?>
<form method="post">
<input type="hidden" name="csrf_token" value="<?= escapeHtml(csrfToken()) ?>">
<label>Exam title</label><select name="title" required>
<?php foreach ($titles as $title): ?><option value="<?= escapeHtml($title) ?>" <?= ($_POST['title'] ?? '') === $title ? 'selected' : '' ?>><?= escapeHtml($title) ?></option><?php endforeach; ?></select>
<label>Subject</label><select name="subject_id" required>
<?php foreach ($subjects as $subject): ?><option value="<?= (int)$subject['subject_id'] ?>" <?= (string)($_POST['subject_id'] ?? '') === (string)$subject['subject_id'] ? 'selected' : '' ?>><?= escapeHtml($subject['subject_name']) ?></option><?php endforeach; ?></select>
<label>Description (optional)</label><textarea name="description" rows="2"><?= escapeHtml((string)($_POST['description'] ?? '')) ?></textarea>
<label>Duration in minutes</label><input type="number" min="1" max="240" name="duration_minutes" value="<?= escapeHtml((string)($_POST['duration_minutes'] ?? '20')) ?>" required>
<label>Passing marks</label><input type="number" min="0" max="9999.99" step="0.01" name="passing_marks" value="<?= escapeHtml((string)($_POST['passing_marks'] ?? '5')) ?>" required>
<label>Start time</label><input type="datetime-local" name="start_time" value="<?= escapeHtml((string)($_POST['start_time'] ?? '')) ?>" required>
<label>End time</label><input type="datetime-local" name="end_time" value="<?= escapeHtml((string)($_POST['end_time'] ?? '')) ?>" required>
<button type="submit">Create Draft Exam</button></form></div>
<div class="card" style="margin-top:20px"><h2>My Exams (<?= count($exams) ?>)</h2>
<?php if (!$exams): ?><p class="note">No exams created yet.</p><?php endif; ?>
<?php foreach ($exams as $exam): ?><div class="exam"><h3><?= escapeHtml($exam['title']) ?> — <?= escapeHtml($exam['status']) ?></h3>
<p><?= escapeHtml($exam['subject_name']) ?> | Questions: <?= (int)$exam['question_count'] ?> | Total marks: <?= escapeHtml((string)$exam['total_marks']) ?> | Passing: <?= escapeHtml((string)$exam['passing_marks']) ?></p>
<p class="note">Starts <?= escapeHtml($exam['start_time']) ?>; ends <?= escapeHtml($exam['end_time']) ?>; duration <?= (int)$exam['duration_minutes'] ?> minutes</p>
<a class="btn" href="assign_questions.php?exam_id=<?= (int)$exam['exam_id'] ?>">Manage Questions / Publish</a></div><?php endforeach; ?>
</div></div></body></html>
