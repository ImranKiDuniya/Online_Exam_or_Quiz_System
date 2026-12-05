
<?php

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/auth.php";

$user = requireRole($pdo, 'teacher');
$teacherId = (int)$user['user_id'];

$error = "";

$form = [
    'question_id' => 0,
    'topic_id' => 0,
    'question_text' => '',
    'question_type' => 'mcq',
    'difficulty' => 'medium',
    'options' => ['', '', '', ''],
    'mcq_correct' => 0,
    'tf_correct' => 'True'
];

// Get available topics
$topics = $pdo->query(
    "SELECT t.topic_id, t.topic_name,
            s.subject_name
     FROM topics t
     JOIN subjects s ON s.subject_id = t.subject_id
     ORDER BY s.subject_name, t.topic_name"
)->fetchAll(PDO::FETCH_ASSOC);

$validTopicIds = array_map(
    fn($t) => (int)$t['topic_id'],
    $topics
);

// Load existing question for editing
if (
    $_SERVER['REQUEST_METHOD'] === 'GET'
    && isset($_GET['edit'])
) {
    $editId = filter_var(
        $_GET['edit'],
        FILTER_VALIDATE_INT
    );

    if (!$editId || $editId < 1) {
        http_response_code(400);
        exit("Invalid question ID");
    }

    $stmt = $pdo->prepare(
        "SELECT * FROM questions
         WHERE question_id = ? AND created_by = ?"
    );
    $stmt->execute([$editId, $teacherId]);
    $question = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$question) {
        http_response_code(404);
        exit("Question not found");
    }

    $form['question_id'] = (int)$question['question_id'];
    $form['topic_id'] = (int)$question['topic_id'];
    $form['question_text'] = $question['question_text'];
    $form['question_type'] = $question['question_type'];
    $form['difficulty'] = $question['difficulty'];

    $stmt = $pdo->prepare(
        "SELECT option_text, is_correct
         FROM question_options
         WHERE question_id = ?
         ORDER BY option_id"
    );
    $stmt->execute([$editId]);
    $savedOptions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($question['question_type'] === 'mcq') {
        foreach ($savedOptions as $i => $option) {
            if ($i >= 4) break;

            $form['options'][$i] = $option['option_text'];

            if ($option['is_correct']) {
                $form['mcq_correct'] = $i;
            }
        }
    }

    if ($question['question_type'] === 'true_false') {
        foreach ($savedOptions as $option) {
            if ($option['is_correct']) {
                $form['tf_correct'] = $option['option_text'];
            }
        }
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $rawOptions = $_POST['options'] ?? [];

    if (!is_array($rawOptions)) {
        $rawOptions = [];
    }

    $form = [
        'question_id' => max(0, (int)($_POST['question_id'] ?? 0)),
        'topic_id' => (int)($_POST['topic_id'] ?? 0),
        'question_text' => trim($_POST['question_text'] ?? ''),
        'question_type' => $_POST['question_type'] ?? '',
        'difficulty' => $_POST['difficulty'] ?? '',
        'options' => array_slice(
            array_pad($rawOptions, 4, ''),
            0,
            4
        ),
        'mcq_correct' => $_POST['mcq_correct'] ?? '',
        'tf_correct' => $_POST['tf_correct'] ?? ''
    ];

    $type = $form['question_type'];
    $optionsToSave = [];
    $correctIndex = null;

    if (!validCsrf($_POST['csrf_token'] ?? null)) {
        $error = "Invalid request. Refresh the page.";

    } elseif (!in_array($form['topic_id'], $validTopicIds, true)) {
        $error = "Please select a valid topic.";

    } elseif ($form['question_text'] === '') {
        $error = "Question text is required.";

    } elseif (!in_array(
        $type,
        ['mcq', 'true_false', 'short_answer'],
        true
    )) {
        $error = "Invalid question type.";

    } elseif (!in_array(
        $form['difficulty'],
        ['easy', 'medium', 'hard'],
        true
    )) {
        $error = "Invalid difficulty level.";

    } elseif ($type === 'mcq') {

        $optionsToSave = array_map(
            fn($v) => trim((string)$v),
            $form['options']
        );

        $correctIndex = filter_var(
            $form['mcq_correct'],
            FILTER_VALIDATE_INT
        );

        if (in_array('', $optionsToSave, true)) {
            $error = "All four MCQ options are required.";
        } elseif (
            $correctIndex === false ||
            $correctIndex < 0 ||
            $correctIndex > 3
        ) {
            $error = "Select the correct MCQ answer.";
        }

    } elseif ($type === 'true_false') {

        $optionsToSave = ['True', 'False'];

        if (!in_array(
            $form['tf_correct'],
            ['True', 'False'],
            true
        )) {
            $error = "Select True or False.";
        } else {
            $correctIndex =
                $form['tf_correct'] === 'True' ? 0 : 1;
        }
    }

    if ($error === '') {
        try {
            $pdo->beginTransaction();

            $questionId = $form['question_id'];

            if ($questionId > 0) {

                // Teacher must own the question
                $stmt = $pdo->prepare(
                    "SELECT question_id FROM questions
                     WHERE question_id = ? AND created_by = ?
                     FOR UPDATE"
                );
                $stmt->execute([$questionId, $teacherId]);

                if (!$stmt->fetch()) {
                    throw new RuntimeException(
                        "You cannot edit this question."
                    );
                }

                // Do not modify questions already in use
                $stmt = $pdo->prepare(
                    "SELECT
                        (SELECT COUNT(*) FROM exam_questions
                         WHERE question_id = ?)
                      + (SELECT COUNT(*) FROM answers
                         WHERE question_id = ?)"
                );
                $stmt->execute([$questionId, $questionId]);

                if ((int)$stmt->fetchColumn() > 0) {
                    throw new RuntimeException(
                        "Question is already used in an exam or answer."
                    );
                }

                $stmt = $pdo->prepare(
                    "UPDATE questions
                     SET topic_id = ?,
                         question_text = ?,
                         question_type = ?,
                         difficulty = ?
                     WHERE question_id = ?
                       AND created_by = ?"
                );

                $stmt->execute([
                    $form['topic_id'],
                    $form['question_text'],
                    $type,
                    $form['difficulty'],
                    $questionId,
                    $teacherId
                ]);

                $stmt = $pdo->prepare(
                    "DELETE FROM question_options
                     WHERE question_id = ?"
                );
                $stmt->execute([$questionId]);

            } else {

                $stmt = $pdo->prepare(
                    "INSERT INTO questions
                     (topic_id, created_by, question_text,
                      question_type, difficulty)
                     VALUES (?, ?, ?, ?, ?)"
                );

                $stmt->execute([
                    $form['topic_id'],
                    $teacherId,
                    $form['question_text'],
                    $type,
                    $form['difficulty']
                ]);

                $questionId = (int)$pdo->lastInsertId();
            }

            // Short answers have no MCQ options
            foreach ($optionsToSave as $i => $optionText) {

                $stmt = $pdo->prepare(
                    "INSERT INTO question_options
                     (question_id, option_text, is_correct)
                     VALUES (?, ?, ?)"
                );

                $stmt->execute([
                    $questionId,
                    $optionText,
                    $i === $correctIndex ? 1 : 0
                ]);
            }

            $pdo->commit();

            $action = $form['question_id'] > 0
                ? 'updated'
                : 'added';

            header("Location: questions.php?success=" . $action);
            exit;

        } catch (RuntimeException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = $e->getMessage();

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log($e->getMessage());
            $error = "Database operation failed.";
        }
    }
}

// Retrieve this teacher's question bank
$stmt = $pdo->prepare(
    "SELECT q.question_id, q.question_text,
            q.question_type, q.difficulty,
            s.subject_name, t.topic_name,
            (SELECT COUNT(*) FROM exam_questions eq
             WHERE eq.question_id = q.question_id)
                AS assigned_count,
            (SELECT COUNT(*) FROM answers a
             WHERE a.question_id = q.question_id)
                AS answer_count
     FROM questions q
     JOIN topics t ON q.topic_id = t.topic_id
     JOIN subjects s ON t.subject_id = s.subject_id
     WHERE q.created_by = ?
     ORDER BY q.question_id DESC"
);

$stmt->execute([$teacherId]);
$questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">
    <title>Question Bank</title>
    <link rel="stylesheet"
          href="../assets/css/style.css">

    <style>
        select, textarea {
            width: 100%;
            padding: 12px;
            margin: 8px 0 15px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font: inherit;
        }
        textarea { min-height: 90px; }
        label { font-weight: 600; }
        .question-item {
            border-bottom: 1px solid #e2e8f0;
            padding: 16px 0;
        }
        .actions {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
        }
        .actions form { margin: 0; }
        .actions button { width: auto; }
        .small { font-size: 13px; }
    </style>
</head>
<body>

<div class="container">

    <div class="header">
        <h1>Teacher Question Bank</h1>
        <a class="btn" href="dashboard.php">
            Dashboard
        </a>
    </div>

    <?php if (isset($_GET['success'])): ?>
        <p class="success">
            Question operation completed successfully!
        </p>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
        <p class="error">
            Unable to delete that question.
            It may already be used in an exam.
        </p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p class="error">
            <?= escapeHtml($error) ?>
        </p>
    <?php endif; ?>

    <div class="card">
        <h2>
            
<div style="margin: 20px 0;">
    <a href="add_topic.php" class="btn">
        + Add New Topic
    </a>
</div>

<?php if (isset($_GET['topic_added'])): ?>
    <p class="success">
        Topic added successfully!
    </p>
<?php endif; ?>

            <?= $form['question_id'] > 0
                ? 'Edit Question'
                : 'Add New Question' ?>
        </h2>

        <?php if (!$topics): ?>
            <p class="error">
                No topics found. Add subjects and topics first.
            </p>
        <?php endif; ?>

        <form method="POST">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= escapeHtml(csrfToken()) ?>">

            <input type="hidden"
                   name="question_id"
                   value="<?= (int)$form['question_id'] ?>">

            <label>Topic</label>
            <select name="topic_id" required>
                <option value="">Select Topic</option>

                <?php foreach ($topics as $topic): ?>
                    <option
                        value="<?= (int)$topic['topic_id'] ?>"
                        <?= (int)$form['topic_id'] ===
                            (int)$topic['topic_id']
                            ? 'selected' : '' ?>
                    >
                        <?= escapeHtml(
                            $topic['subject_name'] .
                            ' - ' . $topic['topic_name']
                        ) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Question</label>
            <textarea
                name="question_text"
                required
                placeholder="Write your question here..."
            ><?= escapeHtml($form['question_text']) ?></textarea>

            <label>Question Type</label>
            <select name="question_type" id="questionType">
                <?php foreach ([
                    'mcq' => 'Multiple Choice (MCQ)',
                    'true_false' => 'True / False',
                    'short_answer' => 'Short Answer'
                ] as $value => $label): ?>
                    <option value="<?= $value ?>"
                        <?= $form['question_type'] === $value
                            ? 'selected' : '' ?>>
                        <?= $label ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Difficulty</label>
            <select name="difficulty">
                <?php foreach (['easy','medium','hard'] as $level): ?>
                    <option value="<?= $level ?>"
                        <?= $form['difficulty'] === $level
                            ? 'selected' : '' ?>>
                        <?= ucfirst($level) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <div id="mcqBox">
                <h3>MCQ Options</h3>

                <?php for ($i = 0; $i < 4; $i++): ?>
                    <input
                        type="text"
                        name="options[]"
                        placeholder="Option <?= $i + 1 ?>"
                        value="<?= escapeHtml(
                            (string)$form['options'][$i]
                        ) ?>"
                    >
                <?php endfor; ?>

                <label>Correct Answer</label>
                <select name="mcq_correct">
                    <?php for ($i = 0; $i < 4; $i++): ?>
                        <option value="<?= $i ?>"
                            <?= (string)$form['mcq_correct'] ===
                                (string)$i ? 'selected' : '' ?>>
                            Option <?= $i + 1 ?>
                        </option>
                    <?php endfor; ?>
                </select>
            </div>

            <div id="tfBox">
                <label>Correct True/False Answer</label>
                <select name="tf_correct">
                    <option value="True"
                        <?= $form['tf_correct'] === 'True'
                            ? 'selected' : '' ?>>
                        True
                    </option>
                    <option value="False"
                        <?= $form['tf_correct'] === 'False'
                            ? 'selected' : '' ?>>
                        False
                    </option>
                </select>
            </div>

            <div id="shortBox">
                <p class="muted">
                    Short answers will be graded manually
                    by the teacher.
                </p>
            </div>

            <button type="submit">
                <?= $form['question_id'] > 0
                    ? 'Update Question'
                    : 'Save Question' ?>
            </button>

            <?php if ($form['question_id'] > 0): ?>
                <a href="questions.php" class="btn">
                    Cancel Edit
                </a>
            <?php endif; ?>

        </form>
    </div>

    <div class="card" style="margin-top: 25px;">

        <h2>My Questions (<?= count($questions) ?>)</h2>

        <?php if (!$questions): ?>
            <p class="muted">No questions added yet.</p>
        <?php endif; ?>

        <?php foreach ($questions as $q): ?>

            <div class="question-item">

                <h3>
                    <?= escapeHtml($q['question_text']) ?>
                </h3>

                <p class="muted small">
                    <?= escapeHtml($q['subject_name']) ?>
                    /
                    <?= escapeHtml($q['topic_name']) ?>
                    |
                    <?= escapeHtml(strtoupper(
                        $q['question_type']
                    )) ?>
                    |
                    <?= escapeHtml(ucfirst(
                        $q['difficulty']
                    )) ?>
                </p>

                <?php
                    $locked =
                        (int)$q['assigned_count'] > 0 ||
                        (int)$q['answer_count'] > 0;
                ?>

                <?php if ($locked): ?>
                    <p class="muted small">
                        Locked: already used in an exam.
                    </p>
                <?php else: ?>

                    <div class="actions">

                        <a class="btn"
                           href="questions.php?edit=<?= (int)$q['question_id'] ?>">
                            Edit
                        </a>

                        <form method="POST"
                              action="delete_question.php"
                              onsubmit="return confirm('Delete this question?')">

                            <input type="hidden"
                                   name="csrf_token"
                                   value="<?= escapeHtml(csrfToken()) ?>">

                            <input type="hidden"
                                   name="question_id"
                                   value="<?= (int)$q['question_id'] ?>">

                            <button type="submit"
                                    class="btn-danger">
                                Delete
                            </button>
                        </form>

                    </div>

                <?php endif; ?>

            </div>

        <?php endforeach; ?>

    </div>
</div>

<script>
    const typeSelect = document.getElementById('questionType');

    function updateQuestionFields() {
        const type = typeSelect.value;

        document.getElementById('mcqBox').style.display =
            type === 'mcq' ? 'block' : 'none';

        document.getElementById('tfBox').style.display =
            type === 'true_false' ? 'block' : 'none';

        document.getElementById('shortBox').style.display =
            type === 'short_answer' ? 'block' : 'none';
    }

    typeSelect.addEventListener('change', updateQuestionFields);
    updateQuestionFields();
</script>

</body>
</html>
