<?php
header('Content-Type: application/json');
session_start();

// Security: Only admins can manage users
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

require_once 'database/db.php';
$db = new Database();
$conn = $db->connect();

$data = json_decode(file_get_contents('php://input'), true);

if (!$data || !isset($data['id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid data provided.']);
    exit;
}

$id         = (int)$data['id'];
$first_name = trim($data['first_name'] ?? '');
$last_name  = trim($data['last_name'] ?? '');
$email      = trim($data['email'] ?? '');
$phone      = trim($data['phone'] ?? '');
$role       = trim($data['role'] ?? '');
$password   = $data['password'] ?? '';

if (empty($first_name) || empty($last_name) || empty($email) || empty($role)) {
    echo json_encode(['success' => false, 'message' => 'Name, Email, and Role are required.']);
    exit;
}

try {
    // Check if email is already taken by a different user
    $check_stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $check_stmt->execute([$email, $id]);
    if ($check_stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Email address is already in use by another account.']);
        exit;
    }

    // Build query dynamically based on password provided
    if (!empty($password)) {
        $hashed_pw = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ?, phone = ?, role = ?, password = ? WHERE id = ?");
        $params = [$first_name, $last_name, $email, $phone, $role, $hashed_pw, $id];
    } else {
        $stmt = $conn->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ?, phone = ?, role = ? WHERE id = ?");
        $params = [$first_name, $last_name, $email, $phone, $role, $id];
    }

    $stmt->execute($params);

    echo json_encode([
        'success' => true,
        'message' => 'Account updated successfully!'
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
