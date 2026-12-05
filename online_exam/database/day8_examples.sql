-- READ-ONLY SQL demonstrations for CSTE 2201 Project Viva.
-- Run only AFTER day8_views.sql, in the online_exam_db database.

-- INNER JOIN: Student -> Enrollment -> Exam
SELECT u.name AS student, e.title AS exam, en.status AS enrollment_status
FROM enrollments en
INNER JOIN users u ON u.user_id = en.student_id
INNER JOIN exams e ON e.exam_id = en.exam_id
ORDER BY e.title, u.name;

-- LEFT JOIN: Exams with NO enrollment are still listed.
SELECT e.exam_id, e.title, COUNT(en.enrollment_id) AS enrollment_count
FROM exams e
LEFT JOIN enrollments en ON en.exam_id = e.exam_id
GROUP BY e.exam_id, e.title
ORDER BY e.exam_id;

-- JOIN-based result details (including attempts without a published result).
SELECT exam_title, student_name, attempt_status, result_status,
       obtained_marks, total_marks, score_percent
FROM vw_exam_result_details
ORDER BY exam_id, attempt_id;

-- GROUP BY + aggregate functions (AVG, COUNT, MAX, MIN).
SELECT exam_title, enrolled_students, submitted_attempts,
       pending_results, published_results, pass_count, fail_count,
       average_marks, average_percent, highest_marks,
       lowest_marks, pass_rate
FROM vw_exam_performance
ORDER BY exam_id;

-- DENSE_RANK and published-only merit list; tied scores share rank.
SELECT exam_title, merit_rank, student_name,
       obtained_marks, total_marks, result_status
FROM vw_exam_merit_list
ORDER BY exam_id, merit_rank, student_name;
