<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
date_default_timezone_set('Asia/Dhaka');
$user = requireRole($pdo, 'teacher');
$teacherId = (int)$user['user_id'];
$examId = filter_var($_GET['exam_id'] ?? null, FILTER_VALIDATE_INT);
if (!$examId || $examId < 1) {
    http_response_code(400);
    exit('Invalid exam ID');
}

$loadExam = function () use ($pdo, $teacherId, $examId) {
    $stmt = $pdo->prepare(
        'SELECT e.*, s.subject_name FROM exams e
         JOIN subjects s ON e.subject_id = s.subject_id
         WHERE e.exam_id = ? AND e.created_by = ?'
    );
    $stmt->execute([$examId, $teacherId]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
};
$exam = $loadExam();
if (!$exam) {
    http_response_code(404);
    exit('Exam not found or access denied');
}
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid request. Refresh and try again.';
    } else {
        try {
            $pdo->beginTransaction();
            $lock = $pdo->prepare(
                'SELECT exam_id, subject_id, passing_marks, status, start_time
                 FROM exams WHERE exam_id = ? AND created_by = ? FOR UPDATE'
            );
            $lock->execute([$examId, $teacherId]);
            $currentExam = $lock->fetch(PDO::FETCH_ASSOC);
            if (!$currentExam || $currentExam['status'] !== 'draft') {
                throw new RuntimeException('Only your draft exams can be changed.');
            }
            $action = (string)($_POST['action'] ?? '');
            if ($action === 'add') {
                $questionId = filter_var($_POST['question_id'] ?? null, FILTER_VALIDATE_INT);
                $marks = filter_var($_POST['marks'] ?? null, FILTER_VALIDATE_FLOAT);
                if (!$questionId || $questionId < 1 || $marks === false || $marks <= 0 || $marks > 9999.99) {
                    throw new RuntimeException('Choose a question and positive marks.');
                }
                // The question must belong to this teacher and the exam's subject.
                $check = $pdo->prepare(
                    'SELECT q.question_id FROM questions q
                     JOIN topics t ON t.topic_id = q.topic_id
                     WHERE q.question_id = ? AND q.created_by = ? AND t.subject_id = ?'
                );
                $check->execute([$questionId, $teacherId, $currentExam['subject_id']]);
                if (!$check->fetch()) {
                    throw new RuntimeException('Question is not yours or is from another subject.');
                }
                $position = $pdo->prepare(
                    'SELECT COALESCE(MAX(question_order), 0) + 1
                     FROM exam_questions WHERE exam_id = ?'
                );
                $position->execute([$examId]);
                $nextOrder = (int)$position->fetchColumn();
                $stmt = $pdo->prepare(
                    'INSERT INTO exam_questions (exam_id, question_id, marks, question_order)
                     VALUES (?, ?, ?, ?)'
                );
                $stmt->execute([$examId, $questionId, number_format($marks, 2, '.', ''), $nextOrder]);
            } elseif ($action === 'remove') {
                $entryId = filter_var($_POST['exam_question_id'] ?? null, FILTER_VALIDATE_INT);
                if (!$entryId || $entryId < 1) {
                    throw new RuntimeException('Invalid assigned question.');
                }
                $stmt = $pdo->prepare(
                    'DELETE FROM exam_questions WHERE exam_question_id = ? AND exam_id = ?'
                );
                $stmt->execute([$entryId, $examId]);
            } elseif ($action === 'publish') {
                if ($currentExam['start_time'] <= date('Y-m-d H:i:s')) {
                    throw new RuntimeException('Cannot publish: exam start time must still be in the future.');
                }
                $stmt = $pdo->prepare(
                    'SELECT COUNT(*) AS question_count, COALESCE(SUM(marks),0) AS total_marks
                     FROM exam_questions WHERE exam_id = ?'
                );
                $stmt->execute([$examId]);
                $stats = $stmt->fetch(PDO::FETCH_ASSOC);
                if ((int)$stats['question_count'] < 1) {
                    throw new RuntimeException('Add at least one question before publishing.');
                }
                if ((float)$stats['total_marks'] < (float)$currentExam['passing_marks']) {
                    throw new RuntimeException('Passing marks cannot exceed total marks.');
                }
                $stmt = $pdo->prepare("UPDATE exams SET status = 'published' WHERE exam_id = ?");
                $stmt->execute([$examId]);
            } else {
                throw new RuntimeException('Unknown action.');
            }
            $pdo->commit();
            header('Location: assign_questions.php?exam_id=' . $examId . '&done=1');
            exit;
        } catch (RuntimeException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = $e->getMessage();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log($e->getMessage());
            $error = 'Database operation failed. Question may already be assigned.';
        }
    }
}
$exam = $loadExam();
$assignedQuery = $pdo->prepare(
    'SELECT eq.exam_question_id, eq.question_order, eq.marks,
            q.question_text, q.question_type
     FROM exam_questions eq JOIN questions q ON eq.question_id = q.question_id
     WHERE eq.exam_id = ? ORDER BY eq.question_order'
);
$assignedQuery->execute([$examId]);
$assigned = $assignedQuery->fetchAll(PDO::FETCH_ASSOC);
$sum = array_sum(array_map(fn($a) => (float)$a['marks'], $assigned));
$availableQuery = $pdo->prepare(
    'SELECT q.question_id, q.question_text, q.question_type, t.topic_name
     FROM questions q JOIN topics t ON q.topic_id = t.topic_id
     WHERE q.created_by = ? AND t.subject_id = ?
       AND NOT EXISTS (SELECT 1 FROM exam_questions eq
                       WHERE eq.exam_id = ? AND eq.question_id = q.question_id)
     ORDER BY q.question_id DESC'
);
$availableQuery->execute([$teacherId, $exam['subject_id'], $examId]);
$available = $availableQuery->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Assign Questions</title><link rel="stylesheet" href="../assets/css/style.css">
<style>label{display:block;margin:10px 0;font-weight:600}select{width:100%;padding:12px;border:1px solid #cbd5e1;border-radius:8px}.entry{padding:15px 0;border-bottom:1px solid #e2e8f0}.note{color:#64748b} .btn-danger{margin-top:8px}</style>
</head><body><div class="container"><div class="header"><h1><?= escapeHtml($exam['title']) ?> — <?= escapeHtml(ucfirst($exam['status'])) ?></h1>
<a class="btn" href="exams.php">All Exams</a></div>
<div class="card"><p><strong>Subject:</strong> <?= escapeHtml($exam['subject_name']) ?></p>
<p><strong>Scheduled:</strong> <?= escapeHtml($exam['start_time']) ?> to <?= escapeHtml($exam['end_time']) ?></p>
<p><strong>Duration:</strong> <?= (int)$exam['duration_minutes'] ?> minutes | <strong>Passing:</strong> <?= escapeHtml((string)$exam['passing_marks']) ?></p>
<p><strong>Assigned:</strong> <?= count($assigned) ?> question(s) | <strong>Total marks:</strong> <?= number_format($sum, 2) ?></p>
<?php if (isset($_GET['created'])): ?><p class="success">Draft exam created. Now assign questions.</p><?php endif; ?>
<?php if (isset($_GET['done'])): ?><p class="success">Change saved successfully.</p><?php endif; ?>
<?php if ($error): ?><p class="error"><?= escapeHtml($error) ?></p><?php endif; ?>
</div>
<?php if ($exam['status'] === 'draft'): ?>
<div class="card" style="margin-top:20px"><h2>Add Question from Question Bank</h2>
<?php if (!$available): ?><p class="note">No available questions. Create some in the Question Bank first.</p>
<a class="btn" href="questions.php">Open Question Bank</a>
<?php else: ?><form method="post">
<input type="hidden" name="csrf_token" value="<?= escapeHtml(csrfToken()) ?>"><input type="hidden" name="action" value="add">
<label>Choose question</label><select name="question_id" required>
<?php foreach ($available as $q): ?><option value="<?= (int)$q['question_id'] ?>"><?= escapeHtml('[' . $q['topic_name'] . '] ' . $q['question_text'] . ' (' . $q['question_type'] . ')') ?></option><?php endforeach; ?></select>
<label>Marks for this question</label><input type="number" name="marks" min="0.01" max="9999.99" step="0.01" value="1" required>
<button type="submit">Assign Question</button></form><?php endif; ?></div>
<?php endif; ?>
<div class="card" style="margin-top:20px"><h2>Assigned Questions</h2>
<?php if (!$assigned): ?><p class="note">No questions assigned yet.</p><?php endif; ?>
<?php foreach ($assigned as $q): ?><div class="entry"><strong><?= (int)$q['question_order'] ?>. <?= escapeHtml($q['question_text']) ?></strong>
<p class="note"><?= escapeHtml(strtoupper($q['question_type'])) ?> | Marks: <?= escapeHtml((string)$q['marks']) ?></p>
<?php if ($exam['status'] === 'draft'): ?><form method="post" onsubmit="return confirm('Remove this question from the exam?')">
<input type="hidden" name="csrf_token" value="<?= escapeHtml(csrfToken()) ?>">
<input type="hidden" name="action" value="remove"><input type="hidden" name="exam_question_id" value="<?= (int)$q['exam_question_id'] ?>">
<button class="btn-danger" type="submit">Remove</button></form><?php endif; ?></div><?php endforeach; ?>
</div>
<?php if ($exam['status'] === 'draft'): ?><div class="card" style="margin-top:20px"><h2>Publish Exam</h2>
<p class="note">Publishing makes the exam available for student enrollment. You cannot change assigned questions afterward.</p>
<form method="post" onsubmit="return confirm('Publish this exam for students?')">
<input type="hidden" name="csrf_token" value="<?= escapeHtml(csrfToken()) ?>"><input type="hidden" name="action" value="publish">
<button type="submit">Publish Exam</button></form></div><?php else: ?>
<p class="success">Exam is published. Students can enroll before its start time.</p><?php endif; ?>
</div></body></html>
