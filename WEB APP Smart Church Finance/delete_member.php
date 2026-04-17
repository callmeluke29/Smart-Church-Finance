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
    echo json_encode(['success' => false, 'message' => 'Invalid member ID.']);
    exit;
}

$id = (int)$data['id'];

try {
    // We only allow deleting users with role 'member' via this specific handler
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'member'");
    $stmt->execute([$id]);

    
    echo json_encode([
        'success' => true, 
        'message' => 'Member deleted successfully!'
    ]);
} catch (PDOException $e) {
    if ($e->getCode() == 23000) {
        echo json_encode(['success' => false, 'message' => 'Cannot delete member because they have existing contribution records.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}
