-- Church Members Database Table
-- Designed for rigorous collection tracking with Network distinctions

CREATE TABLE IF NOT EXISTS `church_members` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `network` enum('Children', 'KKB', 'YAN', 'Men', 'Women') NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `full_name_unique` (`first_name`, `last_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert some base mock records based on the user's mockup examples
INSERT IGNORE INTO `church_members` (`first_name`, `last_name`, `network`, `email`, `phone`) VALUES
('Padme', 'Amidala', 'Women', 'padme@naboo.com', NULL),
('Anakin', 'Skywalker', 'Men', NULL, '09123456789'),
('Luke', 'Skywalker', 'KKB', 'luke@tatooine.com', NULL);
