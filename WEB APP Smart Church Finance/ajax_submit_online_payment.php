<?php
session_start();
header('Content-Type: application/json');

require_once 'database/db.php';

if (!isset($_SESSION['viewer_member_id']) || $_SESSION['role'] !== 'member') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Member login required.']);
    exit;
}

// Handle multipart/form-data
if (empty($_POST['amount']) || empty($_POST['reference_number']) || empty($_POST['service_date']) || empty($_POST['service_type'])) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields.']);
    exit;
}

$db = new Database();
$conn = $db->connect();

try {
    // Check for duplicate reference number
    $checkStmt = $conn->prepare("SELECT id FROM online_payments WHERE reference_number = ?");
    $checkStmt->execute([$_POST['reference_number']]);
    if ($checkStmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Duplicate transaction: A payment with this reference number already exists.']);
        exit;
    }

    $receipt_path = null;
    if (isset($_FILES['receipt']) && $_FILES['receipt']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['receipt']['name'], PATHINFO_EXTENSION);
        $filename = 'receipt_' . time() . '_' . uniqid() . '.' . $ext;
        $target_dir = "uploads/receipts/";
        
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $target_file = $target_dir . $filename;
        if (move_uploaded_file($_FILES['receipt']['tmp_name'], $target_file)) {
            $receipt_path = $target_file;
        }
    }

    $stmt = $conn->prepare("INSERT INTO `online_payments` (member_id, amount, fund_type, payment_method, reference_number, service_date, service_type, status, receipt_path) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', ?)");
    $stmt->execute([
        $_SESSION['viewer_member_id'],
        $_POST['amount'],
        $_POST['fund_type'],
        $_POST['payment_method'],
        $_POST['reference_number'],
        $_POST['service_date'],
        $_POST['service_type'],
        $receipt_path
    ]);
    
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
