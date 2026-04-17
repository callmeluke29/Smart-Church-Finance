<?php
session_start();
header('Content-Type: application/json');

require_once 'database/db.php';

if (!isset($_SESSION['viewer_member_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$member_id = $_SESSION['viewer_member_id'];

if (empty($input['first_name']) || empty($input['last_name']) || empty($input['email']) || empty($input['phone'])) {
    echo json_encode(['success' => false, 'message' => 'All fields except password are required.']);
    exit;
}

$db = new Database();
$conn = $db->connect();

try {
    // Check if email or phone is already taken by ANOTHER user
    $checkStmt = $conn->prepare("SELECT id FROM users WHERE (email = ? OR phone = ?) AND id != ?");
    $checkStmt->execute([$input['email'], $input['phone'], $member_id]);
    if ($checkStmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Email or Phone Number is already in use by another account.']);
        exit;
    }

    // Build query
    $sql = "UPDATE users SET first_name = ?, last_name = ?, email = ?, phone = ?";
    $params = [$input['first_name'], $input['last_name'], $input['email'], $input['phone']];

    if (!empty($input['password'])) {
        if ($input['password'] !== $input['confirm_password']) {
            echo json_encode(['success' => false, 'message' => 'Passwords do not match.']);
            exit;
        }
        $sql .= ", password = ?";
        $params[] = password_hash($input['password'], PASSWORD_DEFAULT);
    }

    $sql .= " WHERE id = ?";
    $params[] = $member_id;

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);

    // Update session name just in case it changed
    $_SESSION['viewer_member_name'] = $input['first_name'] . ' ' . $input['last_name'];
    if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $member_id) {
        $_SESSION['user_name'] = $_SESSION['viewer_member_name'];
    }

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
