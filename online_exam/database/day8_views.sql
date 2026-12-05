-- DAY 8: SQL JOIN, VIEW, Performance Reports & Merit List
-- Select online_exam_db in phpMyAdmin BEFORE running this script.
-- Uses the 13 existing tables. No tables are dropped or changed.

-- 1) INNER JOIN users, enrollments, exams, subjects, attempts
--    LEFT JOIN results: attempts with pending/no result remain visible.
CREATE OR REPLACE VIEW vw_exam_result_details AS
SELECT
    e.exam_id,
    e.created_by AS teacher_id,
    e.title AS exam_title,
    s.subject_name,
    en.enrollment_id,
    en.student_id,
    u.name AS student_name,
    u.email AS student_email,
    a.attempt_id,
    a.status AS attempt_status,
    a.started_at,
    a.submitted_at,
    r.result_id,
    r.result_status,
    r.total_marks,
    r.obtained_marks,
    r.published_at,
    CASE
        WHEN r.result_status IN ('pass', 'fail')
         AND r.published_at IS NOT NULL
         AND r.total_marks > 0
        THEN ROUND(100 * r.obtained_marks / r.total_marks, 2)
        ELSE NULL
    END AS score_percent
FROM attempts a
JOIN enrollments en ON en.enrollment_id = a.enrollment_id
JOIN users u ON u.user_id = en.student_id
JOIN exams e ON e.exam_id = en.exam_id
JOIN subjects s ON s.subject_id = e.subject_id
LEFT JOIN results r ON r.attempt_id = a.attempt_id;

-- 2) Aggregate report. Exams with zero enrollments/attempts are INCLUDED.
CREATE OR REPLACE VIEW vw_exam_performance AS
SELECT
    e.exam_id,
    e.created_by AS teacher_id,
    e.title AS exam_title,
    e.status AS exam_status,
    s.subject_name,
    COUNT(DISTINCT CASE WHEN en.status = 'enrolled' THEN en.enrollment_id END) AS enrolled_students,
    COUNT(DISTINCT a.attempt_id) AS total_attempts,
    COUNT(DISTINCT CASE
        WHEN a.status IN ('submitted','auto_submitted')
        THEN a.attempt_id END) AS submitted_attempts,
    COUNT(DISTINCT CASE
        WHEN r.result_status = 'pending'
        THEN r.result_id END) AS pending_results,
    COUNT(DISTINCT CASE
        WHEN r.result_status IN ('pass','fail')
         AND r.published_at IS NOT NULL
        THEN r.result_id END) AS published_results,
    COUNT(DISTINCT CASE
        WHEN r.result_status = 'pass'
         AND r.published_at IS NOT NULL
        THEN r.result_id END) AS pass_count,
    COUNT(DISTINCT CASE
        WHEN r.result_status = 'fail'
         AND r.published_at IS NOT NULL
        THEN r.result_id END) AS fail_count,
    ROUND(AVG(CASE
        WHEN r.result_status IN ('pass','fail')
         AND r.published_at IS NOT NULL
        THEN r.obtained_marks END), 2) AS average_marks,
    ROUND(AVG(CASE
        WHEN r.result_status IN ('pass','fail')
         AND r.published_at IS NOT NULL
         AND r.total_marks > 0
        THEN 100 * r.obtained_marks / r.total_marks END), 2) AS average_percent,
    MAX(CASE
        WHEN r.result_status IN ('pass','fail')
         AND r.published_at IS NOT NULL
        THEN r.obtained_marks END) AS highest_marks,
    MIN(CASE
        WHEN r.result_status IN ('pass','fail')
         AND r.published_at IS NOT NULL
        THEN r.obtained_marks END) AS lowest_marks,
    ROUND(
        100 * COUNT(DISTINCT CASE
            WHEN r.result_status = 'pass'
             AND r.published_at IS NOT NULL
            THEN r.result_id END)
        / NULLIF(COUNT(DISTINCT CASE
            WHEN r.result_status IN ('pass','fail')
             AND r.published_at IS NOT NULL
            THEN r.result_id END), 0),
    2) AS pass_rate
FROM exams e
JOIN subjects s ON s.subject_id = e.subject_id
LEFT JOIN enrollments en ON en.exam_id = e.exam_id
LEFT JOIN attempts a ON a.enrollment_id = en.enrollment_id
LEFT JOIN results r ON r.attempt_id = a.attempt_id
GROUP BY e.exam_id, e.created_by, e.title, e.status, s.subject_name;

-- 3) DENSE_RANK: equal marks share the same merit position.
-- Only FINAL, published, submitted/auto-submitted results receive ranks.
CREATE OR REPLACE VIEW vw_exam_merit_list AS
SELECT
    DENSE_RANK() OVER (
        PARTITION BY d.exam_id
        ORDER BY d.obtained_marks DESC
    ) AS merit_rank,
    d.exam_id,
    d.teacher_id,
    d.exam_title,
    d.subject_name,
    d.attempt_id,
    d.student_id,
    d.student_name,
    d.student_email,
    d.obtained_marks,
    d.total_marks,
    d.score_percent,
    d.result_status,
    d.published_at
FROM vw_exam_result_details d
WHERE d.attempt_status IN ('submitted','auto_submitted')
  AND d.result_status IN ('pass','fail')
  AND d.published_at IS NOT NULL;
