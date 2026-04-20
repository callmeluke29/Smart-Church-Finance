-- Smart Church Finance - Complete Database Installation Script
-- This script consolidates all necessary tables for the system.

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- --------------------------------------------------------
-- Table: users
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin', 'staff', 'member') NOT NULL DEFAULT 'member',
  `network` enum('KKB', 'YAN', 'Men', 'Women') DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT 'default.png',
  `status` enum('pending', 'active', 'inactive', 'duplicate') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default Users (Password is 'password123')
INSERT INTO `users` (`id`, `first_name`, `last_name`, `email`, `password`, `role`, `network`, `phone`, `address`) VALUES
(1, 'Admin', 'User', 'admin@church.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', NULL, '09123456789', 'Main Church Office'),
(2, 'Finance', 'Staff', 'staff@church.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff', NULL, '09223334444', 'Finance Department'),
(3, 'John', 'Doe', 'member@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'member', 'YAN', '09556667777', '123 Member St, City');

-- --------------------------------------------------------
-- Table: funds
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `funds` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `funds` (`id`, `name`, `description`) VALUES
(1, 'Tithes', 'The 10% contribution from members'),
(2, 'Offering', 'General voluntary offerings'),
(3, 'Building Fund', 'Contributions for church construction and maintenance'),
(4, 'Missions', 'Funds for missionary work and outreach');

-- --------------------------------------------------------
-- Table: collection_sessions
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `collection_sessions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `service_type` enum('First Service','Second Service','Third Service','Empowerment') NOT NULL,
  `service_date` date NOT NULL,
  `total_tithes` decimal(10,2) DEFAULT 0.00,
  `total_offering` decimal(10,2) DEFAULT 0.00,
  `total_online_tithes` decimal(10,2) DEFAULT 0.00,
  `total_online_offering` decimal(10,2) DEFAULT 0.00,
  `denominations_json` text DEFAULT NULL,
  `recorded_by` int(11) DEFAULT NULL,
  `counter_checked_by` varchar(255) DEFAULT NULL,
  `status` enum('active', 'archived') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table: collection_entries
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `collection_entries` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `session_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  FOREIGN KEY (`session_id`) REFERENCES `collection_sessions` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`member_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table: online_payments
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `online_payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `member_id` int(11) NOT NULL,
  `session_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `fund_type` enum('tithe', 'offering') NOT NULL DEFAULT 'tithe',
  `payment_method` enum('gcash', 'bank_transfer', 'maya', 'cash') NOT NULL DEFAULT 'gcash',
  `reference_number` varchar(100) DEFAULT NULL,
  `receipt_image` varchar(255) DEFAULT NULL,
  `receipt_path` varchar(255) DEFAULT NULL,
  `service_date` date NOT NULL,
  `service_type` enum('First Service','Second Service','Third Service','Empowerment') NOT NULL,
  `status` enum('pending', 'processed', 'rejected') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  FOREIGN KEY (`member_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`session_id`) REFERENCES `collection_sessions` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table: expenses
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `expenses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `fund_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `description` text NOT NULL,
  `expense_date` date DEFAULT NULL,
  `receipt_image` varchar(255) DEFAULT NULL,
  `category` varchar(50) DEFAULT 'Others',
  `status` enum('active','archived') NOT NULL DEFAULT 'active',
  `archived_at` datetime DEFAULT NULL,
  `recorded_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  FOREIGN KEY (`fund_id`) REFERENCES `funds` (`id`) ON DELETE SET NULL,
  FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table: settings
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `church_name` varchar(255) DEFAULT 'Smart Church Finance',
  `church_address` text DEFAULT NULL,
  `contact_number` varchar(20) DEFAULT NULL,
  `currency` varchar(10) DEFAULT 'PHP',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `settings` (`id`, `church_name`, `church_address`, `contact_number`) VALUES
(1, 'Smart Church Finance', 'Tacloban City', '09123456789');

-- --------------------------------------------------------
-- Table: church_members (Legacy Compatibility)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `church_members` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `network` enum('KKB', 'YAN', 'Men', 'Women') NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `full_name_unique` (`first_name`, `last_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

COMMIT;
