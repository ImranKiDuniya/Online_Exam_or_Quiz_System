
<?php

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/auth.php";

$user = requireRole($pdo, 'teacher');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit("Method Not Allowed");
}

if (!validCsrf($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit("Invalid request");
}

$questionId = filter_var(
    $_POST['question_id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$questionId || $questionId < 1) {
    http_response_code(400);
    exit("Invalid Question ID");
}

try {
    $pdo->beginTransaction();

    // Verify ownership
    $stmt = $pdo->prepare(
        "SELECT question_id
         FROM questions
         WHERE question_id = ? AND created_by = ?
         FOR UPDATE"
    );

    $stmt->execute([
        $questionId,
        $user['user_id']
    ]);

    if (!$stmt->fetch()) {
        throw new RuntimeException(
            "Question not found or access denied."
        );
    }

    // Check whether question is in use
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
            "This question is already in use."
        );
    }

    // Delete question
    $stmt = $pdo->prepare(
        "DELETE FROM questions
         WHERE question_id = ? AND created_by = ?"
    );

    $stmt->execute([
        $questionId,
        $user['user_id']
    ]);

    $pdo->commit();

    header("Location: questions.php?success=deleted");
    exit;

} catch (RuntimeException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    header("Location: questions.php?error=used");
    exit;

} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    header("Location: questions.php?error=database");
    exit;
}
