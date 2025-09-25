-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Sep 24, 2025 at 07:02 AM
-- Server version: 8.0.43
-- PHP Version: 8.3.14

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `montfort_erp`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

DROP TABLE IF EXISTS `admins`;
CREATE TABLE IF NOT EXISTS `admins` (
  `user_id` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `name` varchar(100) DEFAULT 'Admin',
  `email` varchar(191) DEFAULT NULL,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`user_id`, `password`, `name`, `email`) VALUES
('admin', '$2y$10$2PEvPMUnGUynlyt849KqB.MhGBPVoj4b.H7g46UO.AR8yLtMH4VSa', 'Default Admin', 'admin@school.com');

-- --------------------------------------------------------

--
-- Table structure for table `assignments`
--

DROP TABLE IF EXISTS `assignments`;
CREATE TABLE IF NOT EXISTS `assignments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `teacher_id` varchar(50) NOT NULL,
  `class_name` varchar(50) NOT NULL,
  `subject_name` varchar(100) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text,
  `due_date` date NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `teacher_id` (`teacher_id`)
) ENGINE=MyISAM AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `assignments`
--

INSERT INTO `assignments` (`id`, `teacher_id`, `class_name`, `subject_name`, `title`, `description`, `due_date`, `created_at`) VALUES
(1, 'teacher', '9', 'Literature', 'Letter Writing', NULL, '2025-09-26', '2025-09-18 11:28:33'),
(2, 'teacher', '8', 'Literature', 'CV', NULL, '2025-09-25', '2025-09-18 11:32:31'),
(3, 'vani17', '8', 'History', 'Countries involved in World war', NULL, '2025-09-25', '2025-09-18 11:57:18'),
(4, 'vani17', '8', 'History', 'About India', NULL, '2025-09-30', '2025-09-18 16:14:28'),
(5, 'teacher', '9', 'Literature', 'Write Story', NULL, '2025-09-12', '2025-09-18 16:18:03'),
(6, 'teacher', '8', 'Literature', 'Essay Writing', NULL, '2025-09-23', '2025-09-20 18:57:07'),
(9, 'Bhavanics1', '7', 'Computer Science', 'Write a program on for loop', NULL, '2025-09-23', '2025-09-21 14:44:53');

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

DROP TABLE IF EXISTS `attendance`;
CREATE TABLE IF NOT EXISTS `attendance` (
  `id` int NOT NULL AUTO_INCREMENT,
  `student_id` varchar(50) NOT NULL,
  `teacher_id` varchar(50) NOT NULL,
  `class_name` varchar(50) NOT NULL,
  `attendance_date` date NOT NULL,
  `status` enum('Present','Absent','Late') NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_date_class` (`student_id`,`attendance_date`,`class_name`),
  KEY `teacher_id` (`teacher_id`)
) ENGINE=MyISAM AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`id`, `student_id`, `teacher_id`, `class_name`, `attendance_date`, `status`) VALUES
(1, '105123504018', 'teacher', '9', '2025-09-18', 'Present'),
(2, '105123504033', 'teacher', '8', '2025-09-18', 'Present'),
(3, '105123504026', 'Bhavanics1', '7', '2025-09-18', 'Present'),
(4, '105123504018', 'teacher', '9', '2025-09-20', 'Absent'),
(5, '105123504026', 'Bhavanics1', '7', '2025-09-21', 'Present'),
(6, '1051235040818', 'vani', '10', '2025-09-23', 'Present');

-- --------------------------------------------------------

--
-- Table structure for table `lesson_completion`
--

DROP TABLE IF EXISTS `lesson_completion`;
CREATE TABLE IF NOT EXISTS `lesson_completion` (
  `id` int NOT NULL AUTO_INCREMENT,
  `lesson_schedule_id` int NOT NULL,
  `periods_completed` int NOT NULL,
  `date_completed` date NOT NULL,
  PRIMARY KEY (`id`),
  KEY `lesson_schedule_id` (`lesson_schedule_id`)
) ENGINE=MyISAM AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `lesson_completion`
--

INSERT INTO `lesson_completion` (`id`, `lesson_schedule_id`, `periods_completed`, `date_completed`) VALUES
(1, 1, 1, '2025-09-18'),
(2, 2, 1, '2025-09-18'),
(3, 2, 1, '2025-09-19'),
(4, 3, 3, '2025-09-19'),
(5, 3, 1, '2025-09-24'),
(6, 1, 1, '2025-09-19'),
(7, 4, 1, '2025-09-18'),
(8, 2, 2, '2025-09-20'),
(9, 2, 1, '2025-09-20'),
(10, 4, 1, '2025-09-21'),
(11, 7, 1, '2025-09-23');

-- --------------------------------------------------------

--
-- Table structure for table `lesson_schedules`
--

DROP TABLE IF EXISTS `lesson_schedules`;
CREATE TABLE IF NOT EXISTS `lesson_schedules` (
  `id` int NOT NULL AUTO_INCREMENT,
  `lesson_name` varchar(255) NOT NULL,
  `teacher_id` varchar(50) NOT NULL,
  `class_name` varchar(50) NOT NULL,
  `subject_name` varchar(100) NOT NULL,
  `total_periods` int NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  PRIMARY KEY (`id`),
  KEY `teacher_id` (`teacher_id`)
) ENGINE=MyISAM AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `lesson_schedules`
--

INSERT INTO `lesson_schedules` (`id`, `lesson_name`, `teacher_id`, `class_name`, `subject_name`, `total_periods`, `start_date`, `end_date`) VALUES
(9, 'DSA', 'vani', '12', 'Computer Science', 1, '2025-09-17', '2025-09-23'),
(8, 'C ++', 'vani', '12', 'Computer Science', 20, '2025-09-23', '2025-10-30'),
(7, 'PHP', 'vani', '10', 'Computer Science', 20, '2025-09-21', '2025-10-21');

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

DROP TABLE IF EXISTS `students`;
CREATE TABLE IF NOT EXISTS `students` (
  `user_id` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(191) DEFAULT NULL,
  `mobile_number` varchar(20) DEFAULT NULL,
  `class` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `mobile_number` (`mobile_number`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`user_id`, `password`, `name`, `email`, `mobile_number`, `class`) VALUES
('1051235040818', '$2y$10$t0gX4C37sIavhnUK/lOkOOtesC7ghyCSYrMQRsDgL41PTXbMyQTJy', 'SHIVA KUMAR', 'shivakurada1@gmail.com', '9121384525', '10'),
('105123504026', '$2y$10$nLfYmHdIV5ft4t0s3Qec6Oc1kMoSru96vxC275TsztgPxRjJi4ZQy', 'Sri Ganesh', 'sriganeshgoud9154@gmail.com', '9154763356', '12');

-- --------------------------------------------------------

--
-- Table structure for table `subjects`
--

DROP TABLE IF EXISTS `subjects`;
CREATE TABLE IF NOT EXISTS `subjects` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=MyISAM AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `subjects`
--

INSERT INTO `subjects` (`id`, `name`) VALUES
(1, 'Mathematics'),
(2, 'Science'),
(3, 'History'),
(4, 'Literature'),
(5, 'Physical Education'),
(7, 'Computer Science');

-- --------------------------------------------------------

--
-- Table structure for table `teachers`
--

DROP TABLE IF EXISTS `teachers`;
CREATE TABLE IF NOT EXISTS `teachers` (
  `user_id` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(191) DEFAULT NULL,
  `mobile_number` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `mobile_number` (`mobile_number`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `teachers`
--

INSERT INTO `teachers` (`user_id`, `password`, `name`, `email`, `mobile_number`) VALUES
('vani', '$2y$10$0nd.Ilcuk0PV1Zzgr2y7C.NlgfhbTewSDNhKEepeL5pM7sgM6Peb6', 'Srivani', 'srivani@gmail.com', '123456789');
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
