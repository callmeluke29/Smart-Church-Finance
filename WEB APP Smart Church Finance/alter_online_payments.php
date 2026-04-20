<?php
require_once 'database/db.php';
$db = new Database();
$conn = $db->connect();
try {
    $conn->exec("ALTER TABLE online_payments ADD COLUMN receipt_path VARCHAR(255) DEFAULT NULL;");
    echo "Column added successfully";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), "Duplicate column name") !== false) {
        echo "Column already exists";
    } else {
        echo "Error: " . $e->getMessage();
    }
}
?>
