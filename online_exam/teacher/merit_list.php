<?php
// Day 8 — Merit list. Teacher-only, published results only.
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
$user = requireRole($pdo, 'teacher');
$teacherId = (int)$user['user_id'];

$examId = filter_var($_GET['exam_id'] ?? null, FILTER_VALIDATE_INT);
if (!$examId || $examId < 1) {
    http_response_code(400);
    exit('Select a valid exam from Performance Reports.');
}

// Prevent a teacher from viewing another teacher's student results.
$stmt = $pdo->prepare(
    'SELECT e.title, s.subject_name FROM exams e
     JOIN subjects s ON s.subject_id = e.subject_id
     WHERE e.exam_id = ? AND e.created_by = ? LIMIT 1'
);
$stmt->execute([$examId, $teacherId]);
$exam = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$exam) {
    http_response_code(404);
    exit('Exam not found or access denied');
}

$stmt = $pdo->prepare(
    "SELECT merit_rank, student_name, student_email,
            obtained_marks, total_marks, score_percent,
            result_status, published_at
     FROM vw_exam_merit_list
     WHERE exam_id = ? AND teacher_id = ?
     ORDER BY merit_rank ASC, student_name ASC, student_id ASC"
);
$stmt->execute([$examId, $teacherId]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (($_GET['download'] ?? '') === 'csv') {
    // Excel can interpret untrusted student names beginning with =,+,-,@ as formulas.
    $safeCsv = static function ($value): string {
        $text = (string)($value ?? '');
        return preg_match('/^[\x00-\x20]*[=+\-@]/', $text) ? "'" . $text : $text;
    };

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="exam_' . (int)$examId . '_merit.csv"');
    header('Cache-Control: no-store');
    $output = fopen('php://output', 'w');
    echo "\xEF\xBB\xBF"; // UTF-8 BOM improves Excel compatibility.
    fputcsv($output, ['Rank','Student','Email','Obtained','Total','Percentage','Result','Published']);
    foreach ($rows as $r) {
        fputcsv($output, [
            $r['merit_rank'], $safeCsv($r['student_name']),
            $safeCsv($r['student_email']), $r['obtained_marks'],
            $r['total_marks'], $r['score_percent'], $r['result_status'],
            $r['published_at']
        ]);
    }
    fclose($output);
    exit;
}
?>
<!doctype html>
<html lang="en"><head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Merit List | Online Exam System</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
.merit-table-wrap{overflow-x:auto}.merit-table{width:100%;border-collapse:collapse;min-width:700px}
.merit-table th,.merit-table td{border-bottom:1px solid #e2e8f0;padding:13px;text-align:left}
.merit-table th{background:#f8fafc}.muted-note{color:#64748b;font-size:14px}
.merit-actions{display:flex;gap:10px;flex-wrap:wrap;margin:20px 0}
@media print {.no-print{display:none!important}body{background:white}.card{box-shadow:none}}
</style>
</head><body><main class="container">
<div class="header">
<h1>Merit List</h1>
<a class="btn no-print" href="reports.php?exam_id=<?= (int)$examId ?>">Back to Report</a>
</div>
<div class="card">
<h2><?= escapeHtml($exam['title']) ?></h2>
<p class="muted-note">Subject: <?= escapeHtml($exam['subject_name']) ?></p>
<p class="muted-note">Ranking uses published results only. Students with the same obtained marks share the same rank (DENSE_RANK). Pending grades and ongoing attempts are excluded.</p>
<div class="merit-actions no-print">
<a class="btn" href="merit_list.php?exam_id=<?= (int)$examId ?>&amp;download=csv">Download CSV</a>
<button type="button" onclick="window.print()">Print / Save as PDF</button>
</div>
<div class="merit-table-wrap"><table class="merit-table">
<thead><tr><th>Rank</th><th>Student</th><th>Marks</th><th>Score %</th><th>Result</th><th>Published at</th></tr></thead>
<tbody>
<?php foreach ($rows as $r): ?>
<tr>
<td><strong>#<?= (int)$r['merit_rank'] ?></strong></td>
<td><?= escapeHtml($r['student_name']) ?></td>
<td><?= escapeHtml((string)$r['obtained_marks']) ?> / <?= escapeHtml((string)$r['total_marks']) ?></td>
<td><?= escapeHtml((string)($r['score_percent'] ?? '—')) ?>%</td>
<td><?= escapeHtml(strtoupper($r['result_status'])) ?></td>
<td><?= escapeHtml((string)$r['published_at']) ?></td>
</tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="6">No published results yet. Submit an exam and finish grading first.</td></tr><?php endif; ?>
</tbody></table></div>
</div>
</main></body></html>
