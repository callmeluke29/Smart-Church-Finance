<?php
session_start();
header('Content-Type: application/json');

require_once 'database/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] === 'member') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$service_date = $_GET['date'] ?? '';
$service_type = $_GET['service'] ?? '';

if (!$service_date || !$service_type) {
    echo json_encode(['success' => false, 'message' => 'Missing filters']);
    exit;
}

$db = new Database();
$conn = $db->connect();

try {
    $stmt = $conn->prepare("SELECT op.*, u.first_name, u.last_name, u.network FROM online_payments op JOIN users u ON op.member_id = u.id WHERE op.service_date = ? AND op.service_type = ? AND op.status = 'pending'");
    $stmt->execute([$service_date, $service_type]);
    $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $total_tithe = 0;
    $total_offering = 0;
    foreach ($payments as $p) {
        if ($p['fund_type'] === 'tithe') $total_tithe += floatval($p['amount']);
        else $total_offering += floatval($p['amount']);
    }

    echo json_encode([
        'success' => true,
        'payments' => $payments,
        'total_tithes' => $total_tithe,
        'total_offering' => $total_offering
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
