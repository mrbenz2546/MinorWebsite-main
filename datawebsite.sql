-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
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
-- Database: `datawebsite`
--

-- --------------------------------------------------------

--
-- Table structure for table `account`
--

CREATE TABLE `account` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `emp_id` varchar(20) DEFAULT NULL,
  `email` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('super_admin','admin','employee') DEFAULT 'employee',
  `status` enum('pending','active','disabled') DEFAULT 'active',
  PRIMARY KEY (`id`),
  KEY `emp_id` (`emp_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `employee_info`
--

CREATE TABLE `employee_info` (
  `emp_id` varchar(20) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `line_id` varchar(50) DEFAULT NULL,
  `phone_number` varchar(15) DEFAULT NULL,
  `profile_img` varchar(255) DEFAULT NULL,
  `work_status` enum('ว่าง','ไม่ว่าง') DEFAULT 'ว่าง',
  `activity_status` enum('ทำงาน','OT','หยุด','ลา') DEFAULT NULL,
  `created_at` date DEFAULT curdate(),
  PRIMARY KEY (`emp_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `employee_schedule`
--

CREATE TABLE `employee_schedule` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `emp_id` varchar(50) DEFAULT NULL,
  `work_date` date DEFAULT NULL,
  `status_to_update` enum('ทำงาน','หยุด','ลา','OT') DEFAULT NULL,
  `shift_code` varchar(10) DEFAULT NULL,
  `job_location_link` text DEFAULT NULL,
  `job_name` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_emp_date` (`emp_id`, `work_date`),
  KEY `emp_id` (`emp_id`),
  CONSTRAINT `employee_schedule_ibfk_1` FOREIGN KEY (`emp_id`) REFERENCES `employee_info` (`emp_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `map`
--

CREATE TABLE `map` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `place_name` varchar(255) NOT NULL,
  `lat` decimal(10,7) DEFAULT NULL,
  `lng` decimal(10,7) DEFAULT NULL,
  `google_map_link` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `work`
--

CREATE TABLE `work` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `emp_id` varchar(20) NOT NULL,
  `map_id` int(11) NOT NULL,
  `place_name` varchar(255) DEFAULT NULL,
  `job_detail` text DEFAULT NULL,
  `start_time` datetime DEFAULT NULL,
  `status` enum('planned','active') DEFAULT 'planned',
  PRIMARY KEY (`id`),
  KEY `map_id` (`map_id`),
  KEY `emp_id` (`emp_id`),
  CONSTRAINT `work_ibfk_1` FOREIGN KEY (`map_id`) REFERENCES `map` (`id`),
  CONSTRAINT `work_ibfk_2` FOREIGN KEY (`emp_id`) REFERENCES `employee_info` (`emp_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `work_devices`
--

CREATE TABLE `work_devices` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `work_id` int(11) NOT NULL,
  `action` enum('spare','replace','return') DEFAULT 'spare',
  `device_type` varchar(255) NOT NULL,
  `qty` int(11) DEFAULT 1,
  `device_name` varchar(255) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `work_id` (`work_id`),
  CONSTRAINT `work_devices_ibfk_1` FOREIGN KEY (`work_id`) REFERENCES `work` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `history`
--

CREATE TABLE `history` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `emp_id` varchar(20) DEFAULT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `place_name` varchar(255) DEFAULT NULL,
  `job_detail` text DEFAULT NULL,
  `start_time` datetime DEFAULT NULL,
  `end_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `emp_id` varchar(20) NOT NULL,
  `work_id` int(11) DEFAULT NULL,
  `type` enum('assigned','started','ot','near_deadline','completed') DEFAULT 'assigned',
  `title` varchar(255) NOT NULL,
  `message` text DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `deleted_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `emp_id` (`emp_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `shift_settings`
--

CREATE TABLE `shift_settings` (
  `shift_code` varchar(10) NOT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `color_code` varchar(7) DEFAULT NULL,
  PRIMARY KEY (`shift_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `shift_settings`
--

INSERT INTO `shift_settings` (`shift_code`, `start_time`, `end_time`, `color_code`) VALUES
('H', NULL, NULL, '#8ea9db'),
('M1', '07:00:00', '16:00:00', '#ffffff'),
('M2', '07:30:00', '16:30:00', '#ffffff'),
('M3', '08:30:00', '17:30:00', '#ffffff'),
('M4', '11:00:00', '20:00:00', '#ffffff'),
('M5', '15:00:00', '24:00:00', '#ffffff'),
('OT1', '07:00:00', '17:00:00', '#c1f0c1'),
('P', NULL, NULL, '#ffccff'),
('V', NULL, NULL, '#ffc000');

-- --------------------------------------------------------
-- ข้อมูลตัวอย่าง (Sample Data)
-- --------------------------------------------------------

--
-- ข้อมูลพนักงาน
--
INSERT INTO `employee_info` (`emp_id`, `full_name`, `line_id`, `phone_number`, `profile_img`, `work_status`, `activity_status`) VALUES
('EMP001', 'นายสมชาย ใจดี', 'somchai_line', '0812345678', NULL, 'ว่าง', 'หยุด'),
('EMP002', 'นางสาวสมศรี มีสุข', 'somsri_line', '0823456789', NULL, 'ไม่ว่าง', 'ทำงาน'),
('EMP003', 'นายมานะ ขยันเรียน', 'mana_line', '0834567890', NULL, 'ว่าง', NULL),
('EMP007', 'วรพล อุดม', 'worapon_line', '0845678901', NULL, 'ว่าง', NULL),
('EMP009', 'นายสมบัติ รวยมาก', 'sombat_line', '0856789012', NULL, 'ว่าง', 'ทำงาน'),
('EMP011', 'Mr good job', 'goodjob_line', '0867890123', NULL, 'ไม่ว่าง', 'ทำงาน'),
('EMP0076', 'นายธีรพงศ์ สุดเท่มาก', 'teerapong_line', '0878901234', NULL, 'ว่าง', NULL),
('EMP099', 'นายมีดี สุดยอด', 'meedee_line', '0889012345', NULL, 'ว่าง', NULL);

--
-- บัญชีผู้ใช้ (password = password_hash('1234', PASSWORD_DEFAULT))
--
INSERT INTO `account` (`emp_id`, `email`, `username`, `password`, `role`, `status`) VALUES
('EMP001', 'admin01@test.com', 'admin01', '$2y$10$YEQmMqWBK0sUGGPvFDVJcOZfo5aKBiHGBSfLYhHSImOAPwwp1GCaG', 'super_admin', 'active'),
('EMP002', 'somsri@test.com', 'somsri', '$2y$10$YEQmMqWBK0sUGGPvFDVJcOZfo5aKBiHGBSfLYhHSImOAPwwp1GCaG', 'admin', 'active'),
('EMP003', 'mana@test.com', 'mana', '$2y$10$YEQmMqWBK0sUGGPvFDVJcOZfo5aKBiHGBSfLYhHSImOAPwwp1GCaG', 'employee', 'active'),
('EMP007', 'worapon@test.com', 'worapon', '$2y$10$YEQmMqWBK0sUGGPvFDVJcOZfo5aKBiHGBSfLYhHSImOAPwwp1GCaG', 'employee', 'active'),
('EMP011', 'goodjob@test.com', 'goodjob', '$2y$10$YEQmMqWBK0sUGGPvFDVJcOZfo5aKBiHGBSfLYhHSImOAPwwp1GCaG', 'employee', 'active'),
('EMP0076', 'teerapong@test.com', 'teerapong', '$2y$10$YEQmMqWBK0sUGGPvFDVJcOZfo5aKBiHGBSfLYhHSImOAPwwp1GCaG', 'employee', 'active'),
('EMP099', 'meedee@test.com', 'meedee', '$2y$10$YEQmMqWBK0sUGGPvFDVJcOZfo5aKBiHGBSfLYhHSImOAPwwp1GCaG', 'employee', 'active');

--
-- สถานที่ (map)
--
INSERT INTO `map` (`id`, `place_name`, `lat`, `lng`, `google_map_link`) VALUES
(1, 'KFC The Mall Bangkapi', 13.7650000, 100.6430000, 'https://maps.google.com/?q=13.765,100.643'),
(2, 'Central Ladprao', 13.8162000, 100.5618000, 'https://maps.google.com/?q=13.8162,100.5618'),
(3, 'Siam Paragon', 13.7466000, 100.5347000, 'https://maps.google.com/?q=13.7466,100.5347'),
(4, 'MBK Center', 13.7441000, 100.5300000, 'https://maps.google.com/?q=13.7441,100.53'),
(5, 'Terminal 21 Asok', 13.7376000, 100.5602000, 'https://maps.google.com/?q=13.7376,100.5602');

--
-- งานปัจจุบัน (active + planned)
--
INSERT INTO `work` (`id`, `emp_id`, `map_id`, `place_name`, `job_detail`, `start_time`, `status`) VALUES
(1, 'EMP002', 1, 'KFC The Mall Bangkapi', 'ติดตั้ง Router ใหม่', '2026-02-08 09:00:00', 'active'),
(2, 'EMP011', 1, 'KFC The Mall Bangkapi', 'เปลี่ยน Switch ชั้น 2', '2026-02-08 09:30:00', 'active'),
(3, 'EMP003', 2, 'Central Ladprao', 'ตรวจเช็คระบบ Network', '2026-02-09 08:00:00', 'planned'),
(4, 'EMP007', 3, 'Siam Paragon', 'ติดตั้ง Access Point', '2026-02-09 10:00:00', 'planned');

--
-- อุปกรณ์ในงาน
--
INSERT INTO `work_devices` (`work_id`, `action`, `device_type`, `qty`, `device_name`, `note`) VALUES
(1, 'spare', 'Router', 1, 'TP-Link Archer AX55', 'สำรองไว้เผื่อเปลี่ยน'),
(2, 'spare', 'Router', 1, 'TP-Link Archer AX55', NULL),
(2, 'replace', 'Switch', 1, 'Cisco SG350-10', 'เปลี่ยนตัวเก่าที่เสีย'),
(3, 'spare', 'LAN Cable', 5, 'Cat6 10m', NULL),
(4, 'spare', 'Access Point', 2, 'Ubiquiti U6-Pro', 'ติดตั้งใหม่ชั้น 3');

--
-- ประวัติงาน (history)
--
INSERT INTO `history` (`emp_id`, `full_name`, `place_name`, `job_detail`, `start_time`, `end_time`) VALUES
('EMP001', 'นายสมชาย ใจดี', 'Central Ladprao', 'เปลี่ยน Router ชั้น 1', '2026-02-05 08:30:00', '2026-02-05 12:00:00'),
('EMP002', 'นางสาวสมศรี มีสุข', 'Siam Paragon', 'ซ่อม Switch ห้อง Server', '2026-02-06 09:00:00', '2026-02-06 15:30:00'),
('EMP003', 'นายมานะ ขยันเรียน', 'MBK Center', 'ติดตั้งระบบ WiFi', '2026-02-04 10:00:00', '2026-02-04 17:00:00'),
('EMP0076', 'นายธีรพงศ์ สุดเท่มาก', 'Terminal 21 Asok', 'เดินสาย LAN ชั้น 4', '2026-02-07 08:00:00', '2026-02-07 16:00:00'),
('EMP099', 'นายมีดี สุดยอด', 'KFC The Mall Bangkapi', 'ตรวจเช็คระบบ POS', '2026-02-03 09:00:00', '2026-02-03 14:00:00');

--
-- ตารางกะงาน
--
INSERT IGNORE INTO `employee_schedule` (`emp_id`, `work_date`, `status_to_update`, `shift_code`, `job_location_link`, `job_name`) VALUES
('EMP001', '2026-02-08', 'หยุด', 'H', NULL, NULL),
('EMP002', '2026-02-08', 'ทำงาน', 'M1', 'https://maps.google.com/?q=13.765,100.643', 'KFC The Mall Bangkapi'),
('EMP003', '2026-02-08', 'ทำงาน', 'M2', NULL, NULL),
('EMP007', '2026-02-08', 'ทำงาน', 'M3', NULL, NULL),
('EMP011', '2026-02-08', 'ทำงาน', 'M1', 'https://maps.google.com/?q=13.765,100.643', 'KFC The Mall Bangkapi'),
('EMP001', '2026-02-09', 'ทำงาน', 'M1', NULL, NULL),
('EMP002', '2026-02-09', 'ทำงาน', 'M2', NULL, NULL),
('EMP003', '2026-02-09', 'ทำงาน', 'M1', 'https://maps.google.com/?q=13.8162,100.5618', 'Central Ladprao'),
('EMP007', '2026-02-09', 'ทำงาน', 'M3', 'https://maps.google.com/?q=13.7466,100.5347', 'Siam Paragon'),
('EMP0076', '2026-02-08', 'ทำงาน', 'M4', NULL, NULL),
('EMP099', '2026-02-08', 'ทำงาน', 'M3', NULL, NULL);

--
-- การแจ้งเตือน
--
INSERT INTO `notifications` (`emp_id`, `work_id`, `type`, `title`, `message`, `is_read`, `created_at`) VALUES
('EMP002', 1, 'started', 'เช็คอิน - เริ่มงาน', 'พนักงาน EMP002 เช็คอินเริ่มงานที่ KFC The Mall Bangkapi', 0, '2026-02-08 09:00:00'),
('EMP011', 2, 'started', 'เช็คอิน - เริ่มงาน', 'พนักงาน EMP011 เช็คอินเริ่มงานที่ KFC The Mall Bangkapi', 0, '2026-02-08 09:30:00'),
('EMP003', 3, 'assigned', 'มอบหมายงานใหม่', 'คุณได้รับมอบหมายงานที่ Central Ladprao', 0, '2026-02-08 08:00:00'),
('EMP007', 4, 'assigned', 'มอบหมายงานใหม่', 'คุณได้รับมอบหมายงานที่ Siam Paragon', 0, '2026-02-08 08:00:00'),
('EMP001', NULL, 'completed', 'ปิดงานเสร็จสิ้น', 'งาน Central Ladprao ปิดเสร็จสิ้นแล้ว โดย นายสมชาย ใจดี', 1, '2026-02-05 12:00:00');

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
