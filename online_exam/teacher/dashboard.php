
<?php

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/auth.php";

$user = requireRole($pdo, 'teacher');
$teacherId = (int)$user['user_id'];

// Get all exams created by this teacher
$stmt = $pdo->prepare(
    "SELECT
        e.exam_id,
        e.title,
        e.status,
        e.start_time,
        e.end_time,
        e.duration_minutes,
        s.subject_name,
        (
            SELECT COUNT(*)
            FROM exam_questions eq
            WHERE eq.exam_id = e.exam_id
        ) AS question_count
     FROM exams e
     JOIN subjects s
        ON s.subject_id = e.subject_id
     WHERE e.created_by = ?
     ORDER BY e.exam_id DESC"
);

$stmt->execute([$teacherId]);
$exams = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalExams = count($exams);

// Total questions created by teacher
$stmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM questions
     WHERE created_by = ?"
);

$stmt->execute([$teacherId]);
$totalQuestions = (int)$stmt->fetchColumn();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Teacher Dashboard</title>

    <link rel="stylesheet"
          href="../assets/css/style.css">
</head>

<body>

<div class="container">

    <div class="header">

        <h1>Teacher Dashboard</h1>

        <form method="POST"
              action="../auth/logout.php">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= escapeHtml(csrfToken()) ?>">

            <button class="btn-danger" type="submit">
                Logout
            </button>

        </form>
    </div>

    <div class="card">

        <h2>
            Welcome, <?= escapeHtml($user['name']) ?>!
        </h2>

        <p>Role: Teacher</p>
        <p>Email: <?= escapeHtml($user['email']) ?></p>

    </div>


<!-- Teacher Actions -->
<div style="margin: 20px 0; display: flex;
            gap: 10px; flex-wrap: wrap;">

    <a href="questions.php" class="btn">
        Manage Question Bank
    </a>

    <a href="exams.php" class="btn">
        Create / Manage Exams
    </a>

    <a href="results.php" class="btn">
        Results & Grading
    </a>
    <a href="reports.php" class="btn">
    Performance Reports
</a>

</div>


    <!-- Statistics -->
    <div class="grid">

        <div class="card">
            <h3>My Exams</h3>
            <div class="metric">
                <?= $totalExams ?>
            </div>
        </div>

        <div class="card">
            <h3>Question Bank</h3>
            <div class="metric">
                <?= $totalQuestions ?>
            </div>
        </div>

    </div>

    <!-- Exam List -->
    <div class="card" style="margin-top: 25px;">

        <h2>My Created Exams</h2>

        <?php if (empty($exams)): ?>

            <p class="muted">
                You have not created any exams yet.
            </p>

        <?php else: ?>

            <?php foreach ($exams as $exam): ?>

                <div style="
                    padding: 20px 0;
                    border-bottom: 1px solid #e2e8f0;
                ">

                    <h3>
                        <?= escapeHtml($exam['title']) ?>
                    </h3>

                    <p>
                        <strong>Subject:</strong>
                        <?= escapeHtml($exam['subject_name']) ?>
                    </p>

                    <p>
                        <strong>Status:</strong>
                        <?= escapeHtml(ucfirst($exam['status'])) ?>
                    </p>

                    <p>
                        <strong>Questions:</strong>
                        <?= (int)$exam['question_count'] ?>
                    </p>

                    <p>
                        <strong>Duration:</strong>
                        <?= (int)$exam['duration_minutes'] ?>
                        minutes
                    </p>

                    <p>
                        <strong>Start:</strong>
                        <?= escapeHtml($exam['start_time']) ?>
                    </p>

                    <p>
                        <strong>End:</strong>
                        <?= escapeHtml($exam['end_time']) ?>
                    </p>

                    <a class="btn"
                       href="assign_questions.php?exam_id=<?= (int)$exam['exam_id'] ?>">

                        <?= $exam['status'] === 'draft'
                            ? 'Assign Questions / Publish'
                            : 'View Exam Questions' ?>

                    </a>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </div>

</div>

</body>
</html>
