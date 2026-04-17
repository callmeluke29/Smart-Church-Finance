<?php
header('Content-Type: application/json');
session_start();
require_once 'database/function.php';
require_once 'database/db.php';

$db = new Database();
$conn = $db->connect();

// Get the raw POST data
$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(['success' => false, 'message' => 'Invalid data provided.']);
    exit;
}

$first_name = trim($data['first_name'] ?? '');
$last_name = trim($data['last_name'] ?? '');
$network = trim($data['network'] ?? '');
$email = trim($data['email'] ?? null);
$phone = trim($data['phone'] ?? null);

if (empty($first_name) || empty($last_name) || empty($network)) {
    echo json_encode(['success' => false, 'message' => 'First Name, Last Name, and Network are required.']);
    exit;
}

try {
    // Check if email already exists in users
    if ($email) {
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$email]);
        if ($check->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Error: Email already registered.']);
            exit;
        }
    }

    $password = password_hash('password123', PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, network, email, phone, password, role) VALUES (?, ?, ?, ?, ?, ?, 'member')");
    $stmt->execute([$first_name, $last_name, $network, $email ?: null, $phone ?: null, $password]);

    $new_id = $conn->lastInsertId();

    echo json_encode([
        'success' => true,
        'message' => 'New member account created successfully!',
        'id' => $new_id
    ]);
} catch (PDOException $e) {

    if ($e->getCode() == 23000) { // Integrity constraint violation (Duplicate entry)
        echo json_encode(['success' => false, 'message' => 'Error: A member with this name already exists in the database.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}
