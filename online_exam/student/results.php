<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
date_default_timezone_set('Asia/Dhaka');
$user = requireRole($pdo, 'student');
$studentId = (int)$user['user_id'];

$stmt = $pdo->prepare(
    "SELECT e.title, s.subject_name, a.attempt_id, a.status AS attempt_status,
            a.started_at, a.submitted_at, r.total_marks,
            r.obtained_marks, r.result_status, r.published_at
     FROM attempts a
     JOIN enrollments en ON en.enrollment_id = a.enrollment_id
     JOIN exams e ON e.exam_id = en.exam_id
     JOIN subjects s ON s.subject_id = e.subject_id
     LEFT JOIN results r ON r.attempt_id = a.attempt_id
     WHERE en.student_id = ?
     ORDER BY a.attempt_id DESC"
);
$stmt->execute([$studentId]);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>My Results</title><link rel="stylesheet" href="../assets/css/style.css">
<style>.result-item{padding:20px 0;border-bottom:1px solid #e2e8f0}
.result-info{color:#64748b;font-size:14px}.result-status{font-size:20px;font-weight:700}</style>
</head><body><main class="container">
<div class="header"><h1>My Exam Results</h1><a class="btn" href="dashboard.php">Student Dashboard</a></div>
<div class="card"><p class="muted">Only your own results appear here. Pending results are released after teacher review.</p>
<?php if (!$results): ?><p>You have not started any exam yet.</p><?php endif; ?>
<?php foreach ($results as $r): ?>
<section class="result-item">
<h2><?= escapeHtml($r['title']) ?></h2>
<p class="result-info"><?= escapeHtml($r['subject_name']) ?> | Attempt #<?= (int)$r['attempt_id'] ?></p>
<p class="result-info">Attempt: <?= escapeHtml($r['attempt_status']) ?>
<?php if ($r['submitted_at'] !== null): ?> | Submitted: <?= escapeHtml($r['submitted_at']) ?> (Asia/Dhaka)<?php endif; ?></p>
<?php if ($r['result_status'] !== null && in_array($r['result_status'], ['pass','fail'], true)
          && $r['published_at'] !== null): ?>
<p class="result-status" style="color:<?= $r['result_status'] === 'pass' ? '#15803d' : '#b91c1c' ?>">
<?= escapeHtml(strtoupper($r['result_status'])) ?> —
<?= escapeHtml((string)$r['obtained_marks']) ?> / <?= escapeHtml((string)$r['total_marks']) ?>
</p><p class="result-info">Published: <?= escapeHtml($r['published_at']) ?> (Asia/Dhaka)</p>
<?php elseif ($r['result_status'] === 'pending'): ?>
<p class="result-info">Pending — Teacher is reviewing the short answers.</p>
<?php else: ?>
<p class="result-info">Result not available yet. Finish your exam if it is still in progress.</p>
<?php if ($r['attempt_status'] === 'in_progress'): ?>
<a class="btn" href="take_exam.php?attempt_id=<?= (int)$r['attempt_id'] ?>">Continue Exam</a>
<?php endif; ?>
<?php endif; ?>
</section>
<?php endforeach; ?>
</div></main></body></html>
