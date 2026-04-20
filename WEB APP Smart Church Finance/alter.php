<?php
require_once 'database/function.php';
$db = new Database();
$conn = $db->connect();

try {
    $conn->exec("ALTER TABLE expenses ADD COLUMN category VARCHAR(50) DEFAULT 'Others'");
    echo "Column category added.";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
