<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
date_default_timezone_set('Asia/Dhaka');
$user = requireRole($pdo, 'teacher');
$teacherId = (int)$user['user_id'];

// Exam-level statistics (published results only contribute to average).
$stmt = $pdo->prepare(
    "SELECT e.exam_id, e.title, e.status,
            COUNT(a.attempt_id) AS total_attempts,
            COALESCE(SUM(CASE WHEN a.status IN ('submitted','auto_submitted')
                              THEN 1 ELSE 0 END), 0) AS submitted_attempts,
            COALESCE(SUM(CASE WHEN r.result_status = 'pending'
                              THEN 1 ELSE 0 END), 0) AS pending_results,
            ROUND(AVG(CASE WHEN r.result_status IN ('pass','fail')
                           THEN r.obtained_marks END), 2) AS average_score
     FROM exams e
     LEFT JOIN enrollments en ON en.exam_id = e.exam_id
     LEFT JOIN attempts a ON a.enrollment_id = en.enrollment_id
     LEFT JOIN results r ON r.attempt_id = a.attempt_id
     WHERE e.created_by = ?
     GROUP BY e.exam_id, e.title, e.status
     ORDER BY e.exam_id DESC"
);
$stmt->execute([$teacherId]);
$exams = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare(
    "SELECT a.attempt_id, a.status AS attempt_status, a.submitted_at,
            u.name AS student_name, e.title AS exam_title,
            r.result_status, r.obtained_marks, r.total_marks,
            (SELECT COUNT(*)
             FROM answers ans
             JOIN questions q ON q.question_id = ans.question_id
             WHERE ans.attempt_id = a.attempt_id
               AND q.question_type = 'short_answer'
               AND ans.answer_text IS NOT NULL
               AND TRIM(ans.answer_text) <> ''
               AND ans.awarded_marks IS NULL) AS ungraded_count
     FROM attempts a
     JOIN enrollments en ON en.enrollment_id = a.enrollment_id
     JOIN users u ON u.user_id = en.student_id
     JOIN exams e ON e.exam_id = en.exam_id
     LEFT JOIN results r ON r.attempt_id = a.attempt_id
     WHERE e.created_by = ?
     ORDER BY a.attempt_id DESC"
);
$stmt->execute([$teacherId]);
$attempts = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Teacher Results</title><link rel="stylesheet" href="../assets/css/style.css">
<style>
.table-wrap{overflow-x:auto}.result-table{width:100%;border-collapse:collapse}
.result-table th,.result-table td{padding:12px;text-align:left;border-bottom:1px solid #e2e8f0;vertical-align:top}
.result-table th{background:#f8fafc}.section{margin-top:22px}.small{font-size:13px;color:#64748b}
</style>
</head><body><main class="container">
<div class="header"><h1>Results &amp; Grading</h1><a href="dashboard.php" class="btn">Teacher Dashboard</a></div>
<div class="card">
<h2>Exam Performance</h2>
<div class="table-wrap"><table class="result-table">
<thead><tr><th>Exam</th><th>Status</th><th>Attempts</th><th>Submitted</th><th>Pending grading</th><th>Average score</th></tr></thead>
<tbody>
<?php foreach ($exams as $e): ?>
<tr><td><?= escapeHtml($e['title']) ?></td><td><?= escapeHtml($e['status']) ?></td>
<td><?= (int)$e['total_attempts'] ?></td><td><?= (int)$e['submitted_attempts'] ?></td>
<td><?= (int)$e['pending_results'] ?></td>
<td><?= $e['average_score'] === null ? '—' : escapeHtml((string)$e['average_score']) ?></td></tr>
<?php endforeach; ?>
<?php if (!$exams): ?><tr><td colspan="6">No exams created yet.</td></tr><?php endif; ?>
</tbody></table></div>
<p class="small">Average score includes published results only; pending short-answer grades are excluded.</p>
</div>
<div class="card section">
<h2>Student Attempts</h2>
<div class="table-wrap"><table class="result-table">
<thead><tr><th>Student</th><th>Exam</th><th>Attempt status</th><th>Result</th><th>Score</th><th>Action</th></tr></thead>
<tbody>
<?php foreach ($attempts as $a): ?>
<tr>
<td><?= escapeHtml($a['student_name']) ?></td>
<td><?= escapeHtml($a['exam_title']) ?></td>
<td><?= escapeHtml($a['attempt_status']) ?></td>
<td><?= escapeHtml($a['result_status'] ?? 'Not finalized') ?>
<?php if ((int)$a['ungraded_count'] > 0): ?><div class="small"><?= (int)$a['ungraded_count'] ?> short answer(s) ungraded</div><?php endif; ?></td>
<td><?= $a['result_status'] !== null && $a['result_status'] !== 'pending'
    ? escapeHtml((string)$a['obtained_marks']) . ' / ' . escapeHtml((string)$a['total_marks'])
    : '—' ?></td>
<td><?php if (in_array($a['attempt_status'], ['submitted','auto_submitted'], true)): ?>
<a class="btn" href="grade.php?attempt_id=<?= (int)$a['attempt_id'] ?>">Review / Grade</a>
<?php else: ?><span class="small">Not submitted</span><?php endif; ?></td>
</tr>
<?php endforeach; ?>
<?php if (!$attempts): ?><tr><td colspan="6">No student attempts yet.</td></tr><?php endif; ?>
</tbody></table></div>
</div>
</main></body></html>
