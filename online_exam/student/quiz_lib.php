<?php
// Shared helpers for Day 6. Place this file in online_exam/student/.
// Database DATETIME fields are interpreted in Bangladesh local time.

date_default_timezone_set('Asia/Dhaka');

function examNow(): string
{
    return date('Y-m-d H:i:s');
}

function examTime(string $value): int
{
    $time = strtotime($value);
    if ($time === false) {
        throw new RuntimeException('Invalid exam date in database.');
    }
    return $time;
}

function attemptDeadline(array $attempt): int
{
    return min(
        examTime($attempt['started_at']) + ((int)$attempt['duration_minutes'] * 60),
        examTime($attempt['end_time'])
    );
}

function loadStudentAttempt(PDO $pdo, int $attemptId, int $studentId, bool $lock = false): ?array
{
    $sql = "SELECT a.attempt_id, a.enrollment_id, a.started_at,
                   a.submitted_at, a.status AS attempt_status,
                   en.student_id, en.status AS enrollment_status,
                   e.exam_id, e.title, e.status AS exam_status,
                   e.start_time, e.end_time, e.duration_minutes,
                   e.passing_marks
            FROM attempts a
            JOIN enrollments en ON en.enrollment_id = a.enrollment_id
            JOIN exams e ON e.exam_id = en.exam_id
            WHERE a.attempt_id = ? AND en.student_id = ?";
    if ($lock) {
        $sql .= ' FOR UPDATE';
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$attemptId, $studentId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/**
 * Validate a single answer, then create/update it in the answers table.
 * Caller must lock the attempt row and verify it is still in progress and before deadline.
 */
function saveExamAnswer(PDO $pdo, array $attempt, int $questionId, $rawValue): void
{
    if ($questionId < 1 || !is_string($rawValue)) {
        throw new RuntimeException('Invalid answer data.');
    }
    $stmt = $pdo->prepare(
        "SELECT q.question_type
         FROM exam_questions eq
         JOIN questions q ON q.question_id = eq.question_id
         WHERE eq.exam_id = ? AND eq.question_id = ?"
    );
    $stmt->execute([(int)$attempt['exam_id'], $questionId]);
    $type = $stmt->fetchColumn();
    if (!$type) {
        throw new RuntimeException('Question does not belong to this exam.');
    }

    $selectedOption = null;
    $answerText = null;
    if ($type === 'short_answer') {
        $answerText = trim($rawValue);
        if (mb_strlen($answerText, 'UTF-8') > 5000) {
            throw new RuntimeException('Short answer must be at most 5000 characters.');
        }
    } else {
        $selectedOption = filter_var($rawValue, FILTER_VALIDATE_INT);
        if ($selectedOption === false || $selectedOption < 1) {
            throw new RuntimeException('Choose a valid answer option.');
        }
        $check = $pdo->prepare(
            'SELECT option_id FROM question_options WHERE option_id = ? AND question_id = ?'
        );
        $check->execute([$selectedOption, $questionId]);
        if (!$check->fetchColumn()) {
            throw new RuntimeException('Selected option does not belong to this question.');
        }
    }

    $stmt = $pdo->prepare(
        "INSERT INTO answers
            (attempt_id, question_id, selected_option_id, answer_text, awarded_marks, graded_at)
         VALUES (?, ?, ?, ?, NULL, NULL)
         ON DUPLICATE KEY UPDATE
            selected_option_id = VALUES(selected_option_id),
            answer_text = VALUES(answer_text),
            awarded_marks = NULL,
            graded_at = NULL,
            answered_at = CURRENT_TIMESTAMP"
    );
    $stmt->execute([
        (int)$attempt['attempt_id'], $questionId, $selectedOption, $answerText
    ]);
}

/**
 * Finalize and objectively grade one attempt.
 * Caller must already be in a transaction with this attempt row locked FOR UPDATE.
 * Short answers containing text are left ungraded for Day 7 teacher review.
 */
function finishExamAttempt(PDO $pdo, array $attempt, bool $timeout): void
{
    if ($attempt['attempt_status'] !== 'in_progress') {
        return; // Safe on a repeated submit.
    }
    $stmt = $pdo->prepare(
        "SELECT eq.question_id, eq.marks, q.question_type,
                a.answer_id, a.answer_text, a.selected_option_id,
                opt.question_id AS selected_question_id, opt.is_correct
         FROM exam_questions eq
         JOIN questions q ON q.question_id = eq.question_id
         LEFT JOIN answers a
           ON a.question_id = eq.question_id AND a.attempt_id = ?
         LEFT JOIN question_options opt
           ON opt.option_id = a.selected_option_id
         WHERE eq.exam_id = ?
         ORDER BY eq.question_order"
    );
    $stmt->execute([(int)$attempt['attempt_id'], (int)$attempt['exam_id']]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $total = 0.0;
    $obtained = 0.0;
    $manualPending = false;
    $grade = $pdo->prepare(
        'UPDATE answers SET awarded_marks = ?, graded_at = ? WHERE answer_id = ?'
    );

    foreach ($rows as $row) {
        $marks = (float)$row['marks'];
        $total += $marks;
        $awarded = 0.0;
        $requiresManual = $row['question_type'] === 'short_answer'
            && trim((string)($row['answer_text'] ?? '')) !== '';

        if ($requiresManual) {
            $manualPending = true;
        } elseif ($row['question_type'] !== 'short_answer') {
            // Ensure selected option belongs to this exact question.
            if ($row['selected_option_id'] !== null &&
                (int)$row['selected_question_id'] === (int)$row['question_id'] &&
                (int)$row['is_correct'] === 1) {
                $awarded = $marks;
            }
        }

        $obtained += $awarded;
        if ($row['answer_id'] !== null) {
            $grade->execute([
                $requiresManual ? null : number_format($awarded, 2, '.', ''),
                $requiresManual ? null : examNow(),
                (int)$row['answer_id']
            ]);
        }
    }

    $resultStatus = $manualPending
        ? 'pending'
        : ($obtained >= (float)$attempt['passing_marks'] ? 'pass' : 'fail');
    $publishedAt = $manualPending ? null : examNow();

    $stmt = $pdo->prepare(
        "INSERT INTO results
            (attempt_id, total_marks, obtained_marks, result_status, published_at)
         VALUES (?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE
            total_marks = VALUES(total_marks),
            obtained_marks = VALUES(obtained_marks),
            result_status = VALUES(result_status),
            published_at = VALUES(published_at)"
    );
    $stmt->execute([
        (int)$attempt['attempt_id'],
        number_format($total, 2, '.', ''),
        number_format($obtained, 2, '.', ''),
        $resultStatus, $publishedAt
    ]);

    $stmt = $pdo->prepare(
        'UPDATE attempts SET status = ?, submitted_at = ? WHERE attempt_id = ?'
    );
    $stmt->execute([
        $timeout ? 'auto_submitted' : 'submitted',
        examNow(),
        (int)$attempt['attempt_id']
    ]);
}
