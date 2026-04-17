-- Collection History Database
-- Stores service collection sessions and individual member tithe records

-- --------------------------------------------------------
-- Table: collection_sessions
-- One record per church service session (e.g., First Service, Dec 7 2024)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `collection_sessions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `service_type` enum('First Service','Second Service','Third Service','Empowerment') NOT NULL,
  `service_date` date NOT NULL,
  `total_tithes` decimal(10,2) DEFAULT 0.00,
  `total_offering` decimal(10,2) DEFAULT 0.00,
  `denominations_json` text DEFAULT NULL COMMENT 'JSON string of physical cash counts',
  `recorded_by` int(11) DEFAULT NULL COMMENT 'References users.id',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table: collection_entries
-- Individual tither records for each collection session
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `collection_entries` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `session_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL COMMENT 'References church_members.id',
  `amount` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  FOREIGN KEY (`session_id`) REFERENCES `collection_sessions` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`member_id`) REFERENCES `church_members` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
