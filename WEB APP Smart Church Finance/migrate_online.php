<?php
require 'database/db.php';
$db = new Database();
$conn = $db->connect();

try {
    // 1. Create online_payments table
    $createTable = "CREATE TABLE IF NOT EXISTS `online_payments` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `member_id` int(11) NOT NULL,
        `session_id` int(11) DEFAULT NULL,
        `amount` decimal(10,2) NOT NULL,
        `fund_type` enum('tithe', 'offering') NOT NULL DEFAULT 'tithe',
        `payment_method` enum('gcash', 'bank_transfer', 'maya') NOT NULL,
        `reference_number` varchar(100) NOT NULL,
        `service_date` date NOT NULL,
        `service_type` enum('First Service','Second Service','Third Service','Empowerment') NOT NULL,
        `status` enum('pending', 'processed', 'rejected') NOT NULL DEFAULT 'pending',
        `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
        PRIMARY KEY (`id`),
        FOREIGN KEY (`member_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
        FOREIGN KEY (`session_id`) REFERENCES `collection_sessions` (`id`) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
    
    $conn->exec($createTable);

    // 2. Add columns to collection_sessions to track online totals separately
    try {
        $conn->exec("ALTER TABLE `collection_sessions` ADD COLUMN `total_online_tithes` decimal(10,2) DEFAULT 0.00 AFTER `total_offering`");
        $conn->exec("ALTER TABLE `collection_sessions` ADD COLUMN `total_online_offering` decimal(10,2) DEFAULT 0.00 AFTER `total_online_tithes`");
    } catch (PDOException $e) {
        // Columns might already exist, ignore
    }

    echo "Migration successful.\n";
} catch (PDOException $e) {
    echo "Failed: " . $e->getMessage() . "\n";
}
?>
