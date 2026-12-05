<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/quiz_lib.php';
$user = requireRole($pdo, 'student');
header('Cache-Control: private, no-store, max-age=0');

$attemptId = filter_var($_GET['attempt_id'] ?? null, FILTER_VALIDATE_INT);
if (!$attemptId || $attemptId < 1) {
    http_response_code(400);
    exit('Invalid exam attempt');
}

try {
    $pdo->beginTransaction();
    $attempt = loadStudentAttempt($pdo, $attemptId, (int)$user['user_id'], true);
    if (!$attempt) {
        throw new RuntimeException('Exam attempt not found.');
    }
    if ($attempt['attempt_status'] === 'in_progress' && time() >= attemptDeadline($attempt)) {
        finishExamAttempt($pdo, $attempt, true);
        $attempt['attempt_status'] = 'auto_submitted';
    }
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log($e->getMessage());
    http_response_code(500);
    exit('Unable to load exam. Please retry.');
}

if ($attempt['attempt_status'] !== 'in_progress') {
    $stmt = $pdo->prepare(
        'SELECT total_marks, obtained_marks, result_status FROM results WHERE attempt_id = ?'
    );
    $stmt->execute([$attemptId]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    ?>
    <!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Exam Submitted</title><link rel="stylesheet" href="../assets/css/style.css"></head>
    <body><main class="container"><div class="card">
    <h1><?= escapeHtml($attempt['title']) ?> — Submitted</h1>
    <p class="success">Your exam has been <?= $attempt['attempt_status'] === 'auto_submitted' ? 'automatically submitted after the deadline' : 'submitted successfully' ?>.</p>
    <p>Attempt status: <strong><?= escapeHtml($attempt['attempt_status']) ?></strong></p>
    <?php if ($result && $result['result_status'] !== 'pending'): ?>
        <p><strong>Result:</strong> <?= escapeHtml(strtoupper($result['result_status'])) ?> —
        <?= escapeHtml((string)$result['obtained_marks']) ?> / <?= escapeHtml((string)$result['total_marks']) ?></p>
    <?php else: ?>
        <p class="muted">Result pending: a teacher must grade any submitted short-answer questions.</p>
    <?php endif; ?>
    <a class="btn" href="exams.php">Back to Exams</a>
    <a class="btn" href="dashboard.php">Student Dashboard</a>
    </div></main></body></html>
    <?php
    exit;
}

if ($attempt['exam_status'] !== 'published' || $attempt['enrollment_status'] !== 'enrolled') {
    http_response_code(403);
    exit('This exam is no longer available.');
}

$stmt = $pdo->prepare(
    "SELECT eq.question_id, eq.question_order, eq.marks,
            q.question_text, q.question_type,
            a.selected_option_id, a.answer_text
     FROM exam_questions eq
     JOIN questions q ON q.question_id = eq.question_id
     LEFT JOIN answers a ON a.question_id = eq.question_id AND a.attempt_id = ?
     WHERE eq.exam_id = ?
     ORDER BY eq.question_order"
);
$stmt->execute([$attemptId, (int)$attempt['exam_id']]);
$questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare(
    "SELECT qo.option_id, qo.question_id, qo.option_text
     FROM question_options qo
     JOIN exam_questions eq ON eq.question_id = qo.question_id
     WHERE eq.exam_id = ?
     ORDER BY qo.option_id"
);
$stmt->execute([(int)$attempt['exam_id']]);
$options = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $option) {
    $options[(int)$option['question_id']][] = $option;
}
$remainingSeconds = max(0, attemptDeadline($attempt) - time());
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= escapeHtml($attempt['title']) ?> — Take Exam</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
.quiz-card{margin:18px 0;padding:24px;background:white;border-radius:12px;box-shadow:0 4px 14px #00000008}
.quiz-option{display:flex;align-items:center;gap:12px;padding:9px;border-bottom:1px solid #f1f5f9}
.quiz-option input{width:auto;margin:0}.quiz-option span{flex:1}
.quiz-card textarea{width:100%;min-height:130px;padding:12px;font:inherit;border:1px solid #cbd5e1;border-radius:8px}
.quiz-top{position:sticky;top:0;background:#f1f5f9;z-index:5;padding:12px 0;border-bottom:1px solid #cbd5e1}
#timeLeft{font-size:22px;font-weight:700;color:#b91c1c}
.save-state{font-size:13px;color:#64748b}
</style>
</head><body><main class="container">
<div class="quiz-top"><div class="header" style="margin-bottom:0">
<div><h1><?= escapeHtml($attempt['title']) ?></h1><p class="muted">Duration <?= (int)$attempt['duration_minutes'] ?> min • Auto-save enabled • Bangladesh time</p></div>
<div role="timer" aria-live="off">Time left: <span id="timeLeft">--:--</span></div>
</div></div>
<p class="muted">Answers are saved when you select an option or stop typing. Final submission also sends all answers. Refreshing does not reset the timer.</p>
<form id="examForm" method="POST" action="submit_exam.php">
<input type="hidden" name="csrf_token" value="<?= escapeHtml(csrfToken()) ?>">
<input type="hidden" name="attempt_id" value="<?= (int)$attemptId ?>">
<?php foreach ($questions as $n => $q): ?>
<section class="quiz-card">
<h2>Question <?= (int)$n + 1 ?> <small style="font-size:14px;color:#64748b">(<?= escapeHtml((string)$q['marks']) ?> marks)</small></h2>
<p><?= nl2br(escapeHtml($q['question_text'])) ?></p>
<?php if ($q['question_type'] === 'short_answer'): ?>
<textarea data-qid="<?= (int)$q['question_id'] ?>" name="answers[<?= (int)$q['question_id'] ?>]" maxlength="5000" placeholder="Write your answer here..." aria-label="Answer for question <?= (int)$n + 1 ?>"><?= escapeHtml((string)($q['answer_text'] ?? '')) ?></textarea>
<?php else: ?>
<?php foreach ($options[(int)$q['question_id']] ?? [] as $opt): ?>
<label class="quiz-option"><input type="radio" data-qid="<?= (int)$q['question_id'] ?>" name="answers[<?= (int)$q['question_id'] ?>]" value="<?= (int)$opt['option_id'] ?>" <?= (int)($q['selected_option_id'] ?? 0) === (int)$opt['option_id'] ? 'checked' : '' ?>><span><?= escapeHtml($opt['option_text']) ?></span></label>
<?php endforeach; ?>
<?php endif; ?>
<p class="save-state" id="saved-<?= (int)$q['question_id'] ?>" aria-live="polite"></p>
</section>
<?php endforeach; ?>
<button type="submit" id="submitButton">Submit Exam</button>
</form>
</main>
<script>
(() => {
    const form = document.getElementById('examForm');
    const timer = document.getElementById('timeLeft');
    const submitButton = document.getElementById('submitButton');
    const csrfToken = form.querySelector('[name="csrf_token"]').value;
    const attemptId = form.querySelector('[name="attempt_id"]').value;
    const startMs = performance.now();
    const initialMs = <?= (int)$remainingSeconds * 1000 ?>;
    const pending = new Map();
    let saveQueue = Promise.resolve();
    let submitting = false;

    function submitNow() {
        if (submitting) return;
        submitting = true;
        for (const handle of pending.values()) clearTimeout(handle);
        pending.clear();
        submitButton.disabled = true;
        // Submit all fields; server decides if the deadline has passed.
        form.submit();
    }

    function countdown() {
        const ms = Math.max(0, initialMs - (performance.now() - startMs));
        const secs = Math.ceil(ms / 1000);
        timer.textContent = String(Math.floor(secs / 60)).padStart(2, '0') + ':' + String(secs % 60).padStart(2, '0');
        if (ms <= 0) submitNow();
    }

    function queueSave(field) {
        if (submitting) return;
        const questionId = field.dataset.qid;
        const state = document.getElementById('saved-' + questionId);
        const data = new URLSearchParams({
            csrf_token: csrfToken,
            attempt_id: attemptId,
            question_id: questionId,
            answer: field.value
        });
        state.textContent = 'Saving...';
        saveQueue = saveQueue.catch(() => {}).then(async () => {
            const response = await fetch('save_answer.php', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: data.toString()
            });
            const json = await response.json();
            if (json.expired) {
                submitNow();
                return;
            }
            if (!response.ok || !json.ok) throw new Error(json.message || 'Save failed');
            state.textContent = 'Saved ✓';
        }).catch(() => { state.textContent = 'Auto-save failed — submit before time expires'; });
    }

    document.querySelectorAll('[data-qid]').forEach(field => {
        if (field.tagName === 'TEXTAREA') {
            field.addEventListener('input', () => {
                const id = field.dataset.qid;
                if (pending.has(id)) clearTimeout(pending.get(id));
                pending.set(id, setTimeout(() => {
                    pending.delete(id);
                    queueSave(field);
                }, 650));
            });
            field.addEventListener('blur', () => {
                const id = field.dataset.qid;
                if (pending.has(id)) {
                    clearTimeout(pending.get(id));
                    pending.delete(id);
                    queueSave(field);
                }
            });
        } else {
            field.addEventListener('change', () => { if (field.checked) queueSave(field); });
        }
    });
    form.addEventListener('submit', event => {
        if (submitting) { event.preventDefault(); return; }
        if (!confirm('Submit exam? You will not be able to edit answers afterward.')) {
            event.preventDefault();
            return;
        }
        submitting = true;
        submitButton.disabled = true;
        for (const handle of pending.values()) clearTimeout(handle);
        pending.clear();
        // Regular POST includes every current input, regardless of autosave progress.
    });
    countdown();
    setInterval(countdown, 250);
})();
</script>
</body></html>
