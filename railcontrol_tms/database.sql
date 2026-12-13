-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 13, 2026 at 02:05 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `railcontrol_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `assets`
--

CREATE TABLE `assets` (
  `id` int(11) NOT NULL,
  `asset_code` varchar(30) NOT NULL,
  `name` varchar(100) NOT NULL,
  `type_id` int(11) NOT NULL,
  `line_name` varchar(100) NOT NULL,
  `chainage_km` decimal(5,1) NOT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `condition_status` enum('Good','Fair','Poor') NOT NULL DEFAULT 'Good',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `assets`
--

INSERT INTO `assets` (`id`, `asset_code`, `name`, `type_id`, `line_name`, `chainage_km`, `latitude`, `longitude`, `condition_status`, `created_by`, `created_at`) VALUES
(1, 'TRK001', 'Kluang Railway Track', 1, 'West Coast', 25.5, NULL, NULL, 'Good', NULL, '2026-11-24 02:01:24'),
(2, 'CAT002', 'Catenary Mast Run C-45', 2, 'West Coast', 45.0, NULL, NULL, 'Fair', NULL, '2026-11-24 02:01:24'),
(3, 'BRG003', 'Sungai Muar Bridge', 3, 'West Coast', 88.2, NULL, NULL, 'Poor', NULL, '2026-11-24 02:01:24'),
(4, 'TUN004', 'Railway Tunnel T-04', 4, 'East Coast', 120.5, NULL, NULL, 'Good', NULL, '2026-11-24 02:01:24'),
(5, 'TRK005', 'Segamat Railway Track', 1, 'West Coast', 75.3, NULL, NULL, 'Poor', NULL, '2026-11-24 02:01:24'),
(6, 'CAT006', 'Catenary Mast Run C-102', 2, 'East Coast', 102.3, NULL, NULL, 'Good', NULL, '2026-11-24 02:01:24'),
(7, 'TRK101', 'Track section 1', 1, 'West Coast', 7.5, NULL, NULL, 'Good', 4, '2026-12-13 10:45:34'),
(8, 'CAT102', 'Catenary section 2', 2, 'East Coast', 15.0, NULL, NULL, 'Fair', 4, '2026-12-13 10:45:34'),
(9, 'BRG103', 'Bridge section 3', 3, 'West Coast', 22.5, NULL, NULL, 'Poor', 4, '2026-12-13 10:45:34'),
(10, 'TUN104', 'Tunnel section 4', 4, 'East Coast', 30.0, NULL, NULL, 'Good', 4, '2026-12-13 10:45:34'),
(11, 'TRK105', 'Track section 5', 1, 'West Coast', 37.5, NULL, NULL, 'Good', 4, '2026-12-13 10:45:34'),
(12, 'CAT106', 'Catenary section 6', 2, 'East Coast', 45.0, NULL, NULL, 'Fair', 4, '2026-12-13 10:45:34'),
(13, 'BRG107', 'Bridge section 7', 3, 'West Coast', 52.5, NULL, NULL, 'Good', 4, '2026-12-13 10:45:34'),
(14, 'TUN108', 'Tunnel section 8', 4, 'East Coast', 60.0, NULL, NULL, 'Fair', 4, '2026-12-13 10:45:34'),
(15, 'TRK109', 'Track section 9', 1, 'West Coast', 67.5, NULL, NULL, 'Poor', 4, '2026-12-13 10:45:34'),
(16, 'CAT110', 'Catenary section 10', 2, 'East Coast', 75.0, NULL, NULL, 'Good', 4, '2026-12-13 10:45:34'),
(17, 'BRG111', 'Bridge section 11', 3, 'West Coast', 82.5, NULL, NULL, 'Good', 4, '2026-12-13 10:45:34'),
(18, 'TUN112', 'Tunnel section 12', 4, 'East Coast', 90.0, NULL, NULL, 'Fair', 4, '2026-12-13 10:45:34'),
(19, 'TRK113', 'Track section 13', 1, 'West Coast', 97.5, NULL, NULL, 'Good', 4, '2026-12-13 10:45:34'),
(20, 'CAT114', 'Catenary section 14', 2, 'East Coast', 105.0, NULL, NULL, 'Fair', 4, '2026-12-13 10:45:34'),
(21, 'BRG115', 'Bridge section 15', 3, 'West Coast', 112.5, NULL, NULL, 'Poor', 4, '2026-12-13 10:45:34'),
(22, 'TUN116', 'Tunnel section 16', 4, 'East Coast', 120.0, NULL, NULL, 'Good', 4, '2026-12-13 10:45:34'),
(23, 'TRK117', 'Track section 17', 1, 'West Coast', 127.5, NULL, NULL, 'Good', 4, '2026-12-13 10:45:34'),
(24, 'CAT118', 'Catenary section 18', 2, 'East Coast', 135.0, NULL, NULL, 'Fair', 4, '2026-12-13 10:45:34');

-- --------------------------------------------------------

--
-- Table structure for table `asset_types`
--

CREATE TABLE `asset_types` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `prefix` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `asset_types`
--

INSERT INTO `asset_types` (`id`, `name`, `prefix`) VALUES
(1, 'Track', 'TRK'),
(2, 'Catenary', 'CAT'),
(3, 'Bridge', 'BRG'),
(4, 'Tunnel', 'TUN');

-- --------------------------------------------------------

--
-- Table structure for table `crews`
--

CREATE TABLE `crews` (
  `id` int(11) NOT NULL,
  `staff_code` varchar(20) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `position` varchar(60) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `status` enum('Available','Assigned','Off Duty','Unavailable','On call') NOT NULL DEFAULT 'Available',
  `duty_status` enum('On Duty','Off Duty') NOT NULL DEFAULT 'Off Duty'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `crews`
--

INSERT INTO `crews` (`id`, `staff_code`, `full_name`, `position`, `phone`, `status`, `duty_status`) VALUES
(1, 'CR001', 'HaniffSam', 'Inspection train operator', '012-3456789', 'Available', 'On Duty'),
(2, 'CR002', 'Danish Haiqal', 'Assistant Driver', '012-4567890', 'Available', 'On Duty'),
(3, 'CR003', 'Amin Mahathir', 'Operations Officer', '012-5678901', 'Available', 'On Duty'),
(4, 'CR004', 'Syarafi', 'Mechanic', '0193079311', 'Available', 'On Duty'),
(5, 'CR101', 'Ahmad Hakim', 'Civil Engineer', NULL, 'Assigned', 'Off Duty'),
(6, 'CR102', 'Nur Aina', 'Inspector', NULL, 'Assigned', 'Off Duty'),
(7, 'CR103', 'Muhammad Faris', 'Track Technician', NULL, 'Assigned', 'Off Duty'),
(8, 'CR104', 'Lim Wei Jian', 'Civil Engineer', NULL, 'Assigned', 'Off Duty'),
(9, 'CR105', 'Siti Hajar', 'Inspector', NULL, 'Available', 'Off Duty'),
(10, 'CR106', 'Daniel Tan', 'Track Technician', NULL, 'Available', 'Off Duty'),
(11, 'CR107', 'Amirul Hadi', 'Civil Engineer', NULL, 'Available', 'Off Duty'),
(12, 'CR108', 'Nur Syafiqah', 'Inspector', NULL, 'Available', 'Off Duty'),
(13, 'CR109', 'Ravi Kumar', 'Track Technician', NULL, 'Available', 'Off Duty'),
(14, 'CR110', 'Hafiz Rahman', 'Civil Engineer', NULL, 'Available', 'Off Duty'),
(15, 'CR111', 'Aisyah Zulkifli', 'Inspector', NULL, 'Off Duty', 'Off Duty'),
(16, 'CR112', 'Jason Lee', 'Track Technician', NULL, 'Off Duty', 'Off Duty'),
(17, 'CR007', 'Rizal', 'Rail Inspector', '', 'Available', 'On Duty');

-- --------------------------------------------------------

--
-- Table structure for table `crew_assignments`
--

CREATE TABLE `crew_assignments` (
  `id` int(11) NOT NULL,
  `crew_id` int(11) NOT NULL,
  `inspection_schedule_id` int(11) NOT NULL,
  `assignment_role` enum('Leader','Member') NOT NULL DEFAULT 'Member',
  `assignment_status` enum('Assigned','In Progress','Completed','Cancelled') NOT NULL DEFAULT 'Assigned',
  `remarks` varchar(500) NOT NULL DEFAULT '',
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `crew_assignments`
--

INSERT INTO `crew_assignments` (`id`, `crew_id`, `inspection_schedule_id`, `assignment_role`, `assignment_status`, `remarks`, `assigned_at`) VALUES
(1, 2, 1, 'Member', 'Completed', '', '2026-12-11 17:20:08'),
(2, 5, 2, 'Leader', 'Completed', 'Inspection crew assignment', '2026-11-03 00:00:00'),
(3, 6, 3, 'Leader', 'Completed', 'Inspection crew assignment', '2026-11-07 00:00:00'),
(4, 7, 4, 'Leader', 'Completed', 'Inspection crew assignment', '2026-11-11 00:00:00'),
(5, 8, 5, 'Leader', 'Completed', 'Inspection crew assignment', '2026-11-15 00:00:00'),
(6, 9, 6, 'Leader', 'Completed', 'Inspection crew assignment', '2026-11-19 00:00:00'),
(7, 10, 7, 'Leader', 'Completed', 'Inspection crew assignment', '2026-11-23 00:00:00'),
(8, 11, 8, 'Leader', 'Completed', 'Inspection crew assignment', '2026-11-27 00:00:00'),
(9, 12, 9, 'Leader', 'Completed', 'Inspection crew assignment', '2026-12-01 00:00:00'),
(10, 13, 10, 'Leader', 'Completed', 'Inspection crew assignment', '2026-12-05 00:00:00'),
(11, 14, 11, 'Leader', 'Completed', 'Inspection crew assignment', '2026-12-09 00:00:00'),
(12, 5, 12, 'Leader', 'In Progress', 'Inspection crew assignment', '2026-12-13 10:15:34'),
(13, 6, 13, 'Leader', 'Assigned', 'Inspection crew assignment', '2026-12-13 10:45:34'),
(14, 7, 14, 'Leader', 'Assigned', 'Inspection crew assignment', '2026-12-13 10:45:34'),
(15, 8, 15, 'Leader', 'Assigned', 'Inspection crew assignment', '2026-12-13 10:45:34'),
(16, 10, 17, 'Leader', 'Cancelled', '', '2026-12-13 11:51:37'),
(17, 4, 17, 'Member', 'Completed', '', '2026-12-13 11:54:21'),
(18, 17, 17, 'Leader', 'Completed', '', '2026-12-13 11:55:39');

-- --------------------------------------------------------

--
-- Table structure for table `dispatch_logs`
--

CREATE TABLE `dispatch_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `event_type` varchar(80) NOT NULL,
  `description` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `dispatch_logs`
--

INSERT INTO `dispatch_logs` (`id`, `user_id`, `event_type`, `description`, `created_at`) VALUES
(67, 6, 'Create', 'Created a maintenance_issues record.', '2026-11-24 01:19:21'),
(68, 4, 'Login', 'User mdyasoo signed in.', '2026-11-24 01:21:38'),
(69, 4, 'User create', 'Created user admin', '2026-11-24 01:24:50'),
(70, 6, 'Login', 'User engineer01 signed in.', '2026-11-24 01:25:47'),
(71, 4, 'Login', 'User mdyasoo signed in.', '2026-11-24 01:39:43'),
(72, 4, 'Login', 'User mdyasoo signed in.', '2026-11-24 01:40:01'),
(73, 4, 'Login', 'User mdyasoo signed in.', '2026-11-24 01:40:18'),
(74, 5, 'Login', 'User dispatcher01 signed in.', '2026-11-24 01:45:59'),
(75, 7, 'Login', 'User admin signed in.', '2026-11-24 01:49:52'),
(76, 7, 'Login', 'User admin signed in.', '2026-11-24 01:55:08'),
(77, 7, 'Login', 'User admin signed in.', '2026-11-24 02:11:55'),
(78, 5, 'Login', 'User dispatcher01 signed in.', '2026-11-24 02:16:31'),
(79, 5, 'Update', 'Updated a maintenance_issues record.', '2026-11-24 02:17:49'),
(80, 5, 'Login', 'User dispatcher01 signed in.', '2026-11-24 02:18:43'),
(81, 5, 'Login', 'User dispatcher01 signed in.', '2026-11-24 02:22:48'),
(82, 7, 'Login', 'User admin signed in.', '2026-11-24 05:14:19'),
(83, 4, 'Login', 'User mdyasoo signed in.', '2026-11-24 06:39:47'),
(84, 5, 'Login', 'User dispatcher01 signed in.', '2026-11-24 06:40:57'),
(85, 7, 'Login', 'User admin signed in.', '2026-11-24 06:43:01'),
(86, 6, 'Login', 'User engineer01 signed in.', '2026-11-24 06:43:42'),
(87, 4, 'Login', 'User mdyasoo signed in.', '2026-11-24 06:44:02'),
(88, 4, 'Create', 'Created a maintenance_issues record.', '2026-11-24 06:45:03'),
(89, 4, 'Login', 'User mdyasoo signed in.', '2026-11-24 06:45:33'),
(90, 4, 'Login', 'User mdyasoo signed in.', '2026-11-24 09:46:08'),
(91, 4, 'Login', 'User mdyasoo signed in.', '2026-11-24 09:46:35'),
(92, 4, 'Update', 'Updated a maintenance_issues record.', '2026-11-24 09:56:08'),
(93, 4, 'Update', 'Updated a maintenance_issues record.', '2026-11-24 10:25:02'),
(94, 4, 'Update', 'Updated a maintenance_issues record.', '2026-11-24 10:25:21'),
(95, 4, 'Update', 'Updated a maintenance_issues record.', '2026-11-24 10:26:04'),
(96, 4, 'Update', 'Updated a maintenance_issues record.', '2026-11-24 10:26:11'),
(97, 4, 'Update', 'Updated a maintenance_issues record.', '2026-11-24 10:26:23'),
(98, 7, 'Login', 'User admin signed in.', '2026-11-24 10:38:20'),
(99, 6, 'Login', 'User engineer01 signed in.', '2026-11-24 10:38:25'),
(100, 6, 'Update', 'Updated a crews record.', '2026-11-24 10:48:39'),
(101, 6, 'Update', 'Updated a crews record.', '2026-11-24 10:48:46'),
(102, 6, 'Update', 'Updated a crews record.', '2026-11-24 10:52:01'),
(103, 6, 'Update', 'Updated a crews record.', '2026-11-24 10:55:24'),
(104, 6, 'Update', 'Updated a crews record.', '2026-11-24 10:55:49'),
(105, 6, 'Update', 'Updated a crews record.', '2026-11-24 10:57:59'),
(106, 6, 'Update', 'Updated a crews record.', '2026-11-24 10:58:06'),
(107, 6, 'Update', 'Updated a crews record.', '2026-11-24 10:58:23'),
(108, 6, 'Update', 'Updated a crews record.', '2026-11-24 11:05:33'),
(109, 6, 'Update', 'Updated a crews record.', '2026-11-24 11:05:39'),
(110, 6, 'Login', 'User engineer01 signed in.', '2026-11-24 11:07:24'),
(111, 7, 'Login', 'User admin signed in.', '2026-11-24 11:07:40'),
(112, 7, 'Login', 'User admin signed in.', '2026-11-24 12:09:15'),
(113, 7, 'Login', 'User admin signed in.', '2026-11-24 12:09:50'),
(114, 7, 'User create', 'Created user SV001', '2026-11-24 12:10:59'),
(115, 8, 'Login', 'User SV001 signed in.', '2026-11-24 12:11:11'),
(116, 8, 'Login', 'User SV001 signed in.', '2026-11-24 12:17:41'),
(117, 7, 'Login', 'User admin signed in.', '2026-11-24 12:18:21'),
(118, 7, 'Login', 'User admin signed in.', '2026-12-11 15:22:33'),
(119, 7, 'Logout', 'User admin signed out.', '2026-12-11 15:40:20'),
(120, 8, 'Login', 'User SV001 signed in from IP ::1.', '2026-12-11 15:40:29'),
(121, 8, 'Logout', 'User SV001 signed out.', '2026-12-11 15:46:32'),
(122, 7, 'Login', 'User admin signed in from IP ::1.', '2026-12-11 15:46:36'),
(123, 7, 'Logout', 'User admin signed out.', '2026-12-11 17:15:19'),
(124, 7, 'Login', 'User admin signed in from IP ::1.', '2026-12-11 17:15:23'),
(125, 7, 'Logout', 'User admin signed out.', '2026-12-11 17:19:06'),
(126, 7, 'Login', 'User admin signed in from IP ::1.', '2026-12-11 17:19:11'),
(127, 7, 'Inspection scheduling', 'create record 0', '2026-12-11 17:19:37'),
(128, 7, 'Crew management', 'assign record 2', '2026-12-11 17:20:08'),
(129, 7, 'Logout', 'User admin signed out.', '2026-12-11 17:35:46'),
(130, 8, 'Login', 'User SV001 signed in from IP ::1.', '2026-12-11 17:35:52'),
(131, 8, 'Logout', 'User SV001 signed out.', '2026-12-11 17:40:56'),
(132, 6, 'Login', 'User engineer01 signed in from IP ::1.', '2026-12-11 17:41:02'),
(133, 6, 'Logout', 'User engineer01 signed out.', '2026-12-11 17:47:37'),
(134, 7, 'Login', 'User admin signed in from IP ::1.', '2026-12-11 17:47:42'),
(135, 7, 'Create', 'Created a maintenance_issues record.', '2026-12-11 17:51:38'),
(136, 7, 'Crew management', 'update record 1', '2026-12-11 17:52:34'),
(137, 7, 'Repair Dispatch', 'Repair dispatched for ISS01 - Damage on the track cause of flood. Assigned staff: Amin Mahathir. Repair instructions: ', '2026-12-11 17:53:18'),
(138, 7, 'Logout', 'User admin signed out.', '2026-12-11 17:53:26'),
(139, 7, 'Login', 'User admin signed in from IP ::1.', '2026-12-11 17:53:29'),
(140, 7, 'Logout', 'User admin signed out.', '2026-12-11 17:53:32'),
(141, 6, 'Login', 'User engineer01 signed in from IP ::1.', '2026-12-11 17:53:39'),
(142, 6, 'Crew management', 'update record 1', '2026-12-12 02:13:05'),
(143, 6, 'Logout', 'User engineer01 signed out.', '2026-12-12 02:13:40'),
(144, 7, 'Login', 'User admin signed in from IP ::1.', '2026-12-12 02:13:45'),
(145, 7, 'Inspection scheduling', 'status record 1', '2026-12-12 08:44:24'),
(146, 7, 'Logout', 'User admin signed out.', '2026-12-12 12:25:19'),
(147, 5, 'Login', 'User dispatcher01 signed in from IP ::1.', '2026-12-12 12:25:26'),
(148, 5, 'Logout', 'User dispatcher01 signed out.', '2026-12-12 12:25:50'),
(149, 7, 'Login', 'User admin signed in from IP ::1.', '2026-12-12 12:26:02'),
(150, 7, 'Signal update', 'Signal 13 changed to Green.', '2026-12-13 10:30:53'),
(151, 7, 'Signal update', 'Signal 13 changed to Yellow.', '2026-12-13 10:31:00'),
(152, 7, 'Crew management', 'assign record 10', '2026-12-13 11:51:37'),
(153, 7, 'Crew management', 'cancel_assignment record 16', '2026-12-13 11:53:22'),
(154, 7, 'Crew management', 'assign record 4', '2026-12-13 11:54:21'),
(155, 7, 'Crew management', 'create record 0', '2026-12-13 11:55:18'),
(156, 7, 'Crew management', 'assign record 17', '2026-12-13 11:55:39'),
(157, 7, 'Inspection scheduling', 'status record 17', '2026-12-13 11:56:13'),
(158, 7, 'Inspection scheduling', 'status record 17', '2026-12-13 11:56:21'),
(159, 7, 'Inspection scheduling', 'status record 1', '2026-12-13 11:57:11'),
(160, 7, 'Logout', 'User admin signed out.', '2026-12-13 12:37:38'),
(161, 8, 'Login', 'User SV001 signed in from IP ::1.', '2026-12-13 12:37:43'),
(162, 8, 'Logout', 'User SV001 signed out.', '2026-12-13 12:37:50'),
(163, 7, 'Login', 'User admin signed in from IP ::1.', '2026-12-13 12:37:57'),
(164, 7, 'Logout', 'User admin signed out.', '2026-12-13 12:59:02'),
(165, 7, 'Login', 'User admin signed in from IP ::1.', '2026-12-13 12:59:19');

-- --------------------------------------------------------

--
-- Table structure for table `inspections`
--

CREATE TABLE `inspections` (
  `id` int(11) NOT NULL,
  `asset_id` int(11) NOT NULL,
  `inspector_id` int(11) DEFAULT NULL,
  `inspected_on` date NOT NULL,
  `condition_status` enum('Good','Fair','Poor') NOT NULL,
  `notes` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `inspections`
--

INSERT INTO `inspections` (`id`, `asset_id`, `inspector_id`, `inspected_on`, `condition_status`, `notes`, `created_at`) VALUES
(1, 1, NULL, '2026-11-24', 'Good', 'Initial structural inspection - sample data', '2026-11-24 02:01:32'),
(2, 2, NULL, '2026-11-24', 'Fair', 'Initial structural inspection - sample data', '2026-11-24 02:01:32'),
(3, 3, NULL, '2026-11-24', 'Poor', 'Initial structural inspection - sample data', '2026-11-24 02:01:32'),
(4, 4, NULL, '2026-11-24', 'Good', 'Initial structural inspection - sample data', '2026-11-24 02:01:32'),
(5, 5, NULL, '2026-11-24', 'Poor', 'Initial structural inspection - sample data', '2026-11-24 02:01:32'),
(6, 6, NULL, '2026-11-24', 'Good', 'Initial structural inspection - sample data', '2026-11-24 02:01:32'),
(7, 7, 4, '2026-12-09', 'Good', 'Routine condition inspection 01', '2026-12-13 10:45:34'),
(8, 8, 4, '2026-12-05', 'Fair', 'Routine condition inspection 02', '2026-12-13 10:45:34'),
(9, 9, 4, '2026-12-01', 'Poor', 'Routine condition inspection 03', '2026-12-13 10:45:34'),
(10, 10, 4, '2026-11-27', 'Good', 'Routine condition inspection 04', '2026-12-13 10:45:34'),
(11, 11, 4, '2026-11-23', 'Good', 'Routine condition inspection 05', '2026-12-13 10:45:34'),
(12, 12, 4, '2026-11-19', 'Fair', 'Routine condition inspection 06', '2026-12-13 10:45:34'),
(13, 13, 4, '2026-11-15', 'Good', 'Routine condition inspection 07', '2026-12-13 10:45:34'),
(14, 14, 4, '2026-11-11', 'Fair', 'Routine condition inspection 08', '2026-12-13 10:45:34'),
(15, 15, 4, '2026-11-07', 'Poor', 'Routine condition inspection 09', '2026-12-13 10:45:34'),
(16, 16, 4, '2026-11-03', 'Good', 'Routine condition inspection 10', '2026-12-13 10:45:34'),
(17, 17, 4, '2026-10-30', 'Good', 'Routine condition inspection 11', '2026-12-13 10:45:34'),
(18, 18, 4, '2026-10-26', 'Fair', 'Routine condition inspection 12', '2026-12-13 10:45:34'),
(19, 19, 4, '2026-10-22', 'Good', 'Routine condition inspection 13', '2026-12-13 10:45:34'),
(20, 20, 4, '2026-10-18', 'Fair', 'Routine condition inspection 14', '2026-12-13 10:45:34'),
(21, 21, 4, '2026-10-14', 'Poor', 'Routine condition inspection 15', '2026-12-13 10:45:34'),
(22, 22, 4, '2026-10-10', 'Good', 'Routine condition inspection 16', '2026-12-13 10:45:34'),
(23, 23, 4, '2026-10-06', 'Good', 'Routine condition inspection 17', '2026-12-13 10:45:34'),
(24, 24, 4, '2026-10-02', 'Fair', 'Routine condition inspection 18', '2026-12-13 10:45:34'),
(25, 7, 4, '2026-09-28', 'Good', 'Routine condition inspection 19', '2026-12-13 10:45:34'),
(26, 8, 4, '2026-09-24', 'Fair', 'Routine condition inspection 20', '2026-12-13 10:45:34'),
(27, 9, 4, '2026-09-20', 'Poor', 'Routine condition inspection 21', '2026-12-13 10:45:34'),
(28, 10, 4, '2026-09-16', 'Good', 'Routine condition inspection 22', '2026-12-13 10:45:34'),
(29, 11, 4, '2026-09-12', 'Good', 'Routine condition inspection 23', '2026-12-13 10:45:34'),
(30, 12, 4, '2026-09-08', 'Fair', 'Routine condition inspection 24', '2026-12-13 10:45:34');

-- --------------------------------------------------------

--
-- Table structure for table `inspection_schedules`
--

CREATE TABLE `inspection_schedules` (
  `id` int(11) NOT NULL,
  `inspection_code` varchar(20) NOT NULL,
  `asset_id` int(11) NOT NULL,
  `vehicle_id` int(11) DEFAULT NULL,
  `purpose` varchar(150) NOT NULL,
  `start_time` datetime NOT NULL,
  `end_time` datetime NOT NULL,
  `inspection_status` enum('Scheduled','In Progress','Completed','Cancelled') NOT NULL DEFAULT 'Scheduled'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `inspection_schedules`
--

INSERT INTO `inspection_schedules` (`id`, `inspection_code`, `asset_id`, `vehicle_id`, `purpose`, `start_time`, `end_time`, `inspection_status`) VALUES
(1, 'INS01', 3, 13, 'RAIL DEFECT', '2026-12-12 02:25:00', '2026-12-12 05:20:00', 'Completed'),
(2, 'INS101', 7, NULL, 'Routine infrastructure inspection', '2026-11-03 08:00:00', '2026-11-03 10:00:00', 'Completed'),
(3, 'INS102', 8, NULL, 'Routine infrastructure inspection', '2026-11-07 08:00:00', '2026-11-07 10:00:00', 'Completed'),
(4, 'INS103', 9, NULL, 'Routine infrastructure inspection', '2026-11-11 08:00:00', '2026-11-11 10:00:00', 'Completed'),
(5, 'INS104', 10, NULL, 'Routine infrastructure inspection', '2026-11-15 08:00:00', '2026-11-15 10:00:00', 'Completed'),
(6, 'INS105', 11, NULL, 'Routine infrastructure inspection', '2026-11-19 08:00:00', '2026-11-19 10:00:00', 'Completed'),
(7, 'INS106', 12, NULL, 'Routine infrastructure inspection', '2026-11-23 08:00:00', '2026-11-23 10:00:00', 'Completed'),
(8, 'INS107', 13, NULL, 'Routine infrastructure inspection', '2026-11-27 08:00:00', '2026-11-27 10:00:00', 'Completed'),
(9, 'INS108', 14, NULL, 'Routine infrastructure inspection', '2026-12-01 08:00:00', '2026-12-01 10:00:00', 'Completed'),
(10, 'INS109', 15, NULL, 'Routine infrastructure inspection', '2026-12-05 08:00:00', '2026-12-05 10:00:00', 'Completed'),
(11, 'INS110', 16, NULL, 'Routine infrastructure inspection', '2026-12-09 08:00:00', '2026-12-09 10:00:00', 'Completed'),
(12, 'INS111', 17, NULL, 'Routine infrastructure inspection', '2026-12-13 18:15:34', '2026-12-13 20:15:34', 'In Progress'),
(13, 'INS112', 18, NULL, 'Routine infrastructure inspection', '2026-12-14 08:00:00', '2026-12-14 10:00:00', 'Scheduled'),
(14, 'INS113', 19, NULL, 'Routine infrastructure inspection', '2026-12-15 08:00:00', '2026-12-15 10:00:00', 'Scheduled'),
(15, 'INS114', 20, NULL, 'Routine infrastructure inspection', '2026-12-16 08:00:00', '2026-12-16 10:00:00', 'Scheduled'),
(16, 'INS115', 21, NULL, 'Routine infrastructure inspection', '2026-12-17 08:00:00', '2026-12-17 10:00:00', 'Scheduled'),
(17, 'INS116', 22, NULL, 'Routine infrastructure inspection', '2026-12-18 08:00:00', '2026-12-18 10:00:00', 'Completed'),
(18, 'INS117', 23, NULL, 'Routine infrastructure inspection', '2026-12-19 08:00:00', '2026-12-19 10:00:00', 'Cancelled'),
(19, 'INS118', 24, NULL, 'Routine infrastructure inspection', '2026-12-20 08:00:00', '2026-12-20 10:00:00', 'Cancelled');

-- --------------------------------------------------------

--
-- Table structure for table `maintenance_issues`
--

CREATE TABLE `maintenance_issues` (
  `id` int(11) NOT NULL,
  `issue_code` varchar(20) NOT NULL,
  `train_id` int(11) DEFAULT NULL,
  `station_id` int(11) DEFAULT NULL,
  `issue_title` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `priority` enum('Low','Medium','High','Critical') NOT NULL DEFAULT 'Medium',
  `issue_status` enum('Reported','Assigned','In Progress','Resolved') NOT NULL DEFAULT 'Reported',
  `reported_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `maintenance_issues`
--

INSERT INTO `maintenance_issues` (`id`, `issue_code`, `train_id`, `station_id`, `issue_title`, `description`, `priority`, `issue_status`, `reported_at`) VALUES
(6, 'ISS01', NULL, NULL, 'Damage on the track cause of flood', 'Track damage', 'High', 'Assigned', '2026-12-11 17:51:38'),
(7, 'ISS101', NULL, 1, 'Station drainage inspection', 'Maintenance issue recorded for follow-up and verification', 'Medium', 'Assigned', '2026-12-10 10:45:34'),
(8, 'ISS102', NULL, 1, 'Maintenance vehicle check', 'Maintenance issue recorded for follow-up and verification', 'High', 'In Progress', '2026-12-07 10:45:34'),
(9, 'ISS103', NULL, 1, 'Station lighting repair', 'Maintenance issue recorded for follow-up and verification', 'Critical', 'Resolved', '2026-12-04 10:45:34'),
(10, 'ISS104', NULL, 1, 'Equipment servicing', 'Maintenance issue recorded for follow-up and verification', 'Low', 'Resolved', '2026-12-01 10:45:34'),
(11, 'ISS105', NULL, 1, 'Platform surface repair', 'Maintenance issue recorded for follow-up and verification', 'Medium', 'Reported', '2026-11-28 10:45:34'),
(12, 'ISS106', NULL, 1, 'Station drainage inspection', 'Maintenance issue recorded for follow-up and verification', 'High', 'Assigned', '2026-11-25 10:45:34'),
(13, 'ISS107', NULL, 1, 'Maintenance vehicle check', 'Maintenance issue recorded for follow-up and verification', 'Critical', 'In Progress', '2026-11-22 10:45:34'),
(14, 'ISS108', NULL, 1, 'Station lighting repair', 'Maintenance issue recorded for follow-up and verification', 'Low', 'Resolved', '2026-11-19 10:45:34'),
(15, 'ISS109', NULL, 1, 'Equipment servicing', 'Maintenance issue recorded for follow-up and verification', 'Medium', 'Resolved', '2026-11-16 10:45:34'),
(16, 'ISS110', NULL, 1, 'Platform surface repair', 'Maintenance issue recorded for follow-up and verification', 'High', 'Reported', '2026-11-13 10:45:34'),
(17, 'ISS111', NULL, 1, 'Station drainage inspection', 'Maintenance issue recorded for follow-up and verification', 'Critical', 'Assigned', '2026-11-10 10:45:34'),
(18, 'ISS112', NULL, 1, 'Maintenance vehicle check', 'Maintenance issue recorded for follow-up and verification', 'Low', 'In Progress', '2026-11-07 10:45:34'),
(19, 'ISS113', NULL, 1, 'Station lighting repair', 'Maintenance issue recorded for follow-up and verification', 'Medium', 'Resolved', '2026-11-04 10:45:34'),
(20, 'ISS114', NULL, 1, 'Equipment servicing', 'Maintenance issue recorded for follow-up and verification', 'High', 'Resolved', '2026-11-01 10:45:34'),
(21, 'ISS115', NULL, 1, 'Platform surface repair', 'Maintenance issue recorded for follow-up and verification', 'Critical', 'Reported', '2026-10-29 10:45:34'),
(22, 'ISS116', NULL, 1, 'Station drainage inspection', 'Maintenance issue recorded for follow-up and verification', 'Low', 'Assigned', '2026-10-26 10:45:34'),
(23, 'ISS117', NULL, 1, 'Maintenance vehicle check', 'Maintenance issue recorded for follow-up and verification', 'Medium', 'In Progress', '2026-10-23 10:45:34'),
(24, 'ISS118', NULL, 1, 'Station lighting repair', 'Maintenance issue recorded for follow-up and verification', 'High', 'Resolved', '2026-10-20 10:45:34'),
(25, 'ISS119', NULL, 1, 'Equipment servicing', 'Maintenance issue recorded for follow-up and verification', 'Critical', 'Resolved', '2026-10-17 10:45:34'),
(26, 'ISS120', NULL, 1, 'Platform surface repair', 'Maintenance issue recorded for follow-up and verification', 'Low', 'Reported', '2026-10-14 10:45:34');

-- --------------------------------------------------------

--
-- Table structure for table `routes`
--

CREATE TABLE `routes` (
  `id` int(11) NOT NULL,
  `route_code` varchar(20) NOT NULL,
  `route_name` varchar(120) NOT NULL,
  `origin_station_id` int(11) NOT NULL,
  `destination_station_id` int(11) NOT NULL,
  `distance_km` decimal(8,2) NOT NULL DEFAULT 0.00,
  `status` enum('Active','Suspended') NOT NULL DEFAULT 'Active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `routes`
--

INSERT INTO `routes` (`id`, `route_code`, `route_name`, `origin_station_id`, `destination_station_id`, `distance_km`, `status`) VALUES
(1, 'R-KLJB', 'Kuala Lumpur – Johor Bahru', 1, 3, 330.00, 'Active'),
(2, 'R-KLSG', 'Kuala Lumpur – Seremban', 1, 2, 65.00, 'Active'),
(3, 'R-JBMU', 'Johor Bahru – Muar', 3, 4, 180.00, 'Active');

-- --------------------------------------------------------

--
-- Table structure for table `schedules`
--

CREATE TABLE `schedules` (
  `id` int(11) NOT NULL,
  `schedule_code` varchar(20) NOT NULL,
  `train_id` int(11) NOT NULL,
  `route_id` int(11) NOT NULL,
  `departure_time` datetime NOT NULL,
  `arrival_time` datetime NOT NULL,
  `schedule_status` enum('Scheduled','Boarding','Departed','Arrived','Delayed','Cancelled') NOT NULL DEFAULT 'Scheduled'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `schedules`
--

INSERT INTO `schedules` (`id`, `schedule_code`, `train_id`, `route_id`, `departure_time`, `arrival_time`, `schedule_status`) VALUES
(1, 'SCH001', 1, 1, '2026-11-24 00:42:23', '2026-11-24 04:42:23', 'Scheduled'),
(2, 'SCH002', 2, 2, '2026-11-24 02:42:23', '2026-11-24 03:42:23', 'Scheduled'),
(3, 'SCH010', 1, 1, '2026-11-25 14:00:00', '2026-11-25 18:00:00', 'Scheduled'),
(4, 'SCH006', 11, 1, '2026-11-25 10:00:00', '2026-11-25 14:00:00', 'Scheduled'),
(5, 'SCH004', 6, 1, '2026-11-25 08:00:00', '2026-11-25 12:00:00', 'Scheduled'),
(6, 'SCH013', 5, 2, '2026-11-25 19:00:00', '2026-11-25 20:00:00', 'Scheduled'),
(7, 'SCH012', 4, 2, '2026-11-25 17:00:00', '2026-11-25 18:00:00', 'Scheduled'),
(8, 'SCH011', 2, 2, '2026-11-25 15:00:00', '2026-11-25 16:00:00', 'Scheduled'),
(9, 'SCH007', 5, 2, '2026-11-25 11:00:00', '2026-11-25 12:00:00', 'Scheduled'),
(10, 'SCH005', 9, 2, '2026-11-25 09:30:00', '2026-11-25 10:30:00', 'Scheduled'),
(11, 'SCH003', 4, 2, '2026-11-25 07:00:00', '2026-11-25 08:00:00', 'Scheduled'),
(12, 'SCH014', 10, 3, '2026-11-25 20:00:00', '2026-11-25 22:30:00', 'Scheduled'),
(13, 'SCH009', 7, 3, '2026-11-25 13:00:00', '2026-11-25 15:30:00', 'Scheduled'),
(14, 'SCH008', 10, 3, '2026-11-25 12:30:00', '2026-11-25 15:00:00', 'Cancelled');

-- --------------------------------------------------------

--
-- Table structure for table `signals`
--

CREATE TABLE `signals` (
  `id` int(11) NOT NULL,
  `signal_code` varchar(20) NOT NULL,
  `route_id` int(11) DEFAULT NULL,
  `location_description` varchar(120) NOT NULL,
  `signal_aspect` enum('Red','Yellow','Green') NOT NULL DEFAULT 'Red',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `signals`
--

INSERT INTO `signals` (`id`, `signal_code`, `route_id`, `location_description`, `signal_aspect`, `updated_at`) VALUES
(1, 'SIG-KL-01', 1, 'Kuala Lumpur approach', 'Green', '2026-11-23 14:42:23'),
(2, 'SIG-JB-02', 1, 'Johor Bahru entry', 'Red', '2026-11-23 14:42:23'),
(3, 'SIG-SG-01', 2, 'Seremban platform approach', 'Yellow', '2026-11-23 14:42:23'),
(4, 'SIG-KL-02', 1, 'Kuala Lumpur departure', 'Green', '2026-11-24 10:04:55'),
(5, 'SIG-KL-03', 1, 'Kuala Lumpur junction', 'Red', '2026-11-24 10:04:55'),
(6, 'SIG-JB-03', 1, 'Johor Bahru departure', 'Green', '2026-11-24 10:04:55'),
(7, 'SIG-JB-04', 1, 'Johor Bahru platform approach', 'Yellow', '2026-11-24 10:04:55'),
(8, 'SIG-KG-01', 1, 'Kluang north approach', 'Green', '2026-11-24 10:04:55'),
(9, 'SIG-KG-02', 1, 'Kluang south approach', 'Red', '2026-11-24 10:04:55'),
(10, 'SIG-KG-03', 1, 'Kluang platform departure', 'Yellow', '2026-11-24 10:04:55'),
(11, 'SIG-SG-02', 2, 'Seremban departure', 'Green', '2026-11-24 10:04:55'),
(12, 'SIG-SG-03', 2, 'Seremban north approach', 'Red', '2026-11-24 10:04:55'),
(13, 'SIG-GM-01', 2, 'Gemas junction', 'Yellow', '2026-12-13 10:31:00'),
(14, 'SIG-GM-02', 2, 'Gemas platform approach', 'Green', '2026-11-24 10:04:55'),
(15, 'SIG-GM-03', 2, 'Gemas departure', 'Red', '2026-11-24 10:04:55');

-- --------------------------------------------------------

--
-- Table structure for table `stations`
--

CREATE TABLE `stations` (
  `id` int(11) NOT NULL,
  `station_code` varchar(12) NOT NULL,
  `station_name` varchar(120) NOT NULL,
  `city` varchar(80) NOT NULL,
  `platform_count` int(11) NOT NULL DEFAULT 1,
  `status` enum('Active','Maintenance','Closed') NOT NULL DEFAULT 'Active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `stations`
--

INSERT INTO `stations` (`id`, `station_code`, `station_name`, `city`, `platform_count`, `status`) VALUES
(1, 'KL', 'Kuala Lumpur Sentral', 'Kuala Lumpur', 6, 'Active'),
(2, 'SG', 'Seremban', 'Negeri Sembilan', 4, 'Active'),
(3, 'JB', 'JB Sentral', 'Johor Bahru', 5, 'Active'),
(4, 'MU', 'Muar', 'Johor', 2, 'Active');

-- --------------------------------------------------------

--
-- Table structure for table `trains`
--

CREATE TABLE `trains` (
  `id` int(11) NOT NULL,
  `train_code` varchar(20) NOT NULL,
  `train_name` varchar(100) NOT NULL,
  `train_type` enum('Passenger','Freight','Maintenance') NOT NULL DEFAULT 'Passenger',
  `capacity` int(11) NOT NULL DEFAULT 0,
  `status` enum('Available','In Service','Under Maintenance','Out of Service') NOT NULL DEFAULT 'Available',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `trains`
--

INSERT INTO `trains` (`id`, `train_code`, `train_name`, `train_type`, `capacity`, `status`, `created_at`) VALUES
(1, 'RC101', 'Express Selatan', 'Passenger', 420, 'In Service', '2026-11-23 14:42:23'),
(2, 'RC205', 'Intercity Timur', 'Passenger', 360, 'Available', '2026-11-23 14:42:23'),
(3, 'RC901', 'Track Inspection Unit', 'Maintenance', 12, 'Under Maintenance', '2026-11-23 14:42:23'),
(4, 'RC102', 'Express Utara', 'Passenger', 400, 'In Service', '2026-11-24 10:02:39'),
(5, 'RC103', 'Express Sentral', 'Passenger', 450, 'Available', '2026-11-24 10:02:39'),
(6, 'RC104', 'Express Johor', 'Passenger', 380, 'In Service', '2026-11-24 10:02:39'),
(7, 'RC105', 'Express Kluang', 'Passenger', 320, 'Available', '2026-11-24 10:02:39'),
(8, 'RC106', 'Express Gemas', 'Passenger', 360, 'Under Maintenance', '2026-11-24 10:02:39'),
(9, 'RC206', 'Intercity Pantai Timur', 'Passenger', 350, 'In Service', '2026-11-24 10:02:39'),
(10, 'RC207', 'Intercity Selatan', 'Passenger', 400, 'Available', '2026-11-24 10:02:39'),
(11, 'RC208', 'Intercity Utara', 'Passenger', 420, 'In Service', '2026-11-24 10:02:39'),
(12, 'RC209', 'Intercity Segamat', 'Passenger', 300, 'Under Maintenance', '2026-11-24 10:02:39'),
(13, 'RC902', 'Rail Inspection Unit', 'Maintenance', 10, 'Available', '2026-11-24 10:02:39'),
(14, 'RC903', 'Track Repair Unit', 'Maintenance', 15, 'In Service', '2026-11-24 10:02:39'),
(15, 'RC904', 'Railway Recovery Unit', 'Maintenance', 20, 'Available', '2026-11-24 10:02:39');

-- --------------------------------------------------------

--
-- Table structure for table `train_positions`
--

CREATE TABLE `train_positions` (
  `id` int(11) NOT NULL,
  `train_id` int(11) NOT NULL,
  `station_id` int(11) DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `recorded_at` datetime NOT NULL DEFAULT current_timestamp(),
  `movement_status` enum('On Time','Delayed','Stopped','Moving') NOT NULL DEFAULT 'On Time'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `train_positions`
--

INSERT INTO `train_positions` (`id`, `train_id`, `station_id`, `latitude`, `longitude`, `recorded_at`, `movement_status`) VALUES
(1, 1, 2, 2.7297000, 101.9381000, '2026-11-23 22:42:23', 'Moving'),
(2, 2, 1, 3.1340000, 101.6860000, '2026-11-23 22:42:23', 'On Time'),
(3, 14, 3, 1.4800000, 103.7500000, '2026-11-24 18:08:36', 'Moving'),
(4, 6, 3, 1.4620000, 103.7640000, '2026-11-24 18:08:36', 'On Time'),
(5, 11, 1, 3.1200000, 101.6800000, '2026-11-24 18:08:36', 'Moving'),
(6, 4, 1, 3.0850000, 101.6700000, '2026-11-24 18:22:29', 'Moving'),
(7, 9, 2, 2.6800000, 101.9700000, '2026-11-24 18:22:29', 'Moving');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(120) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('Administrator','Dispatcher','Engineer','Inspector') NOT NULL DEFAULT 'Inspector',
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `username`, `email`, `password_hash`, `role`, `status`, `created_at`) VALUES
(4, 'Iyas', 'mdyasoo', 'iyassadiq@gmail.com', '$2y$10$4HZ.OtIlYJowcFGUmcZGVuxTk8OT9qxajUIZZoxDqdTnElRgsudPa', 'Administrator', 'Active', '2026-11-24 01:15:51'),
(5, 'Aidil', 'dispatcher01', 'aidil@gmail.com', '$2y$10$ZZIynGx4TmJ4oH51ZsVlguoBQVDWlqd/CMhXz4fqezndFWea75S.O', 'Dispatcher', 'Active', '2026-11-24 01:16:34'),
(6, 'Haniffsam', 'engineer01', 'hann@gmail.com', '$2y$10$XL5eqsaiL2k1SzUFa5JNFOkKCIxL/jxuKr6XnKPV6JX6h2StubqzG', 'Engineer', 'Active', '2026-11-24 01:17:22'),
(7, 'Admin', 'admin', 'admin@gmail.com', '$2y$10$/F7/N/Q/9Enn1f3XifHlP.KCvTFuDpsFSrhvVrI7KKEGSuCLUmSSm', 'Administrator', 'Active', '2026-11-24 01:24:50'),
(8, 'Haziq', 'SV001', 'haziq@gmail.com', '$2y$10$8roTx7.UujClcbVsWkGD6uTPtyh491zd1kITtLKh6FqHcQ0rHA1bK', 'Inspector', 'Active', '2026-11-24 12:10:59');

-- --------------------------------------------------------

--
-- Table structure for table `work_zones`
--

CREATE TABLE `work_zones` (
  `id` int(11) NOT NULL,
  `zone_name` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  `latitude` decimal(10,7) NOT NULL,
  `longitude` decimal(10,7) NOT NULL,
  `radius_m` int(11) NOT NULL DEFAULT 300,
  `status` enum('Planned','Active','Completed') NOT NULL DEFAULT 'Planned',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `assets`
--
ALTER TABLE `assets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `asset_code` (`asset_code`),
  ADD KEY `type_id` (`type_id`);

--
-- Indexes for table `asset_types`
--
ALTER TABLE `asset_types`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`),
  ADD UNIQUE KEY `prefix` (`prefix`);

--
-- Indexes for table `crews`
--
ALTER TABLE `crews`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `staff_code` (`staff_code`);

--
-- Indexes for table `crew_assignments`
--
ALTER TABLE `crew_assignments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `crew_id` (`crew_id`,`inspection_schedule_id`),
  ADD KEY `inspection_schedule_id` (`inspection_schedule_id`);

--
-- Indexes for table `dispatch_logs`
--
ALTER TABLE `dispatch_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `inspections`
--
ALTER TABLE `inspections`
  ADD PRIMARY KEY (`id`),
  ADD KEY `asset_id` (`asset_id`);

--
-- Indexes for table `inspection_schedules`
--
ALTER TABLE `inspection_schedules`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `inspection_code` (`inspection_code`),
  ADD KEY `asset_id` (`asset_id`),
  ADD KEY `vehicle_id` (`vehicle_id`),
  ADD KEY `start_time` (`start_time`,`end_time`);

--
-- Indexes for table `maintenance_issues`
--
ALTER TABLE `maintenance_issues`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `issue_code` (`issue_code`),
  ADD KEY `train_id` (`train_id`),
  ADD KEY `station_id` (`station_id`);

--
-- Indexes for table `routes`
--
ALTER TABLE `routes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `route_code` (`route_code`),
  ADD KEY `origin_station_id` (`origin_station_id`),
  ADD KEY `destination_station_id` (`destination_station_id`);

--
-- Indexes for table `schedules`
--
ALTER TABLE `schedules`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `schedule_code` (`schedule_code`),
  ADD KEY `train_id` (`train_id`),
  ADD KEY `route_id` (`route_id`);

--
-- Indexes for table `signals`
--
ALTER TABLE `signals`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `signal_code` (`signal_code`),
  ADD KEY `route_id` (`route_id`);

--
-- Indexes for table `stations`
--
ALTER TABLE `stations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `station_code` (`station_code`);

--
-- Indexes for table `trains`
--
ALTER TABLE `trains`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `train_code` (`train_code`);

--
-- Indexes for table `train_positions`
--
ALTER TABLE `train_positions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `train_id` (`train_id`),
  ADD KEY `station_id` (`station_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `work_zones`
--
ALTER TABLE `work_zones`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_work_zone_status` (`status`),
  ADD KEY `fk_work_zone_user` (`created_by`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `assets`
--
ALTER TABLE `assets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `asset_types`
--
ALTER TABLE `asset_types`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `crews`
--
ALTER TABLE `crews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `crew_assignments`
--
ALTER TABLE `crew_assignments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `dispatch_logs`
--
ALTER TABLE `dispatch_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=166;

--
-- AUTO_INCREMENT for table `inspections`
--
ALTER TABLE `inspections`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `inspection_schedules`
--
ALTER TABLE `inspection_schedules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `maintenance_issues`
--
ALTER TABLE `maintenance_issues`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `routes`
--
ALTER TABLE `routes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `schedules`
--
ALTER TABLE `schedules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `signals`
--
ALTER TABLE `signals`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `stations`
--
ALTER TABLE `stations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `trains`
--
ALTER TABLE `trains`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `train_positions`
--
ALTER TABLE `train_positions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `work_zones`
--
ALTER TABLE `work_zones`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `assets`
--
ALTER TABLE `assets`
  ADD CONSTRAINT `assets_ibfk_1` FOREIGN KEY (`type_id`) REFERENCES `asset_types` (`id`);

--
-- Constraints for table `crew_assignments`
--
ALTER TABLE `crew_assignments`
  ADD CONSTRAINT `crew_assignments_ibfk_1` FOREIGN KEY (`crew_id`) REFERENCES `crews` (`id`),
  ADD CONSTRAINT `crew_assignments_ibfk_2` FOREIGN KEY (`inspection_schedule_id`) REFERENCES `inspection_schedules` (`id`);

--
-- Constraints for table `dispatch_logs`
--
ALTER TABLE `dispatch_logs`
  ADD CONSTRAINT `dispatch_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `inspections`
--
ALTER TABLE `inspections`
  ADD CONSTRAINT `inspections_ibfk_1` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `inspection_schedules`
--
ALTER TABLE `inspection_schedules`
  ADD CONSTRAINT `inspection_schedules_ibfk_1` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`),
  ADD CONSTRAINT `inspection_schedules_ibfk_2` FOREIGN KEY (`vehicle_id`) REFERENCES `trains` (`id`);

--
-- Constraints for table `maintenance_issues`
--
ALTER TABLE `maintenance_issues`
  ADD CONSTRAINT `maintenance_issues_ibfk_1` FOREIGN KEY (`train_id`) REFERENCES `trains` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `maintenance_issues_ibfk_2` FOREIGN KEY (`station_id`) REFERENCES `stations` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `routes`
--
ALTER TABLE `routes`
  ADD CONSTRAINT `routes_ibfk_1` FOREIGN KEY (`origin_station_id`) REFERENCES `stations` (`id`),
  ADD CONSTRAINT `routes_ibfk_2` FOREIGN KEY (`destination_station_id`) REFERENCES `stations` (`id`);

--
-- Constraints for table `schedules`
--
ALTER TABLE `schedules`
  ADD CONSTRAINT `schedules_ibfk_1` FOREIGN KEY (`train_id`) REFERENCES `trains` (`id`),
  ADD CONSTRAINT `schedules_ibfk_2` FOREIGN KEY (`route_id`) REFERENCES `routes` (`id`);

--
-- Constraints for table `signals`
--
ALTER TABLE `signals`
  ADD CONSTRAINT `signals_ibfk_1` FOREIGN KEY (`route_id`) REFERENCES `routes` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `train_positions`
--
ALTER TABLE `train_positions`
  ADD CONSTRAINT `train_positions_ibfk_1` FOREIGN KEY (`train_id`) REFERENCES `trains` (`id`),
  ADD CONSTRAINT `train_positions_ibfk_2` FOREIGN KEY (`station_id`) REFERENCES `stations` (`id`);

--
-- Constraints for table `work_zones`
--
ALTER TABLE `work_zones`
  ADD CONSTRAINT `fk_work_zone_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
