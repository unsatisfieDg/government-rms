-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 08, 2026 at 05:34 PM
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
-- Database: `gov_rms_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `record_id` int(10) UNSIGNED DEFAULT NULL,
  `action` varchar(64) NOT NULL,
  `details` varchar(500) DEFAULT NULL,
  `ip_address` varchar(45) NOT NULL,
  `row_hash` varchar(64) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `user_id`, `record_id`, `action`, `details`, `ip_address`, `row_hash`, `created_at`) VALUES
(1, 2, 1, 'UPLOADED', 'Registered RMS-2026-0001', '127.0.0.1', '', '2026-12-08 17:42:20'),
(2, 2, 2, 'UPLOADED', 'Registered RMS-2026-0002', '127.0.0.1', '', '2026-12-08 17:42:20'),
(3, 1, 4, 'UPLOADED', 'Registered RMS-2026-0004', '127.0.0.1', '', '2026-12-08 17:42:20'),
(4, NULL, NULL, 'FAILED_LOGIN', 'Failed login for email: admin@gov-rms.local', '::1', '', '2026-12-08 17:46:31'),
(5, NULL, NULL, 'FAILED_LOGIN', 'Failed login for email: admin@gov-rms.local', '::1', '', '2026-12-08 17:46:39'),
(6, NULL, NULL, 'FAILED_LOGIN', 'Failed login for email: admin@gov-rms.local', '::1', '', '2026-12-08 17:49:34'),
(7, NULL, NULL, 'FAILED_LOGIN', 'Failed login for email: admin@gov-rms.local', '::1', '', '2026-12-08 17:49:38'),
(8, NULL, NULL, 'FAILED_LOGIN', 'Failed login for email: admin@gov-rms.local', '::1', '', '2026-12-08 17:49:47'),
(9, NULL, NULL, 'LOCKOUT_TRIGGERED', 'Lockout triggered for email: admin@gov-rms.local', '::1', '', '2026-12-08 17:49:47'),
(10, NULL, NULL, 'LOCKOUT_TRIGGERED', 'Lockout triggered for email: admin@gov-rms.local', '::1', '', '2026-12-08 17:49:52'),
(11, NULL, NULL, 'FAILED_LOGIN', 'Failed login for email: admin@gov-rms.local', '::1', '', '2026-12-08 17:54:33'),
(12, NULL, NULL, 'FAILED_LOGIN', 'Failed login for email: admin@gov-rms.local', '::1', '', '2026-12-08 17:54:41'),
(13, NULL, NULL, 'FAILED_LOGIN', 'Failed login for email: records@gov-rms.local', '::1', '', '2026-12-08 17:56:02'),
(14, 2, NULL, 'LOGIN', 'User logged in successfully', '::1', '', '2026-12-08 18:01:33'),
(15, 3, NULL, 'LOGIN', 'User logged in successfully', '::1', '', '2026-12-08 18:05:23'),
(16, 1, NULL, 'LOGIN', 'User logged in successfully', '::1', '', '2026-12-08 18:06:04'),
(17, 1, NULL, 'LOGIN', 'User logged in successfully', '::1', '', '2026-12-08 18:19:59'),
(18, 1, NULL, 'VIEWED', 'Viewed RMS-2026-0019', '::1', '', '2026-12-08 18:50:30'),
(19, 1, NULL, 'VIEWED', 'Viewed RMS-2026-0020', '::1', '', '2026-12-08 18:50:34'),
(20, 1, NULL, 'VIEWED', 'Viewed RMS-2026-0020', '::1', '', '2026-12-08 18:56:39'),
(21, 1, NULL, 'VIEWED', 'Viewed RMS-2026-0019', '::1', '', '2026-12-08 18:56:48'),
(22, 1, NULL, 'VIEWED', 'Viewed RMS-2026-0019', '::1', '', '2026-12-08 18:56:52'),
(23, 1, NULL, 'VIEWED', 'Viewed RMS-2026-0020', '::1', '', '2026-12-08 19:02:56'),
(24, 1, NULL, 'LOGIN', 'User logged in successfully', '::1', '', '2026-12-08 20:14:00'),
(25, 1, NULL, 'VIEWED', 'Viewed RMS-2026-0020', '::1', '', '2026-12-08 20:14:03'),
(26, 1, NULL, 'VIEWED', 'Viewed RMS-2026-0019', '::1', '', '2026-12-08 20:14:06'),
(27, 1, NULL, 'VIEWED', 'Viewed RMS-2026-0018', '::1', '', '2026-12-08 20:14:08'),
(28, 1, NULL, 'VIEWED', 'Viewed RMS-2026-0017', '::1', '', '2026-12-08 20:14:09'),
(29, NULL, NULL, 'FAILED_LOGIN', 'Failed login for email: admin@gov-rms.local', '::1', '', '2026-12-08 21:19:24'),
(30, NULL, NULL, 'FAILED_LOGIN', 'Failed login for email: admin@gov-rms.local', '::1', '', '2026-12-08 21:19:34'),
(31, NULL, NULL, 'FAILED_LOGIN', 'Failed login for email: admin@gov-rms.local', '::1', '', '2026-12-08 21:19:43'),
(32, 1, NULL, 'LOGIN', 'User logged in successfully', '::1', '', '2026-12-08 21:24:03'),
(33, 1, NULL, 'EXPORTED_REPORT', 'Exported 20 records to CSV', '::1', '', '2026-12-08 21:25:16'),
(34, 3, NULL, 'LOGIN', 'User logged in successfully', '::1', '', '2026-12-08 21:27:39'),
(35, 2, NULL, 'LOGIN', 'User logged in successfully', '::1', '', '2026-12-08 21:29:18'),
(36, 2, NULL, 'VIEWED', 'Viewed RMS-2026-0020', '::1', '', '2026-12-08 21:30:31'),
(37, 2, NULL, 'EXPORTED_REPORT', 'Exported 20 records to CSV', '::1', '', '2026-12-08 21:33:29'),
(38, NULL, NULL, 'FAILED_LOGIN', 'Failed login for email: admin@gov-rms.local', '::1', '', '2026-12-08 22:52:16'),
(39, 1, NULL, 'LOGIN', 'User logged in successfully', '::1', '', '2026-12-08 22:52:25'),
(40, 1, NULL, 'VIEWED', 'Viewed RMS-2026-0020', '::1', '', '2026-12-08 22:52:31'),
(41, 1, NULL, 'VIEWED', 'Viewed RMS-2026-0020', '::1', '', '2026-12-08 22:53:32'),
(42, 1, 21, 'UPLOADED', 'Registered RMS-2026-0021 (Internal)', '::1', '', '2026-12-08 22:54:41'),
(43, 1, 21, 'VIEWED', 'Viewed RMS-2026-0021', '::1', '', '2026-12-08 22:54:48'),
(44, 1, 21, 'ROUTED', 'Routed RMS-2026-0021 to office #1 (Approved)', '::1', '', '2026-12-08 22:55:03'),
(45, 1, 21, 'VIEWED', 'Viewed RMS-2026-0021', '::1', '', '2026-12-08 22:55:09'),
(46, NULL, NULL, 'PUBLIC_VIEWED', 'Public viewed RMS-2026-0015', '::1', '', '2026-12-08 23:03:58'),
(47, 1, NULL, 'LOGIN', 'User logged in successfully', '::1', '', '2026-12-08 23:05:27'),
(48, 1, 21, 'VIEWED', 'Viewed RMS-2026-0021', '::1', '', '2026-12-08 23:09:34'),
(49, 1, NULL, 'UPDATED_SETTINGS', 'Updated system settings', '::1', '', '2026-12-08 23:12:39'),
(50, 1, NULL, 'VIEWED', 'Viewed RMS-2026-0017', '::1', '', '2026-12-08 23:27:11'),
(51, 1, NULL, 'VIEWED', 'Viewed RMS-2026-0012', '::1', '', '2026-12-08 23:29:06'),
(52, 1, NULL, 'ROUTED', 'Routed RMS-2026-0012 to office #3 (Archived)', '::1', '', '2026-12-08 23:30:37'),
(53, 1, 5, 'ROUTED', 'Routed RMS-2026-0005 to office #5 (Approved)', '::1', '', '2026-12-08 23:31:06'),
(54, 1, 5, 'VIEWED', 'Viewed RMS-2026-0005', '::1', '', '2026-12-08 23:31:10'),
(55, 1, 5, 'ROUTED', 'Routed RMS-2026-0005 to office #5 (Approved)', '::1', '', '2026-12-08 23:31:16'),
(56, 1, 5, 'ROUTED', 'Routed RMS-2026-0005 to office #5 (Archived)', '::1', '', '2026-12-08 23:31:24'),
(57, 1, NULL, 'ROUTED', 'Routed RMS-2026-0017 to office #3 (Approved)', '::1', '', '2026-12-08 23:36:21'),
(58, 1, 21, 'ROUTED', 'Routed RMS-2026-0021 to office #3 (In Review)', '::1', '', '2026-12-08 23:37:07'),
(59, 1, 21, 'ROUTED', 'Routed RMS-2026-0021 to office #3 (Approved)', '::1', '', '2026-12-08 23:37:17'),
(60, 1, 21, 'ROUTED', 'Routed RMS-2026-0021 to office #3 (In Review)', '::1', '', '2026-12-08 23:39:40'),
(61, 1, 21, 'ROUTED', 'Routed RMS-2026-0021 to office #3 (Approved)', '::1', '', '2026-12-08 23:39:51'),
(62, 1, 21, 'ROUTED', 'Routed RMS-2026-0021 to office #3 (Pending)', '::1', '', '2026-12-08 23:40:07'),
(63, 1, 21, 'VIEWED', 'Viewed RMS-2026-0021', '::1', '', '2026-12-08 23:40:13'),
(64, 1, 21, 'ROUTED', 'Routed RMS-2026-0021 to office #3 (In Review)', '::1', '', '2026-12-08 23:40:21'),
(65, 1, 21, 'ROUTED', 'Routed RMS-2026-0021 to office #3 (Approved)', '::1', '', '2026-12-08 23:40:55'),
(66, 1, 21, 'ROUTED', 'Routed RMS-2026-0021 to office #3 (Pending)', '::1', '', '2026-12-08 23:43:02'),
(67, 1, 21, 'VIEWED', 'Viewed RMS-2026-0021', '::1', '', '2026-12-08 23:43:18'),
(68, 1, 21, 'ROUTED', 'Routed RMS-2026-0021 to office #3 (Approved)', '::1', '', '2026-12-08 23:43:22'),
(69, 1, 21, 'ROUTED', 'Routed RMS-2026-0021 to office #3 (In Review)', '::1', '', '2026-12-08 23:48:48'),
(70, 1, 21, 'VIEWED', 'Viewed RMS-2026-0021', '::1', '', '2026-12-08 23:49:01'),
(71, 1, 21, 'ROUTED', 'Routed RMS-2026-0021 to office #3 (Approved)', '::1', '', '2026-12-08 23:49:10'),
(72, 1, 21, 'ROUTED', 'Routed RMS-2026-0021 to office #3 (Archived)', '::1', '', '2026-12-08 23:49:45'),
(73, 1, 21, 'ROUTED', 'Routed RMS-2026-0021 to office #3 (Approved)', '::1', '', '2026-12-08 23:49:50'),
(74, 1, 5, 'ROUTED', 'Routed RMS-2026-0005 to office #5 (In Review)', '::1', '', '2026-12-09 00:08:10'),
(75, 1, 7, 'ROUTED', 'Routed RMS-2026-0007 to office #2 (Archived)', '::1', '', '2026-12-09 00:10:17'),
(76, 1, 5, 'ROUTED', 'Routed RMS-2026-0005 to office #5 (Approved)', '::1', '', '2026-12-09 00:10:32'),
(77, 1, 7, 'ROUTED', 'Routed RMS-2026-0007 to office #2 (Approved)', '::1', '', '2026-12-09 00:10:47'),
(78, 3, NULL, 'LOGIN', 'User logged in successfully', '::1', '', '2026-12-09 00:11:34'),
(79, 2, NULL, 'LOGIN', 'User logged in successfully', '::1', '', '2026-12-09 00:12:07'),
(80, 1, NULL, 'LOGIN', 'User logged in successfully', '::1', '', '2026-12-09 00:12:36'),
(81, 1, NULL, 'LOGIN', 'User logged in successfully', '::1', '30a3cd138b216d0cfc9ae14b0161203c70c37c8a8452c738ec2b19e2da308685', '2026-12-09 00:25:40');

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `email` varchar(190) NOT NULL,
  `attempted_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `offices`
--

CREATE TABLE `offices` (
  `id` int(10) UNSIGNED NOT NULL,
  `code` varchar(20) NOT NULL,
  `name` varchar(150) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `offices`
--

INSERT INTO `offices` (`id`, `code`, `name`) VALUES
(1, 'EXEC', 'Office of the Chief Executive'),
(2, 'GSO', 'General Services & Records Office'),
(3, 'ITD', 'Information Technology Division'),
(4, 'FIN', 'Budget & Finance Office'),
(5, 'ENG', 'Engineering & Public Works Office');

-- --------------------------------------------------------

--
-- Table structure for table `records`
--

CREATE TABLE `records` (
  `id` int(10) UNSIGNED NOT NULL,
  `reference_no` varchar(50) NOT NULL,
  `title` varchar(255) NOT NULL,
  `doc_type` enum('Ordinance','Resolution','Memorandum','Contract','Financial Report','Correspondence','Other') NOT NULL DEFAULT 'Other',
  `source_agency` varchar(150) DEFAULT NULL,
  `registration_no` varchar(80) DEFAULT NULL,
  `security_level` enum('Public','Internal','Confidential') NOT NULL DEFAULT 'Internal',
  `file_path` varchar(255) NOT NULL,
  `file_sha256` varchar(64) NOT NULL DEFAULT '',
  `original_filename` varchar(255) NOT NULL,
  `status` enum('Pending','In Review','Approved','Archived','Disposed') NOT NULL DEFAULT 'Pending',
  `origin_office_id` int(10) UNSIGNED NOT NULL,
  `current_office_id` int(10) UNSIGNED NOT NULL,
  `date_received_source` date DEFAULT NULL,
  `date_forwarded` date DEFAULT NULL,
  `endorsement_date` date DEFAULT NULL,
  `date_mailed` date DEFAULT NULL,
  `tracking_no` varchar(80) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `retention_until` date NOT NULL,
  `version` int(11) NOT NULL DEFAULT 1,
  `created_by` int(10) UNSIGNED NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `records`
--

INSERT INTO `records` (`id`, `reference_no`, `title`, `doc_type`, `source_agency`, `registration_no`, `security_level`, `file_path`, `file_sha256`, `original_filename`, `status`, `origin_office_id`, `current_office_id`, `date_received_source`, `date_forwarded`, `endorsement_date`, `date_mailed`, `tracking_no`, `remarks`, `retention_until`, `version`, `created_by`, `created_at`) VALUES
(1, 'RMS-2026-0001', 'Annual Public Transparency and Open Data Ordinance', 'Ordinance', NULL, NULL, 'Public', 'sample_ordinance_2026_0001.pdf', '', 'ordinance_0001.pdf', 'Approved', 1, 2, NULL, NULL, NULL, NULL, NULL, NULL, '2036-12-31', 1, 2, '2026-12-08 17:42:20'),
(2, 'RMS-2026-0002', 'Resolution Adopting Standard Records Retention Schedule', 'Resolution', NULL, NULL, 'Public', 'sample_resolution_2026_0002.pdf', '', 'resolution_0002.pdf', 'Approved', 2, 2, NULL, NULL, NULL, NULL, NULL, NULL, '2036-12-31', 1, 2, '2026-12-08 17:42:20'),
(3, 'RMS-2026-0003', 'Q1 Infrastructure Maintenance Budget Allocation', 'Financial Report', NULL, NULL, 'Internal', 'sample_finance_2026_0003.pdf', '', 'q1_budget.pdf', 'In Review', 4, 4, NULL, NULL, NULL, NULL, NULL, NULL, '2031-12-31', 1, 2, '2026-12-08 17:42:20'),
(4, 'RMS-2026-0004', 'Executive Memorandum on Cybersecurity Compliance', 'Memorandum', NULL, NULL, 'Confidential', 'sample_exec_2026_0004.pdf', '', 'cyber_memo.pdf', 'Pending', 1, 3, NULL, NULL, NULL, NULL, NULL, NULL, '2030-06-30', 1, 1, '2026-12-08 17:42:20'),
(5, 'RMS-2026-0005', 'Public Works Road Rehabilitation Contract', 'Contract', NULL, NULL, 'Public', 'sample_eng_2026_0005.pdf', '', 'road_contract.pdf', 'Approved', 5, 5, NULL, NULL, NULL, NULL, NULL, NULL, '2026-01-15', 6, 2, '2026-12-08 17:42:20'),
(6, 'RMS-2026-0006', 'Public Hearing Notice on Annual Budget Proposal', 'Memorandum', NULL, NULL, 'Public', 'sample_pub_2026_0006.pdf', '', 'public_hearing_notice.pdf', 'Approved', 4, 2, NULL, NULL, NULL, NULL, NULL, NULL, '2031-12-31', 1, 2, '2026-12-08 18:11:48'),
(7, 'RMS-2026-0007', 'Ordinance Establishing Digital Archiving Standards', 'Ordinance', NULL, NULL, 'Public', 'sample_ord_2026_0007.pdf', '', 'digital_archiving_ord.pdf', 'Approved', 3, 2, NULL, NULL, NULL, NULL, NULL, NULL, '2036-12-31', 3, 2, '2026-12-08 18:11:48'),
(8, 'RMS-2026-0008', 'Q2 Procurement Plan for Office Equipment', 'Financial Report', NULL, NULL, 'Internal', 'sample_fin_2026_0008.pdf', '', 'q2_procurement_plan.pdf', 'Pending', 2, 4, NULL, NULL, NULL, NULL, NULL, NULL, '2031-06-30', 1, 2, '2026-12-08 18:11:48'),
(9, 'RMS-2026-0009', 'Bridge Structural Inspection & Safety Report', 'Other', NULL, NULL, 'Internal', 'sample_eng_2026_0009.pdf', '', 'bridge_inspection.pdf', 'In Review', 5, 5, NULL, NULL, NULL, NULL, NULL, NULL, '2034-12-31', 1, 2, '2026-12-08 18:11:48'),
(10, 'RMS-2026-0010', 'Personnel Disciplinary Review Case File', 'Correspondence', NULL, NULL, 'Confidential', 'sample_exec_2026_0010.pdf', '', 'disciplinary_case.pdf', 'In Review', 1, 1, NULL, NULL, NULL, NULL, NULL, NULL, '2036-12-31', 1, 1, '2026-12-08 18:11:48'),
(21, 'RMS-2026-0021', 'Dg Cutiepatootie', 'Ordinance', NULL, NULL, 'Internal', '383955f84e5a44de009a58195aad4642.png', '', 'image0 (1).png', 'Approved', 3, 3, NULL, NULL, NULL, NULL, NULL, NULL, '2031-12-08', 15, 1, '2026-12-08 22:54:41');

-- --------------------------------------------------------

--
-- Table structure for table `record_routings`
--

CREATE TABLE `record_routings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `record_id` int(10) UNSIGNED NOT NULL,
  `from_office_id` int(10) UNSIGNED NOT NULL,
  `to_office_id` int(10) UNSIGNED NOT NULL,
  `status_assigned` enum('Pending','In Review','Approved','Archived','Disposed') NOT NULL,
  `remarks` varchar(500) DEFAULT NULL,
  `attached_file_path` varchar(255) DEFAULT NULL,
  `attached_file_sha256` varchar(64) DEFAULT NULL,
  `attached_original_name` varchar(255) DEFAULT NULL,
  `routed_by` int(10) UNSIGNED NOT NULL,
  `routed_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `record_routings`
--

INSERT INTO `record_routings` (`id`, `record_id`, `from_office_id`, `to_office_id`, `status_assigned`, `remarks`, `attached_file_path`, `attached_file_sha256`, `attached_original_name`, `routed_by`, `routed_at`) VALUES
(1, 1, 1, 2, 'Approved', 'Signed and transmitted to General Services & Records Office for archiving.', NULL, NULL, NULL, 2, '2026-12-08 17:42:20'),
(2, 3, 4, 4, 'In Review', 'Initial budget review within Budget & Finance Office.', NULL, NULL, NULL, 2, '2026-12-08 17:42:20'),
(3, 4, 1, 3, 'Pending', 'Routed to Information Technology Division for implementation.', NULL, NULL, NULL, 1, '2026-12-08 17:42:20'),
(4, 21, 3, 3, 'Pending', 'Initial record registration.', NULL, NULL, NULL, 1, '2026-12-08 22:54:41'),
(5, 21, 3, 1, 'Approved', '', NULL, NULL, NULL, 1, '2026-12-08 22:55:03'),
(7, 5, 5, 5, 'Approved', '', NULL, NULL, NULL, 1, '2026-12-08 23:31:06'),
(8, 5, 5, 5, 'Approved', '', NULL, NULL, NULL, 1, '2026-12-08 23:31:16'),
(9, 5, 5, 5, 'Archived', '', NULL, NULL, NULL, 1, '2026-12-08 23:31:24'),
(11, 21, 1, 3, 'In Review', '', NULL, NULL, NULL, 1, '2026-12-08 23:37:07'),
(12, 21, 3, 3, 'Approved', '', NULL, NULL, NULL, 1, '2026-12-08 23:37:17'),
(13, 21, 3, 3, 'In Review', '', NULL, NULL, NULL, 1, '2026-12-08 23:39:40'),
(14, 21, 3, 3, 'Approved', '', NULL, NULL, NULL, 1, '2026-12-08 23:39:51'),
(15, 21, 3, 3, 'Pending', '', NULL, NULL, NULL, 1, '2026-12-08 23:40:07'),
(16, 21, 3, 3, 'In Review', '', NULL, NULL, NULL, 1, '2026-12-08 23:40:21'),
(17, 21, 3, 3, 'Approved', '', NULL, NULL, NULL, 1, '2026-12-08 23:40:55'),
(18, 21, 3, 3, 'Pending', '', NULL, NULL, NULL, 1, '2026-12-08 23:43:02'),
(19, 21, 3, 3, 'Approved', '', NULL, NULL, NULL, 1, '2026-12-08 23:43:22'),
(20, 21, 3, 3, 'In Review', '', NULL, NULL, NULL, 1, '2026-12-08 23:48:48'),
(21, 21, 3, 3, 'Approved', '', NULL, NULL, NULL, 1, '2026-12-08 23:49:10'),
(22, 21, 3, 3, 'Archived', '', NULL, NULL, NULL, 1, '2026-12-08 23:49:45'),
(23, 21, 3, 3, 'Approved', '', NULL, NULL, NULL, 1, '2026-12-08 23:49:50'),
(24, 5, 5, 5, 'In Review', '', NULL, NULL, NULL, 1, '2026-12-09 00:08:10'),
(25, 7, 2, 2, 'Archived', '', NULL, NULL, NULL, 1, '2026-12-09 00:10:17'),
(26, 5, 5, 5, 'Approved', '', NULL, NULL, NULL, 1, '2026-12-09 00:10:32'),
(27, 7, 2, 2, 'Approved', '', NULL, NULL, NULL, 1, '2026-12-09 00:10:47');

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `setting_key` varchar(64) NOT NULL,
  `setting_value` text NOT NULL,
  `updated_by` int(10) UNSIGNED DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`setting_key`, `setting_value`, `updated_by`, `updated_at`) VALUES
('allowed_sources', 'Internal Office,Municipality / LGU,National Agency,External Contractor,Citizen / Public', 1, '2026-12-08 15:12:39'),
('doc_code_prefix', 'RMS', 1, '2026-12-08 15:12:39'),
('max_upload_mb', '10', 1, '2026-12-08 15:12:39'),
('office_division', 'Records Management', 1, '2026-12-08 15:12:39'),
('org_name', 'Practice', 1, '2026-12-08 15:12:39'),
('report_title', 'Practice', 1, '2026-12-08 15:12:39'),
('system_name', 'Government Records Management System', 1, '2026-12-08 15:12:39'),
('workflow_statuses', 'Received,For Checking,For Review,For Signature,Approved,Mailed / Released,Returned,Archived', 1, '2026-12-08 15:12:39');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `email` varchar(190) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('staff','records_officer','admin') NOT NULL DEFAULT 'staff',
  `office_id` int(10) UNSIGNED NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `active_session_id` varchar(128) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `password_hash`, `role`, `office_id`, `is_active`, `active_session_id`, `created_at`) VALUES
(1, 'System Administrator', 'admin@gov-rms.local', '$2y$12$dBgYXtSw1xmU.h2/kuPSd.N3tuF1LRdMobK1Du8LeKQpklmDA0.i2', 'admin', 3, 1, '66j9ni79k2g9sgi4269b3am955', '2026-12-08 17:42:20'),
(2, 'Records Officer', 'records@gov-rms.local', '$2y$12$dBgYXtSw1xmU.h2/kuPSd.N3tuF1LRdMobK1Du8LeKQpklmDA0.i2', 'records_officer', 2, 1, NULL, '2026-12-08 17:42:20'),
(3, 'Finance Staff', 'staff@gov-rms.local', '$2y$12$dBgYXtSw1xmU.h2/kuPSd.N3tuF1LRdMobK1Du8LeKQpklmDA0.i2', 'staff', 4, 1, NULL, '2026-12-08 17:42:20');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_audit_user` (`user_id`),
  ADD KEY `fk_audit_record` (`record_id`),
  ADD KEY `idx_audit_created` (`created_at`);

--
-- Indexes for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ip_email_time` (`ip_address`,`email`,`attempted_at`);

--
-- Indexes for table `offices`
--
ALTER TABLE `offices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indexes for table `records`
--
ALTER TABLE `records`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `reference_no` (`reference_no`),
  ADD KEY `fk_records_origin` (`origin_office_id`),
  ADD KEY `fk_records_creator` (`created_by`),
  ADD KEY `idx_public_search` (`security_level`,`doc_type`,`created_at`),
  ADD KEY `idx_office_status` (`current_office_id`,`status`,`created_at`),
  ADD KEY `idx_retention` (`retention_until`),
  ADD KEY `idx_source_created` (`source_agency`,`created_at`);
ALTER TABLE `records` ADD FULLTEXT KEY `ft_title_ref` (`title`,`reference_no`);

--
-- Indexes for table `record_routings`
--
ALTER TABLE `record_routings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_routings_from` (`from_office_id`),
  ADD KEY `fk_routings_to` (`to_office_id`),
  ADD KEY `fk_routings_user` (`routed_by`),
  ADD KEY `idx_record_route` (`record_id`,`routed_at`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`setting_key`),
  ADD KEY `fk_settings_user` (`updated_by`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `fk_users_office` (`office_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=82;

--
-- AUTO_INCREMENT for table `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `offices`
--
ALTER TABLE `offices`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `records`
--
ALTER TABLE `records`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `record_routings`
--
ALTER TABLE `record_routings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `fk_audit_record` FOREIGN KEY (`record_id`) REFERENCES `records` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `records`
--
ALTER TABLE `records`
  ADD CONSTRAINT `fk_records_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_records_current` FOREIGN KEY (`current_office_id`) REFERENCES `offices` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_records_origin` FOREIGN KEY (`origin_office_id`) REFERENCES `offices` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `record_routings`
--
ALTER TABLE `record_routings`
  ADD CONSTRAINT `fk_routings_from` FOREIGN KEY (`from_office_id`) REFERENCES `offices` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_routings_record` FOREIGN KEY (`record_id`) REFERENCES `records` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_routings_to` FOREIGN KEY (`to_office_id`) REFERENCES `offices` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_routings_user` FOREIGN KEY (`routed_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD CONSTRAINT `fk_settings_user` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_office` FOREIGN KEY (`office_id`) REFERENCES `offices` (`id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
