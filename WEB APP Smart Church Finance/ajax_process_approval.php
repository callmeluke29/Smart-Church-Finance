<?php
session_start();
header('Content-Type: application/json');
require_once 'database/db.php';
require_once 'database/function.php';

// Auth check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] === 'member') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!isset($input['id']) || !isset($input['action'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit;
}

$id = $input['id'];
$action = $input['action'];

$db = new Database();
$conn = $db->connect();
$dbFunc = new DBFunctions();

// Fetch pending user
$stmt = $conn->prepare("SELECT email, first_name, last_name, status FROM users WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo json_encode(['success' => false, 'message' => 'User not found']);
    exit;
}

if ($user['status'] !== 'pending') {
    echo json_encode(['success' => false, 'message' => 'User is not in pending status']);
    exit;
}

$new_status = ($action === 'approve') ? 'active' : 'duplicate';

try {
    $upd = $conn->prepare("UPDATE users SET status = ? WHERE id = ?");
    $upd->execute([$new_status, $id]);
    
    // Prepare Email details
    $email_subject = "";
    $email_message = "";
    if ($action === 'approve') {
        $email_subject = "Account Approved - Smart Church Finance";
        $email_message = "Hello {$user['first_name']},<br><br>Your account has been successfully approved by the finance staff. You can now log in to the Smart Church Finance portal.<br><br>Blessings!";
    } else {
        $email_subject = "Account Registration Notice - Smart Church Finance";
        $email_message = "Hello {$user['first_name']},<br><br>We noticed you already have an account. Please contact the admin or staff for further assistance with your account instead of creating a new one.<br><br>Blessings!";
    }
    
    // Send email using system payload
    $payload = [
        'to' => $user['email'],
        'subject' => $email_subject,
        'message' => $email_message,
        'isHTML' => true
    ];
    $emailResult = $dbFunc->sendemail($payload);

    // Regardless of email failure/success, return success state for the DB update
    $msg = ($action === 'approve') ? "Member approved successfully." : "Member marked as duplicate.";
    if (isset($emailResult['status']) && $emailResult['status'] === 'error') {
         $msg .= " (Warning: Email notification failed to send)";
    }
    echo json_encode(['success' => true, 'message' => $msg]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
