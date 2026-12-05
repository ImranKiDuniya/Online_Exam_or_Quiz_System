
<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

$user = requireRole($pdo, 'teacher');

$error = '';
$topicName = '';
$subjectId = 0;

// Load subjects
$subjects = $pdo->query(
    "SELECT subject_id, subject_name
     FROM subjects
     ORDER BY subject_name"
)->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $subjectId = filter_var(
        $_POST['subject_id'] ?? null,
        FILTER_VALIDATE_INT
    ) ?: 0;

    $topicName = trim($_POST['topic_name'] ?? '');

    if (!validCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid request.';

    } elseif ($subjectId < 1 || $topicName === '') {
        $error = 'All fields are required.';

    } elseif (mb_strlen($topicName, 'UTF-8') > 100) {
        $error = 'Topic name is too long.';

    } else {

        try {

            // Verify subject exists
            $stmt = $pdo->prepare(
                "SELECT subject_id
                 FROM subjects
                 WHERE subject_id = ?"
            );

            $stmt->execute([$subjectId]);

            if (!$stmt->fetchColumn()) {
                $error = 'Invalid subject selected.';
            } else {

                $stmt = $pdo->prepare(
                    "INSERT INTO topics
                     (subject_id, topic_name)
                     VALUES (?, ?)"
                );

                $stmt->execute([
                    $subjectId,
                    $topicName
                ]);

                header(
                    'Location: questions.php?topic_added=1'
                );
                exit;
            }

        } catch (PDOException $e) {

            if (($e->errorInfo[1] ?? 0) == 1062) {
                $error = 'This topic already exists.';
            } else {
                error_log($e->getMessage());
                $error = 'Failed to add topic.';
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Add New Topic</title>

    <link rel="stylesheet"
          href="../assets/css/style.css">
</head>

<body>

<div class="container">

    <div class="card" style="max-width: 550px; margin: auto;">

        <h2>Add New Topic</h2>

        <p class="muted">
            Select a subject and enter a topic name.
        </p>

        <?php if ($error): ?>
            <p class="error">
                <?= escapeHtml($error) ?>
            </p>
        <?php endif; ?>

        <form method="POST">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= escapeHtml(csrfToken()) ?>">

            <label>Select Subject</label>

            <select name="subject_id"
                    required
                    style="width:100%; padding:12px; margin:10px 0 20px;">

                <option value="">Select Subject</option>

                <?php foreach ($subjects as $subject): ?>

                    <option
                        value="<?= (int)$subject['subject_id'] ?>"
                        <?= $subjectId === (int)$subject['subject_id']
                            ? 'selected' : '' ?>>

                        <?= escapeHtml($subject['subject_name']) ?>

                    </option>

                <?php endforeach; ?>

            </select>

            <label>Topic Name</label>

            <input type="text"
                   name="topic_name"
                   maxlength="100"
                   placeholder="Enter topic name"
                   value="<?= escapeHtml($topicName) ?>"
                   required>

            <button type="submit">
                Add Topic
            </button>

        </form>

        <p style="margin-top:20px;">
            <a href="questions.php">
                Back to Question Bank
            </a>
        </p>

    </div>

</div>

</body>
</html>
