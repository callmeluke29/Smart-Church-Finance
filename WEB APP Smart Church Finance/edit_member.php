<?php
header('Content-Type: application/json');
session_start();
require_once 'database/function.php';
require_once 'database/db.php';

$db = new Database();
$conn = $db->connect();

// Get the raw POST data
$data = json_decode(file_get_contents('php://input'), true);

if (!$data || !isset($data['id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid data provided.']);
    exit;
}

$id         = (int)$data['id'];
$first_name = trim($data['first_name'] ?? '');
$last_name  = trim($data['last_name'] ?? '');
$network    = trim($data['network'] ?? '');
$email      = trim($data['email'] ?? null);
$phone      = trim($data['phone'] ?? null);

if (empty($first_name) || empty($last_name) || empty($network)) {
    echo json_encode(['success' => false, 'message' => 'First Name, Last Name and Network are required.']);
    exit;
}

try {
    $stmt = $conn->prepare("UPDATE users SET first_name = ?, last_name = ?, network = ?, email = ?, phone = ? WHERE id = ? AND role = 'member'");
    $stmt->execute([$first_name, $last_name, $network, $email ?: null, $phone ?: null, $id]);

    
    echo json_encode([
        'success' => true, 
        'message' => 'Member information updated successfully!'
    ]);
} catch (PDOException $e) {
    if ($e->getCode() == 23000) { // Duplicate entry
        echo json_encode(['success' => false, 'message' => 'Error: A member with this name already exists in the database.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}
