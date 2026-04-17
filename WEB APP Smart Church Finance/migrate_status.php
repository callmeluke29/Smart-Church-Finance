<?php
require_once 'database/db.php';
$db = new Database();
$conn = $db->connect();
try {
    $conn->exec("ALTER TABLE users MODIFY COLUMN status enum('pending', 'active', 'inactive', 'duplicate') DEFAULT 'active'");
    echo "Database migrated successfully.\n";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
