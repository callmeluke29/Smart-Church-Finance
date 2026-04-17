<?php
require_once 'database/db.php';
$db = new Database();
$conn = $db->connect();

$stmt = $conn->prepare("SELECT id, email, role, password FROM users WHERE email LIKE '%admin%'");
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($users as $u) {
    echo "ID: " . $u['id'] . "\n";
    echo "Email: '" . $u['email'] . "' (Length: " . strlen($u['email']) . ")\n";
    echo "Role: " . $u['role'] . "\n";
}
