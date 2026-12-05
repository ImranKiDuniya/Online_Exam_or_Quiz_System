-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 29, 2026 at 03:19 PM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `online_exam_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `log_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `answers`
--

CREATE TABLE `answers` (
  `answer_id` int(11) NOT NULL,
  `attempt_id` int(11) NOT NULL,
  `question_id` int(11) NOT NULL,
  `selected_option_id` int(11) DEFAULT NULL,
  `answer_text` text DEFAULT NULL,
  `awarded_marks` decimal(6,2) DEFAULT NULL,
  `answered_at` timestamp NULL DEFAULT current_timestamp(),
  `graded_at` datetime DEFAULT NULL
) ;

--
-- Dumping data for table `answers`
--

INSERT INTO `answers` (`answer_id`, `attempt_id`, `question_id`, `selected_option_id`, `answer_text`, `awarded_marks`, `answered_at`, `graded_at`) VALUES
(1, 1, 11, 20, NULL, 1.00, '2026-10-29 12:42:33', '2026-10-29 18:42:33'),
(2, 1, 9, 16, NULL, 0.00, '2026-10-29 12:42:33', '2026-10-29 18:42:33'),
(3, 1, 10, NULL, 'Computer process Instruction', 0.00, '2026-10-29 12:42:33', '2026-10-29 19:00:24'),
(8, 1, 8, NULL, 'I don\'t KNOW', 0.25, '2026-10-29 12:42:33', '2026-10-29 19:01:19'),
(14, 1, 7, NULL, 'ami \r\ntumi\r\namra\r\namader', 0.50, '2026-10-29 12:42:33', '2026-10-29 19:01:10');

-- --------------------------------------------------------

--
-- Table structure for table `attempts`
--

CREATE TABLE `attempts` (
  `attempt_id` int(11) NOT NULL,
  `enrollment_id` int(11) NOT NULL,
  `started_at` datetime NOT NULL DEFAULT current_timestamp(),
  `submitted_at` datetime DEFAULT NULL,
  `status` enum('in_progress','submitted','auto_submitted') NOT NULL DEFAULT 'in_progress'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `attempts`
--

INSERT INTO `attempts` (`attempt_id`, `enrollment_id`, `started_at`, `submitted_at`, `status`) VALUES
(1, 2, '2026-10-29 18:40:18', '2026-10-29 18:42:33', 'submitted');

-- --------------------------------------------------------

--
-- Table structure for table `enrollments`
--

CREATE TABLE `enrollments` (
  `enrollment_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `exam_id` int(11) NOT NULL,
  `enrolled_at` timestamp NULL DEFAULT current_timestamp(),
  `status` enum('enrolled','cancelled') NOT NULL DEFAULT 'enrolled'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `enrollments`
--

INSERT INTO `enrollments` (`enrollment_id`, `student_id`, `exam_id`, `enrolled_at`, `status`) VALUES
(1, 3, 1, '2026-10-28 09:29:29', 'enrolled'),
(2, 3, 5, '2026-10-29 12:37:17', 'enrolled');

-- --------------------------------------------------------

--
-- Table structure for table `exams`
--

CREATE TABLE `exams` (
  `exam_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `created_by` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `duration_minutes` int(11) NOT NULL,
  `passing_marks` decimal(6,2) NOT NULL,
  `start_time` datetime NOT NULL,
  `end_time` datetime NOT NULL,
  `status` enum('draft','published','closed') NOT NULL DEFAULT 'draft',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ;

--
-- Dumping data for table `exams`
--

INSERT INTO `exams` (`exam_id`, `subject_id`, `created_by`, `title`, `description`, `duration_minutes`, `passing_marks`, `start_time`, `end_time`, `status`, `created_at`) VALUES
(1, 1, 4, 'DBMS CT-1', 'I love you', 5, 5.00, '2026-11-05 22:59:00', '2026-11-05 23:04:00', 'published', '2026-10-28 08:53:56'),
(2, 1, 4, 'DBMS CT-2', 'I miss you', 10, 10.00, '2026-11-06 02:10:00', '2026-11-07 08:05:00', 'draft', '2026-10-28 09:10:02'),
(3, 1, 4, 'DBMS CT-3', 'I hate you', 20, 5.00, '2026-11-09 18:13:00', '2026-11-11 18:12:00', 'draft', '2026-10-28 09:11:19'),
(4, 3, 4, 'CAO CT-1', '', 5, 5.00, '2026-10-29 18:25:00', '2026-10-30 18:24:00', 'draft', '2026-10-29 12:24:41'),
(5, 3, 4, 'CAO CT-2', '', 5, 5.00, '2026-10-29 18:40:00', '2026-10-30 18:25:00', 'published', '2026-10-29 12:26:17');

-- --------------------------------------------------------

--
-- Table structure for table `exam_questions`
--

CREATE TABLE `exam_questions` (
  `exam_question_id` int(11) NOT NULL,
  `exam_id` int(11) NOT NULL,
  `question_id` int(11) NOT NULL,
  `marks` decimal(6,2) NOT NULL DEFAULT 1.00,
  `question_order` int(11) NOT NULL
) ;

--
-- Dumping data for table `exam_questions`
--

INSERT INTO `exam_questions` (`exam_question_id`, `exam_id`, `question_id`, `marks`, `question_order`) VALUES
(1, 1, 5, 1.00, 1),
(2, 1, 4, 1.00, 2),
(3, 1, 3, 1.00, 3),
(4, 2, 5, 1.00, 1),
(5, 2, 1, 1.00, 2),
(6, 2, 2, 1.00, 3),
(7, 3, 1, 1.00, 1),
(8, 3, 3, 1.00, 2),
(9, 3, 5, 1.00, 3),
(10, 1, 2, 1.00, 4),
(11, 1, 1, 1.00, 5),
(12, 5, 11, 1.00, 1),
(13, 5, 10, 1.00, 2),
(14, 5, 9, 1.00, 3),
(15, 5, 8, 1.00, 4),
(16, 5, 7, 1.00, 5);

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `notification_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `exam_id` int(11) DEFAULT NULL,
  `title` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `notification_type` enum('exam_reminder','result','general') NOT NULL DEFAULT 'general',
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `questions`
--

CREATE TABLE `questions` (
  `question_id` int(11) NOT NULL,
  `topic_id` int(11) NOT NULL,
  `created_by` int(11) NOT NULL,
  `question_text` text NOT NULL,
  `question_type` enum('mcq','true_false','short_answer') NOT NULL,
  `difficulty` enum('easy','medium','hard') NOT NULL DEFAULT 'medium',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `questions`
--

INSERT INTO `questions` (`question_id`, `topic_id`, `created_by`, `question_text`, `question_type`, `difficulty`, `created_at`) VALUES
(1, 3, 4, 'What\'s the full form of SQL?', 'mcq', 'easy', '2026-10-28 08:31:03'),
(2, 6, 4, 'In the Relational Model, a row in a table is called:', 'mcq', 'medium', '2026-10-28 08:34:36'),
(3, 2, 4, 'Which of the following uniquely identifies each tuple in a relation?', 'mcq', 'medium', '2026-10-28 08:35:46'),
(4, 4, 4, 'A relation is in Second Normal Form (2NF) if it is in First Normal Form (1NF) and has no partial dependency of a non-prime attribute on any candidate key.', 'true_false', 'medium', '2026-10-28 08:36:57'),
(5, 5, 4, 'What is love?', 'short_answer', 'hard', '2026-10-28 08:37:30'),
(6, 5, 4, 'What is PK?', 'short_answer', 'medium', '2026-10-29 07:31:17'),
(7, 11, 4, 'Four main structural components of a computer-', 'short_answer', 'medium', '2026-10-29 12:32:12'),
(8, 11, 4, 'Define Moore\'s Law.', 'short_answer', 'easy', '2026-10-29 12:32:36'),
(9, 11, 4, 'MAR stands for--', 'mcq', 'easy', '2026-10-29 12:33:51'),
(10, 11, 4, 'What is CPI?', 'short_answer', 'medium', '2026-10-29 12:34:16'),
(11, 11, 4, 'Register is a high speed memory location inside the I/O', 'true_false', 'medium', '2026-10-29 12:36:09');

-- --------------------------------------------------------

--
-- Table structure for table `question_options`
--

CREATE TABLE `question_options` (
  `option_id` int(11) NOT NULL,
  `question_id` int(11) NOT NULL,
  `option_text` text NOT NULL,
  `is_correct` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `question_options`
--

INSERT INTO `question_options` (`option_id`, `question_id`, `option_text`, `is_correct`) VALUES
(1, 1, 'Standard Query Language', 1),
(2, 1, 'Special Query Language', 0),
(3, 1, 'Standard Quora Language', 0),
(4, 1, 'Standard Query Lifeline', 0),
(5, 2, 'Attribute', 0),
(6, 2, 'tuple', 1),
(7, 2, 'domain', 0),
(8, 2, 'degree', 0),
(9, 3, 'FK', 0),
(10, 3, 'CK', 0),
(11, 3, 'PK', 1),
(12, 3, 'Composite Attribute', 0),
(13, 4, 'True', 1),
(14, 4, 'False', 0),
(15, 9, 'Memory Address Registers', 1),
(16, 9, 'Memory Address Remote', 0),
(17, 9, 'Mobile Address Registers', 0),
(18, 9, 'Mobile Address Remote', 0),
(19, 11, 'True', 0),
(20, 11, 'False', 1);

-- --------------------------------------------------------

--
-- Table structure for table `results`
--

CREATE TABLE `results` (
  `result_id` int(11) NOT NULL,
  `attempt_id` int(11) NOT NULL,
  `total_marks` decimal(8,2) NOT NULL,
  `obtained_marks` decimal(8,2) NOT NULL,
  `result_status` enum('pending','pass','fail') NOT NULL DEFAULT 'pending',
  `published_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ;

--
-- Dumping data for table `results`
--

INSERT INTO `results` (`result_id`, `attempt_id`, `total_marks`, `obtained_marks`, `result_status`, `published_at`, `created_at`) VALUES
(1, 1, 5.00, 1.75, 'fail', '2026-10-29 19:01:19', '2026-10-29 12:42:33');

-- --------------------------------------------------------

--
-- Table structure for table `subjects`
--

CREATE TABLE `subjects` (
  `subject_id` int(11) NOT NULL,
  `subject_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subjects`
--

INSERT INTO `subjects` (`subject_id`, `subject_name`, `description`) VALUES
(1, 'Database Management System', 'DBMS course for CT-1, CT-2 and CT-3'),
(3, 'Computer Architecture & Organization', 'Registers, Logical Operation, Microprocessor'),
(4, 'Data Communication', 'OSI Layers, protocols and communication, ASK, PSK, FSK'),
(5, 'Signals & Systems', 'Fourier Transform, Laplace Transform, Frequency Domain Analysis'),
(6, 'Digital Electronics & Pulse Techniques', 'BJT, Timer IC, Multivibrator'),
(7, 'Statistics', 'PMF & PDF, Correlation, Regression');

-- --------------------------------------------------------

--
-- Table structure for table `topics`
--

CREATE TABLE `topics` (
  `topic_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `topic_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `topics`
--

INSERT INTO `topics` (`topic_id`, `subject_id`, `topic_name`) VALUES
(2, 1, 'ER Diagram'),
(1, 1, 'Introduction to DBMS'),
(5, 1, 'Keys and Relationships'),
(4, 1, 'Normalization'),
(6, 1, 'Relational Model'),
(3, 1, 'SQL Basics'),
(11, 3, 'Computer Architecture & Function, Moore\'s Law & Registers');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','teacher','student') NOT NULL DEFAULT 'student',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `name`, `email`, `password_hash`, `role`, `created_at`) VALUES
(1, 'Imran Hossain', 'kobirsingh101@gmail.com', '$2y$12$FkjuzDi8mvIdTTttJ9LDwu393GKAGRvfSHBXqxZYlB3dmtk20Q.ya', 'student', '2026-10-28 06:47:30'),
(2, 'Joy', 'joy@gmail.com', '$2y$12$836b8VxgCQVHYKWycw40MeHBiC730.JjPZWhIRk/PIiKakkHBSurC', 'student', '2026-10-28 06:49:29'),
(3, 'forhad', 'forhad@gmail.com', '$2y$12$ppk6HHR2t6DWRGE3wSrYwOK72J25ivgvfMj9X4OGtc6vfqEdYPbju', 'student', '2026-10-28 07:06:23'),
(4, 'teacher1', 'teacher1@gmail.com', '$2y$12$ZSN8zl.gJPUO0ltjXtDZTOAhFzMb5XcxpERe/nQ02EFBvFJ2s6w9W', 'teacher', '2026-10-28 07:14:45'),
(5, 'admin123', 'admin1@gmail.com', '$2y$12$eDZLu1OgUGWJxBJu0Jf1ROU5OLtAxJMNodx6iPDNDhKhmyzQDfGFi', 'admin', '2026-10-28 07:15:17');

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_exam_merit_list`
-- (See below for the actual view)
--
CREATE TABLE `vw_exam_merit_list` (
`merit_rank` bigint(21)
,`exam_id` int(11)
,`teacher_id` int(11)
,`exam_title` varchar(200)
,`subject_name` varchar(100)
,`attempt_id` int(11)
,`student_id` int(11)
,`student_name` varchar(100)
,`student_email` varchar(150)
,`obtained_marks` decimal(8,2)
,`total_marks` decimal(8,2)
,`score_percent` decimal(14,2)
,`result_status` enum('pending','pass','fail')
,`published_at` datetime
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_exam_performance`
-- (See below for the actual view)
--
CREATE TABLE `vw_exam_performance` (
`exam_id` int(11)
,`teacher_id` int(11)
,`exam_title` varchar(200)
,`exam_status` enum('draft','published','closed')
,`subject_name` varchar(100)
,`enrolled_students` bigint(21)
,`total_attempts` bigint(21)
,`submitted_attempts` bigint(21)
,`pending_results` bigint(21)
,`published_results` bigint(21)
,`pass_count` bigint(21)
,`fail_count` bigint(21)
,`average_marks` decimal(9,2)
,`average_percent` decimal(14,2)
,`highest_marks` decimal(8,2)
,`lowest_marks` decimal(8,2)
,`pass_rate` decimal(26,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_exam_result_details`
-- (See below for the actual view)
--
CREATE TABLE `vw_exam_result_details` (
`exam_id` int(11)
,`teacher_id` int(11)
,`exam_title` varchar(200)
,`subject_name` varchar(100)
,`enrollment_id` int(11)
,`student_id` int(11)
,`student_name` varchar(100)
,`student_email` varchar(150)
,`attempt_id` int(11)
,`attempt_status` enum('in_progress','submitted','auto_submitted')
,`started_at` datetime
,`submitted_at` datetime
,`result_id` int(11)
,`result_status` enum('pending','pass','fail')
,`total_marks` decimal(8,2)
,`obtained_marks` decimal(8,2)
,`published_at` datetime
,`score_percent` decimal(14,2)
);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `answers`
--
ALTER TABLE `answers`
  ADD PRIMARY KEY (`answer_id`),
  ADD UNIQUE KEY `attempt_id` (`attempt_id`,`question_id`),
  ADD KEY `question_id` (`question_id`),
  ADD KEY `selected_option_id` (`selected_option_id`);

--
-- Indexes for table `attempts`
--
ALTER TABLE `attempts`
  ADD PRIMARY KEY (`attempt_id`),
  ADD UNIQUE KEY `enrollment_id` (`enrollment_id`);

--
-- Indexes for table `enrollments`
--
ALTER TABLE `enrollments`
  ADD PRIMARY KEY (`enrollment_id`),
  ADD UNIQUE KEY `student_id` (`student_id`,`exam_id`),
  ADD KEY `exam_id` (`exam_id`);

--
-- Indexes for table `exams`
--
ALTER TABLE `exams`
  ADD PRIMARY KEY (`exam_id`),
  ADD KEY `subject_id` (`subject_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `exam_questions`
--
ALTER TABLE `exam_questions`
  ADD PRIMARY KEY (`exam_question_id`),
  ADD UNIQUE KEY `exam_id` (`exam_id`,`question_id`),
  ADD UNIQUE KEY `exam_id_2` (`exam_id`,`question_order`),
  ADD KEY `question_id` (`question_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `exam_id` (`exam_id`);

--
-- Indexes for table `questions`
--
ALTER TABLE `questions`
  ADD PRIMARY KEY (`question_id`),
  ADD KEY `topic_id` (`topic_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `question_options`
--
ALTER TABLE `question_options`
  ADD PRIMARY KEY (`option_id`),
  ADD KEY `question_id` (`question_id`);

--
-- Indexes for table `results`
--
ALTER TABLE `results`
  ADD PRIMARY KEY (`result_id`),
  ADD UNIQUE KEY `attempt_id` (`attempt_id`);

--
-- Indexes for table `subjects`
--
ALTER TABLE `subjects`
  ADD PRIMARY KEY (`subject_id`),
  ADD UNIQUE KEY `subject_name` (`subject_name`);

--
-- Indexes for table `topics`
--
ALTER TABLE `topics`
  ADD PRIMARY KEY (`topic_id`),
  ADD UNIQUE KEY `subject_id` (`subject_id`,`topic_name`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `answers`
--
ALTER TABLE `answers`
  MODIFY `answer_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `attempts`
--
ALTER TABLE `attempts`
  MODIFY `attempt_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `enrollments`
--
ALTER TABLE `enrollments`
  MODIFY `enrollment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `exams`
--
ALTER TABLE `exams`
  MODIFY `exam_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exam_questions`
--
ALTER TABLE `exam_questions`
  MODIFY `exam_question_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `notification_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `questions`
--
ALTER TABLE `questions`
  MODIFY `question_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `question_options`
--
ALTER TABLE `question_options`
  MODIFY `option_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `results`
--
ALTER TABLE `results`
  MODIFY `result_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `subjects`
--
ALTER TABLE `subjects`
  MODIFY `subject_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `topics`
--
ALTER TABLE `topics`
  MODIFY `topic_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

-- --------------------------------------------------------

--
-- Structure for view `vw_exam_merit_list`
--
DROP TABLE IF EXISTS `vw_exam_merit_list`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_exam_merit_list`  AS SELECT dense_rank() over ( partition by `d`.`exam_id` order by `d`.`obtained_marks` desc) AS `merit_rank`, `d`.`exam_id` AS `exam_id`, `d`.`teacher_id` AS `teacher_id`, `d`.`exam_title` AS `exam_title`, `d`.`subject_name` AS `subject_name`, `d`.`attempt_id` AS `attempt_id`, `d`.`student_id` AS `student_id`, `d`.`student_name` AS `student_name`, `d`.`student_email` AS `student_email`, `d`.`obtained_marks` AS `obtained_marks`, `d`.`total_marks` AS `total_marks`, `d`.`score_percent` AS `score_percent`, `d`.`result_status` AS `result_status`, `d`.`published_at` AS `published_at` FROM `vw_exam_result_details` AS `d` WHERE `d`.`attempt_status` in ('submitted','auto_submitted') AND `d`.`result_status` in ('pass','fail') AND `d`.`published_at` is not null ;

-- --------------------------------------------------------

--
-- Structure for view `vw_exam_performance`
--
DROP TABLE IF EXISTS `vw_exam_performance`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_exam_performance`  AS SELECT `e`.`exam_id` AS `exam_id`, `e`.`created_by` AS `teacher_id`, `e`.`title` AS `exam_title`, `e`.`status` AS `exam_status`, `s`.`subject_name` AS `subject_name`, count(distinct case when `en`.`status` = 'enrolled' then `en`.`enrollment_id` end) AS `enrolled_students`, count(distinct `a`.`attempt_id`) AS `total_attempts`, count(distinct case when `a`.`status` in ('submitted','auto_submitted') then `a`.`attempt_id` end) AS `submitted_attempts`, count(distinct case when `r`.`result_status` = 'pending' then `r`.`result_id` end) AS `pending_results`, count(distinct case when `r`.`result_status` in ('pass','fail') and `r`.`published_at` is not null then `r`.`result_id` end) AS `published_results`, count(distinct case when `r`.`result_status` = 'pass' and `r`.`published_at` is not null then `r`.`result_id` end) AS `pass_count`, count(distinct case when `r`.`result_status` = 'fail' and `r`.`published_at` is not null then `r`.`result_id` end) AS `fail_count`, round(avg(case when `r`.`result_status` in ('pass','fail') and `r`.`published_at` is not null then `r`.`obtained_marks` end),2) AS `average_marks`, round(avg(case when `r`.`result_status` in ('pass','fail') and `r`.`published_at` is not null and `r`.`total_marks` > 0 then 100 * `r`.`obtained_marks` / `r`.`total_marks` end),2) AS `average_percent`, max(case when `r`.`result_status` in ('pass','fail') and `r`.`published_at` is not null then `r`.`obtained_marks` end) AS `highest_marks`, min(case when `r`.`result_status` in ('pass','fail') and `r`.`published_at` is not null then `r`.`obtained_marks` end) AS `lowest_marks`, round(100 * count(distinct case when `r`.`result_status` = 'pass' and `r`.`published_at` is not null then `r`.`result_id` end) / nullif(count(distinct case when `r`.`result_status` in ('pass','fail') and `r`.`published_at` is not null then `r`.`result_id` end),0),2) AS `pass_rate` FROM ((((`exams` `e` join `subjects` `s` on(`s`.`subject_id` = `e`.`subject_id`)) left join `enrollments` `en` on(`en`.`exam_id` = `e`.`exam_id`)) left join `attempts` `a` on(`a`.`enrollment_id` = `en`.`enrollment_id`)) left join `results` `r` on(`r`.`attempt_id` = `a`.`attempt_id`)) GROUP BY `e`.`exam_id`, `e`.`created_by`, `e`.`title`, `e`.`status`, `s`.`subject_name` ;

-- --------------------------------------------------------

--
-- Structure for view `vw_exam_result_details`
--
DROP TABLE IF EXISTS `vw_exam_result_details`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_exam_result_details`  AS SELECT `e`.`exam_id` AS `exam_id`, `e`.`created_by` AS `teacher_id`, `e`.`title` AS `exam_title`, `s`.`subject_name` AS `subject_name`, `en`.`enrollment_id` AS `enrollment_id`, `en`.`student_id` AS `student_id`, `u`.`name` AS `student_name`, `u`.`email` AS `student_email`, `a`.`attempt_id` AS `attempt_id`, `a`.`status` AS `attempt_status`, `a`.`started_at` AS `started_at`, `a`.`submitted_at` AS `submitted_at`, `r`.`result_id` AS `result_id`, `r`.`result_status` AS `result_status`, `r`.`total_marks` AS `total_marks`, `r`.`obtained_marks` AS `obtained_marks`, `r`.`published_at` AS `published_at`, CASE WHEN `r`.`result_status` in ('pass','fail') AND `r`.`published_at` is not null AND `r`.`total_marks` > 0 THEN round(100 * `r`.`obtained_marks` / `r`.`total_marks`,2) ELSE NULL END AS `score_percent` FROM (((((`attempts` `a` join `enrollments` `en` on(`en`.`enrollment_id` = `a`.`enrollment_id`)) join `users` `u` on(`u`.`user_id` = `en`.`student_id`)) join `exams` `e` on(`e`.`exam_id` = `en`.`exam_id`)) join `subjects` `s` on(`s`.`subject_id` = `e`.`subject_id`)) left join `results` `r` on(`r`.`attempt_id` = `a`.`attempt_id`)) ;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `answers`
--
ALTER TABLE `answers`
  ADD CONSTRAINT `answers_ibfk_1` FOREIGN KEY (`attempt_id`) REFERENCES `attempts` (`attempt_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `answers_ibfk_2` FOREIGN KEY (`question_id`) REFERENCES `questions` (`question_id`),
  ADD CONSTRAINT `answers_ibfk_3` FOREIGN KEY (`selected_option_id`) REFERENCES `question_options` (`option_id`);

--
-- Constraints for table `attempts`
--
ALTER TABLE `attempts`
  ADD CONSTRAINT `attempts_ibfk_1` FOREIGN KEY (`enrollment_id`) REFERENCES `enrollments` (`enrollment_id`) ON DELETE CASCADE;

--
-- Constraints for table `enrollments`
--
ALTER TABLE `enrollments`
  ADD CONSTRAINT `enrollments_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `enrollments_ibfk_2` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`exam_id`) ON DELETE CASCADE;

--
-- Constraints for table `exams`
--
ALTER TABLE `exams`
  ADD CONSTRAINT `exams_ibfk_1` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`subject_id`),
  ADD CONSTRAINT `exams_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `exam_questions`
--
ALTER TABLE `exam_questions`
  ADD CONSTRAINT `exam_questions_ibfk_1` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`exam_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `exam_questions_ibfk_2` FOREIGN KEY (`question_id`) REFERENCES `questions` (`question_id`);

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notifications_ibfk_2` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`exam_id`) ON DELETE SET NULL;

--
-- Constraints for table `questions`
--
ALTER TABLE `questions`
  ADD CONSTRAINT `questions_ibfk_1` FOREIGN KEY (`topic_id`) REFERENCES `topics` (`topic_id`),
  ADD CONSTRAINT `questions_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `question_options`
--
ALTER TABLE `question_options`
  ADD CONSTRAINT `question_options_ibfk_1` FOREIGN KEY (`question_id`) REFERENCES `questions` (`question_id`) ON DELETE CASCADE;

--
-- Constraints for table `results`
--
ALTER TABLE `results`
  ADD CONSTRAINT `results_ibfk_1` FOREIGN KEY (`attempt_id`) REFERENCES `attempts` (`attempt_id`) ON DELETE CASCADE;

--
-- Constraints for table `topics`
--
ALTER TABLE `topics`
  ADD CONSTRAINT `topics_ibfk_1` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`subject_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
