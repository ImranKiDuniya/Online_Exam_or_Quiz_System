
<?php

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/auth.php";

date_default_timezone_set('Asia/Dhaka');

// Only students can access this dashboard
$user = requireRole($pdo, 'student');

$studentId = (int)$user['user_id'];

// Get enrolled exams from the database
$stmt = $pdo->prepare(
    "SELECT
        e.exam_id,
        e.title,
        e.start_time,
        e.end_time,
        e.duration_minutes,
        e.status
     FROM enrollments en
     INNER JOIN exams e
         ON en.exam_id = e.exam_id
     WHERE en.student_id = ?
       AND en.status = 'enrolled'
     ORDER BY e.start_time ASC"
);

$stmt->execute([$studentId]);

$myExams = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalExams = count($myExams);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Student Dashboard - Online Exam System</title>

    <link rel="stylesheet"
          href="../assets/css/style.css">
</head>

<body>

<div class="container">

    <!-- Header -->
    <div class="header">

        <h1>Student Dashboard</h1>

        <form method="POST"
              action="../auth/logout.php">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= escapeHtml(csrfToken()) ?>">

            <button type="submit" class="btn-danger">
                Logout
            </button>

        </form>

    </div>

    <!-- Student Profile -->
    <div class="card">

        <h2>
            Welcome,
            <?= escapeHtml($user['name']) ?>!
        </h2>

        <p>
            <strong>Email:</strong>
            <?= escapeHtml($user['email']) ?>
        </p>

        <p>
            <strong>Role:</strong> Student
        </p>

    </div>



<!-- Student Exam Enrollment & Results -->
<div style="margin: 20px 0; display: flex;
            gap: 10px; flex-wrap: wrap;">

    <a href="exams.php" class="btn">
        Browse & Enroll in Exams
    </a>

    <a href="results.php" class="btn">
        My Results
    </a>

</div>

    <!-- Dashboard Cards -->
    <div class="grid">

        <!-- Enrolled Exams Count -->
        <div class="card">

            <h3>Enrolled Exams</h3>

            <div class="metric">
                <?= $totalExams ?>
            </div>

            <p class="muted">
                Total exams you have enrolled in.
            </p>

        </div>


        <!-- My Exams -->
        <div class="card">

            <h3>My Exams</h3>

            <?php if (empty($myExams)): ?>

                <p class="muted">
                    You have not enrolled in any exams yet.
                </p>

            <?php else: ?>

                <?php foreach ($myExams as $exam): ?>

                    <div style="
                        padding: 10px 0;
                        border-bottom: 1px solid #e2e8f0;
                    ">

                        <h4>
                            <?= escapeHtml($exam['title']) ?>
                        </h4>

                        <p class="muted">

                            Start:
                            <?= date(
                                'd M Y, h:i A',
                                strtotime($exam['start_time'])
                            ) ?>

                        </p>

                        <p class="muted">

                            Duration:
                            <?= (int)$exam['duration_minutes'] ?>
                            minutes

                        </p>

                        <p>
                            Status:
                            <?= escapeHtml(
                                ucfirst($exam['status'])
                            ) ?>
                        </p>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>


        <!-- My Results -->
        <div class="card">

            <h3>My Results</h3>

            <p class="muted">
                Your exam results will appear here
                after the result system is completed.
            </p>

        </div>

    </div>

</div>

</body>
</html>
