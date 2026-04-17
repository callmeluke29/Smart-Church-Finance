<?php
require 'database/db.php';
$db = new Database();
$conn = $db->connect();
$stmt = $conn->query('SELECT id, first_name, email, role, status FROM users');
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
?>
