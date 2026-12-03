-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3307
-- Generation Time: Dec 03, 2026 at 02:00 PM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.3.36

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `interntrack_db`
--
CREATE DATABASE IF NOT EXISTS `interntrack_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `interntrack_db`;

-- --------------------------------------------------------

--
-- Table structure for table `accounts`
--

CREATE TABLE `accounts` (
  `account_id` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('Student','Employer') NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `accounts`
--

INSERT INTO `accounts` (`account_id`, `email`, `password_hash`, `role`, `created_at`) VALUES
(1, 'hr.megaworld@example.test', '$2y$10$HywTpqHQqCq3SbM5BL1JReylQwLd5.w.OXZAbxe8ZwSbw.rtWZSo2', 'Employer', '2026-12-03 20:36:45'),
(2, 'careers.globe@example.test', '$2y$10$HywTpqHQqCq3SbM5BL1JReylQwLd5.w.OXZAbxe8ZwSbw.rtWZSo2', 'Employer', '2026-12-03 20:36:45'),
(3, 'hr.smart@example.test', '$2y$10$HywTpqHQqCq3SbM5BL1JReylQwLd5.w.OXZAbxe8ZwSbw.rtWZSo2', 'Employer', '2026-12-03 20:36:45'),
(4, 'jobs.jollibee@example.test', '$2y$10$HywTpqHQqCq3SbM5BL1JReylQwLd5.w.OXZAbxe8ZwSbw.rtWZSo2', 'Employer', '2026-12-03 20:36:45'),
(5, 'hr.sanmiguel@example.test', '$2y$10$HywTpqHQqCq3SbM5BL1JReylQwLd5.w.OXZAbxe8ZwSbw.rtWZSo2', 'Employer', '2026-12-03 20:36:45'),
(6, 'hr.bdo@example.test', '$2y$10$HywTpqHQqCq3SbM5BL1JReylQwLd5.w.OXZAbxe8ZwSbw.rtWZSo2', 'Employer', '2026-12-03 20:36:45'),
(7, 'juan.cruz@example.test', '$2y$10$HywTpqHQqCq3SbM5BL1JReylQwLd5.w.OXZAbxe8ZwSbw.rtWZSo2', 'Student', '2026-12-03 20:36:45'),
(8, 'maria.santos@example.test', '$2y$10$HywTpqHQqCq3SbM5BL1JReylQwLd5.w.OXZAbxe8ZwSbw.rtWZSo2', 'Student', '2026-12-03 20:36:45'),
(9, 'ana.reyes@example.test', '$2y$10$HywTpqHQqCq3SbM5BL1JReylQwLd5.w.OXZAbxe8ZwSbw.rtWZSo2', 'Student', '2026-12-03 20:36:45'),
(10, 'ben.delosantos@example.test', '$2y$10$HywTpqHQqCq3SbM5BL1JReylQwLd5.w.OXZAbxe8ZwSbw.rtWZSo2', 'Student', '2026-12-03 20:36:45'),
(11, 'chris.yap@example.test', '$2y$10$HywTpqHQqCq3SbM5BL1JReylQwLd5.w.OXZAbxe8ZwSbw.rtWZSo2', 'Student', '2026-12-03 20:36:45');

-- --------------------------------------------------------

--
-- Table structure for table `applications`
--

CREATE TABLE `applications` (
  `application_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `position_id` int(11) NOT NULL,
  `resume_path` varchar(255) NOT NULL,
  `date_applied` datetime NOT NULL DEFAULT current_timestamp(),
  `current_status` enum('Applied','Interview/Exam','Accepted','Rejected','Withdrawn') NOT NULL DEFAULT 'Applied',
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `applications`
--

INSERT INTO `applications` (`application_id`, `student_id`, `position_id`, `resume_path`, `date_applied`, `current_status`, `notes`) VALUES
(1, 7, 1, 'resumes/e679c0fa1878916a11abeeb41252f170.pdf', '2026-12-03 20:36:45', 'Applied', NULL),
(2, 8, 1, 'resumes/16f2737276193377e6588ed1877a3212.pdf', '2026-12-03 20:36:45', 'Interview/Exam', NULL),
(3, 9, 2, 'resumes/8a28121aa2ee3cf0cabb2a02a82780ca.pdf', '2026-12-03 20:36:45', 'Applied', NULL),
(4, 10, 5, 'resumes/dccb1f12ec470bb624185cf9573f109f.pdf', '2026-12-03 20:36:45', 'Accepted', NULL),
(5, 11, 6, 'resumes/5aab3d1039eabc55c9f19cd7f4857528.pdf', '2026-12-03 20:36:45', 'Interview/Exam', NULL),
(6, 7, 9, 'resumes/02759e1989ab682822cb432b5c5438ca.pdf', '2026-12-03 20:36:45', 'Rejected', NULL),
(7, 8, 10, 'resumes/74828c44c26554017eaa698a6a0858bc.pdf', '2026-12-03 20:36:45', 'Withdrawn', NULL),
(8, 9, 13, 'resumes/915dd6a234da439942b7edfc979b9e87.pdf', '2026-12-03 20:36:45', 'Applied', NULL),
(9, 10, 14, 'resumes/2b3c8f4a6be424082b4be92bac93ee72.pdf', '2026-12-03 20:36:45', 'Accepted', NULL),
(10, 11, 15, 'resumes/2a9fd24f0beb4688a3fe2eae3ecda437.pdf', '2026-12-03 20:36:45', 'Rejected', NULL),
(11, 7, 19, 'resumes/42c2fee60def0caa3ed2cda685d0c2d6.pdf', '2026-12-03 20:36:45', 'Interview/Exam', NULL),
(12, 8, 20, 'resumes/abd22c2d81723b491cb26110cdaf034d.pdf', '2026-12-03 20:36:45', 'Withdrawn', NULL),
(13, 9, 23, 'resumes/e559b508b4abfa2fa1de854959e50c66.pdf', '2026-12-03 20:36:45', 'Applied', NULL),
(14, 10, 24, 'resumes/1904ace65ea9810537cff80aa4f8c242.pdf', '2026-12-03 20:36:45', 'Accepted', NULL),
(15, 11, 25, 'resumes/24ea5d694b67b3de152e3264101dd92d.pdf', '2026-12-03 20:36:45', 'Rejected', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `employers`
--

CREATE TABLE `employers` (
  `account_id` int(11) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `job_title` varchar(80) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `company_name` varchar(100) NOT NULL,
  `industry` varchar(60) DEFAULT NULL,
  `location` varchar(100) DEFAULT NULL,
  `website` varchar(150) DEFAULT NULL,
  `is_verified` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employers`
--

INSERT INTO `employers` (`account_id`, `first_name`, `last_name`, `job_title`, `phone`, `company_name`, `industry`, `location`, `website`, `is_verified`) VALUES
(1, 'MARIA', 'SANTOS', 'HR MANAGER', '0917 100 0001', 'MEGAWORLD CORPORATION', 'Real Estate', 'Makati City', 'https://www.megaworld.example.com', 1),
(2, 'JOSE', 'CRUZ', 'TALENT ACQUISITION HEAD', '0917 100 0002', 'GLOBE TELECOM INC.', 'Telecommunications', 'Bonifacio Global City', 'https://www.globe.example.com', 1),
(3, 'ANA', 'REYES', 'RECRUITMENT LEAD', '0917 100 0003', 'SMART COMMUNICATIONS INC.', 'Telecommunications', 'Mandaluyong City', 'https://www.smart.example.com', 1),
(4, 'PEDRO', 'BAUTISTA', 'HR OFFICER', '0917 100 0004', 'JOLLIBEE FOODS CORPORATION', 'Food and Beverage', 'Quezon City', 'https://www.jollibee.example.com', 1),
(5, 'LIZA', 'MENDOZA', 'HR SPECIALIST', '0917 100 0005', 'SAN MIGUEL CORPORATION', 'Conglomerate', 'Manila', 'https://www.sanmiguel.example.com', 0),
(6, 'RIZAL', 'SANTOS', 'RECRUITER', '0917 100 0006', 'BDO UNIBANK INC.', 'Banking', 'Makati City', 'https://www.bdo.example.com', 0);

-- --------------------------------------------------------

--
-- Table structure for table `positions`
--

CREATE TABLE `positions` (
  `position_id` int(11) NOT NULL,
  `employer_id` int(11) NOT NULL,
  `position_title` varchar(70) NOT NULL,
  `position_type` enum('Voluntary Internship','Required Internship') NOT NULL DEFAULT 'Required Internship',
  `description` text DEFAULT NULL,
  `allowance` decimal(8,2) NOT NULL DEFAULT 0.00,
  `work_setup` enum('On-site','Remote','Hybrid') NOT NULL DEFAULT 'On-site',
  `application_deadline` date DEFAULT NULL,
  `is_open` tinyint(1) NOT NULL DEFAULT 1
) ;

--
-- Dumping data for table `positions`
--

INSERT INTO `positions` (`position_id`, `employer_id`, `position_title`, `position_type`, `description`, `allowance`, `work_setup`, `application_deadline`, `is_open`) VALUES
(1, 1, 'IT INTERN', 'Required Internship', 'Assist the IT team with internal tools.', 5000.00, 'On-site', NULL, 1),
(2, 1, 'MARKETING INTERN', 'Voluntary Internship', 'Support campaigns and social content.', 0.00, 'Hybrid', '2027-06-30', 1),
(3, 1, 'FINANCE INTERN', 'Required Internship', 'Help with reports and invoices.', 3000.00, 'On-site', '2020-05-01', 1),
(4, 1, 'HR INTERN', 'Voluntary Internship', 'Closed: applicant already hired.', 0.00, 'On-site', NULL, 0),
(5, 2, 'NETWORK ENGINEER INTERN', 'Required Internship', 'Learn network operations.', 6000.00, 'On-site', '2027-08-15', 1),
(6, 2, 'DATA ANALYST INTERN', 'Required Internship', 'Build simple dashboards.', 4500.00, 'Remote', NULL, 1),
(7, 2, 'CUSTOMER EXPERIENCE INTERN', 'Voluntary Internship', 'Handle customer feedback.', 0.00, 'Remote', '2027-07-01', 1),
(8, 2, 'LEGAL INTERN', 'Required Internship', 'Past deadline example.', 0.00, 'Hybrid', '2020-03-10', 1),
(9, 3, 'MOBILE DEVELOPER INTERN', 'Required Internship', 'Work on a small Android feature.', 7000.00, 'Hybrid', '2027-09-30', 1),
(10, 3, 'CONTENT WRITER INTERN', 'Voluntary Internship', 'Write short product articles.', 0.00, 'Remote', NULL, 1),
(11, 3, 'QA TESTER INTERN', 'Required Internship', 'Write and run test cases.', 3500.00, 'On-site', '2027-05-20', 1),
(12, 3, 'OPERATIONS INTERN', 'Required Internship', 'Closed position example.', 0.00, 'On-site', NULL, 0),
(13, 4, 'KITCHEN OPERATIONS INTERN', 'Required Internship', 'Learn restaurant operations.', 4000.00, 'On-site', '2027-10-01', 1),
(14, 4, 'SOCIAL MEDIA INTERN', 'Voluntary Internship', 'Schedule and review posts.', 0.00, 'Remote', NULL, 1),
(15, 4, 'SUPPLY CHAIN INTERN', 'Required Internship', 'Track deliveries and stock.', 5500.00, 'Hybrid', '2027-11-15', 1),
(16, 5, 'ACCOUNTING INTERN', 'Required Internship', 'Unverified employer example.', 2500.00, 'On-site', NULL, 1),
(17, 5, 'ADMIN SUPPORT INTERN', 'Voluntary Internship', 'Past deadline, unverified.', 0.00, 'On-site', '2020-02-01', 1),
(18, 5, 'IT SUPPORT INTERN', 'Required Internship', 'Helpdesk shadowing.', 3000.00, 'Hybrid', '2027-12-01', 1),
(19, 6, 'BANKING OPERATIONS INTERN', 'Required Internship', 'Learn branch processes.', 6500.00, 'On-site', '2027-07-31', 1),
(20, 6, 'RISK ANALYST INTERN', 'Required Internship', 'Review simple risk reports.', 0.00, 'Remote', NULL, 1),
(21, 6, 'BRAND DESIGN INTERN', 'Voluntary Internship', 'Create light design assets.', 0.00, 'Hybrid', '2027-08-01', 1),
(22, 6, 'DATA ENTRY INTERN', 'Required Internship', 'Closed, unverified employer.', 2000.00, 'On-site', NULL, 0),
(23, 1, 'UX RESEARCH INTERN', 'Voluntary Internship', 'Interview users and summarise.', 0.00, 'Remote', '2027-10-10', 1),
(24, 2, 'CLOUD INTERN', 'Required Internship', 'Assist with cloud monitoring.', 5000.00, 'Remote', NULL, 1),
(25, 4, 'LOGISTICS INTERN', 'Required Internship', 'No allowance example.', 0.00, 'On-site', '2027-09-01', 1);

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `account_id` int(11) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `course` varchar(10) NOT NULL,
  `year_level` enum('1st','2nd','3rd','4th','5th') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`account_id`, `first_name`, `last_name`, `phone`, `course`, `year_level`) VALUES
(7, 'JUAN', 'CRUZ', '0917 200 0001', 'BSIT', '3rd'),
(8, 'MARIA', 'SANTOS', '0917 200 0002', 'BSBA', '4th'),
(9, 'ANA', 'REYES', '0917 200 0003', 'BSIT', '2nd'),
(10, 'BEN', 'DELOS SANTOS', '0917 200 0004', 'BSCSE', '3rd'),
(11, 'CHRIS', 'YAP', '0917 200 0005', 'BSIT', '5th');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `accounts`
--
ALTER TABLE `accounts`
  ADD PRIMARY KEY (`account_id`),
  ADD UNIQUE KEY `uq_accounts_email` (`email`);

--
-- Indexes for table `applications`
--
ALTER TABLE `applications`
  ADD PRIMARY KEY (`application_id`),
  ADD UNIQUE KEY `uq_student_position` (`student_id`,`position_id`),
  ADD KEY `fk_applications_position` (`position_id`);

--
-- Indexes for table `employers`
--
ALTER TABLE `employers`
  ADD PRIMARY KEY (`account_id`);

--
-- Indexes for table `positions`
--
ALTER TABLE `positions`
  ADD PRIMARY KEY (`position_id`),
  ADD KEY `fk_positions_employer` (`employer_id`),
  ADD KEY `idx_positions_browse` (`is_open`,`application_deadline`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`account_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `accounts`
--
ALTER TABLE `accounts`
  MODIFY `account_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `applications`
--
ALTER TABLE `applications`
  MODIFY `application_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `positions`
--
ALTER TABLE `positions`
  MODIFY `position_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `applications`
--
ALTER TABLE `applications`
  ADD CONSTRAINT `fk_applications_position` FOREIGN KEY (`position_id`) REFERENCES `positions` (`position_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_applications_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`account_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `employers`
--
ALTER TABLE `employers`
  ADD CONSTRAINT `fk_employers_account` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`account_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `positions`
--
ALTER TABLE `positions`
  ADD CONSTRAINT `fk_positions_employer` FOREIGN KEY (`employer_id`) REFERENCES `employers` (`account_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `students`
--
ALTER TABLE `students`
  ADD CONSTRAINT `fk_students_account` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`account_id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
