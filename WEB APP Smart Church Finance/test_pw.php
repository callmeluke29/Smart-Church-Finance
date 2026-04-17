<?php
require_once 'database/db.php';
$db = new Database();
$conn = $db->connect();

$users = $conn->query("SELECT email, password FROM users WHERE role IN ('admin', 'staff')")->fetchAll(PDO::FETCH_ASSOC);

foreach ($users as $u) {
    $verify = password_verify('password123', $u['password']) ? "MATCH" : "NO-MATCH";
    echo "Email: " . $u['email'] . " | Password: 'password123' | Result: " . $verify . "\n";
}
