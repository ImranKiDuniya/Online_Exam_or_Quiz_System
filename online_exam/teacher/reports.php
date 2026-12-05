<?php
// Day 8 — Reports. Read-only, and scoped to the logged-in teacher's own exams.
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
$user = requireRole($pdo, 'teacher');
$teacherId = (int)$user['user_id'];

function displayMetric($value, string $suffix = ''): string {
    return $value === null ? '—' : escapeHtml((string)$value) . $suffix;
}

$stmt = $pdo->prepare(
    "SELECT * FROM vw_exam_performance
     WHERE teacher_id = ? ORDER BY exam_id DESC"
);
$stmt->execute([$teacherId]);
$reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

$selected = null;
$attempts = [];
if (isset($_GET['exam_id'])) {
    $examId = filter_var($_GET['exam_id'], FILTER_VALIDATE_INT);
    if (!$examId || $examId < 1) {
        http_response_code(400);
        exit('Invalid exam ID');
    }
    foreach ($reports as $report) {
        if ((int)$report['exam_id'] === (int)$examId) {
            $selected = $report;
            break;
        }
    }
    if (!$selected) {
        http_response_code(404);
        exit('Exam not found or access denied');
    }
    $stmt = $pdo->prepare(
        "SELECT attempt_id, student_name, attempt_status,
                submitted_at, result_status, obtained_marks,
                total_marks, score_percent, published_at
         FROM vw_exam_result_details
         WHERE exam_id = ? AND teacher_id = ?
         ORDER BY attempt_id DESC"
    );
    $stmt->execute([(int)$examId, $teacherId]);
    $attempts = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Performance Reports | Online Exam System</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
.report-table-wrap {overflow-x:auto}
.report-table {border-collapse:collapse;width:100%;min-width:720px}
.report-table th,.report-table td {text-align:left;vertical-align:top;border-bottom:1px solid #e2e8f0;padding:12px}
.report-table th {background:#f8fafc;white-space:nowrap}
.report-card {margin-top:24px}
.report-actions {display:flex;flex-wrap:wrap;gap:10px;margin:16px 0}
.report-small {color:#64748b;font-size:13px}
.report-stat-grid {display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:12px;margin-top:16px}
.report-stat {padding:16px;background:#f8fafc;border-radius:9px}
.report-stat strong {display:block;font-size:24px;color:#1d4ed8;margin-top:5px}
@media print {.no-print {display:none!important} body {background:#fff}.card {box-shadow:none}}
</style>
</head>
<body>
<main class="container">
<div class="header">
  <h1>Exam Performance Reports</h1>
  <a class="btn no-print" href="dashboard.php">Teacher Dashboard</a>
</div>
<div class="card">
<h2>My Exams — Analytics Overview</h2>
<p class="report-small">Average, highest, lowest and pass rate are based on <strong>published final results only</strong>. Pending grading is excluded. Pass rate = passed / published results.</p>
<div class="report-table-wrap"><table class="report-table">
<thead><tr><th>Exam</th><th>Subject</th><th>Enrolled</th><th>Submitted</th><th>Pending</th><th>Published</th><th>Pass / Fail</th><th>Average %</th><th>Pass rate %</th><th class="no-print">Action</th></tr></thead>
<tbody>
<?php foreach ($reports as $r): ?>
<tr>
<td><?= escapeHtml($r['exam_title']) ?></td>
<td><?= escapeHtml($r['subject_name']) ?></td>
<td><?= (int)$r['enrolled_students'] ?></td>
<td><?= (int)$r['submitted_attempts'] ?></td>
<td><?= (int)$r['pending_results'] ?></td>
<td><?= (int)$r['published_results'] ?></td>
<td><?= (int)$r['pass_count'] ?> / <?= (int)$r['fail_count'] ?></td>
<td><?= displayMetric($r['average_percent']) ?></td>
<td><?= displayMetric($r['pass_rate']) ?></td>

<td class="no-print">
    <a class="btn"
       href="reports.php?exam_id=<?= (int)$r['exam_id'] ?>">
        Open Report
    </a>

    <a class="btn"
       href="merit_list.php?exam_id=<?= (int)$r['exam_id'] ?>&amp;download=csv">
        Download CSV
    </a>
</td>

</tr>
<?php endforeach; ?>
<?php if (!$reports): ?><tr><td colspan="10">No exams created by this teacher yet.</td></tr><?php endif; ?>
</tbody></table></div>
</div>

<?php if ($selected): ?>
<section class="card report-card">
<h2><?= escapeHtml($selected['exam_title']) ?> — Detailed Report</h2>
<p class="report-small">Subject: <?= escapeHtml($selected['subject_name']) ?> | Exam status: <?= escapeHtml($selected['exam_status']) ?></p>
<div class="report-stat-grid">
 <div class="report-stat">Enrolled<strong><?= (int)$selected['enrolled_students'] ?></strong></div>
 <div class="report-stat">Attempts<strong><?= (int)$selected['total_attempts'] ?></strong></div>
 <div class="report-stat">Submitted<strong><?= (int)$selected['submitted_attempts'] ?></strong></div>
 <div class="report-stat">Pending<strong><?= (int)$selected['pending_results'] ?></strong></div>
 <div class="report-stat">Average marks<strong><?= displayMetric($selected['average_marks']) ?></strong></div>
 <div class="report-stat">Highest marks<strong><?= displayMetric($selected['highest_marks']) ?></strong></div>
 <div class="report-stat">Lowest marks<strong><?= displayMetric($selected['lowest_marks']) ?></strong></div>
 <div class="report-stat">Pass rate<strong><?= displayMetric($selected['pass_rate'], '%') ?></strong></div>
</div>
<div class="report-actions no-print">
    
<a class="btn"
   href="merit_list.php?exam_id=<?= (int)$selected['exam_id'] ?>&amp;download=csv">
    Download CSV
</a>

<a class="btn" href="merit_list.php?exam_id=<?= (int)$selected['exam_id'] ?>">View Merit List</a>
<a class="btn" href="results.php">Results &amp; Grading</a>
<button type="button" onclick="window.print()">Print / Save as PDF</button>
</div>
<h3>Student Attempts</h3>
<div class="report-table-wrap"><table class="report-table">
<thead><tr><th>Student</th><th>Attempt</th><th>Submitted</th><th>Result</th><th>Score</th><th>Percentage</th><th class="no-print">Review</th></tr></thead>
<tbody>
<?php foreach ($attempts as $a): ?>
<tr>
<td><?= escapeHtml($a['student_name']) ?></td>
<td><?= escapeHtml($a['attempt_status']) ?></td>
<td><?= escapeHtml((string)($a['submitted_at'] ?? '—')) ?></td>
<td><?= escapeHtml((string)($a['result_status'] ?? 'Not finalized')) ?></td>
<td><?= $a['result_status'] !== null && in_array($a['result_status'], ['pass','fail'], true) && $a['published_at'] !== null
    ? escapeHtml((string)$a['obtained_marks']) . ' / ' . escapeHtml((string)$a['total_marks'])
    : '—' ?></td>
<td><?= displayMetric($a['score_percent'], $a['score_percent'] === null ? '' : '%') ?></td>
<td class="no-print"><?php if (in_array($a['attempt_status'], ['submitted','auto_submitted'], true)): ?>
<a class="btn" href="grade.php?attempt_id=<?= (int)$a['attempt_id'] ?>">Review / Grade</a>
<?php else: ?>—<?php endif; ?></td>
</tr>
<?php endforeach; ?>
<?php if (!$attempts): ?><tr><td colspan="7">No attempts have been started for this exam.</td></tr><?php endif; ?>
</tbody></table></div>
</section>
<?php endif; ?>
</main>
</body>
</html>
