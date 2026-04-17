<?php
require 'database/db.php';
$db = new Database();
$conn = $db->connect();
$stmt = $conn->query('SELECT id, first_name, email, role, status FROM users');
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);
file_put_contents('debug.json', json_encode($data, JSON_PRETTY_PRINT));
?>
