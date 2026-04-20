<?php
header('Content-Type: application/json');
session_start();

require_once 'database/db.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['success' => false, 'message' => 'No data received.']);
    exit;
}

// Extract data
$service = $input['service'] ?? '';
$date = $input['date'] ?? '';
$tokes = $input['tokes'] ?? []; // Individual entries
$offering = floatval($input['offering'] ?? 0);
$userId = $_SESSION['user_id'] ?? null;
$counterCheckerIds = $input['counter_checker_ids'] ?? [];

$titheDenoms = $input['tithe_denominations'] ?? [];
$offeringDenoms = $input['offering_denominations'] ?? [];

$online_tithes = floatval($input['online_tithes'] ?? 0);
$online_offering = floatval($input['online_offering'] ?? 0);
$online_payment_ids = $input['online_payment_ids'] ?? [];

// Validation
if (empty($service) || empty($date)) {
    echo json_encode(['success' => false, 'message' => 'Service and Date are required.']);
    exit;
}

if (empty($counterCheckerIds)) {
    echo json_encode(['success' => false, 'message' => 'Accountability Error: At least one staff member must counter-check this collection.']);
    exit;
}

if (empty($tokes) && $offering <= 0 && $online_tithes <= 0 && $online_offering <= 0) {
    echo json_encode(['success' => false, 'message' => 'Cannot save an empty collection.']);
    exit;
}

$db = new Database();
$conn = $db->connect();

try {
    $conn->beginTransaction();

    // 1. Calculate totals
    $totalTithes = 0;
    foreach ($tokes as $t) {
        $totalTithes += floatval($t['amount']);
    }

    // 2. Prepare Data
    $counterCheckersStr = implode(',', $counterCheckerIds);
    $denomsJson = json_encode([
        'tithes' => $titheDenoms,
        'offering' => $offeringDenoms
    ]);

    // 3. Insert Session Header
    $stmt = $conn->prepare("INSERT INTO `collection_sessions` 
        (service_type, service_date, total_tithes, total_offering, total_online_tithes, total_online_offering, denominations_json, recorded_by, counter_checked_by) 
        VALUES (:service, :date, :tithes, :offering, :oltithes, :oloffering, :denoms, :user, :counter)");

    $stmt->execute([
        ':service' => $service,
        ':date' => $date,
        ':tithes' => $totalTithes,
        ':offering' => $offering,
        ':oltithes' => $online_tithes,
        ':oloffering' => $online_offering,
        ':denoms' => $denomsJson,
        ':user' => $userId,
        ':counter' => $counterCheckersStr
    ]);

    $sessionId = $conn->lastInsertId();

    // 4. Insert Individual Manual Cash Entries
    if (!empty($tokes)) {
        $entryStmt = $conn->prepare("INSERT INTO `collection_entries` (session_id, member_id, amount) VALUES (:sid, :mid, :amt)");
        foreach ($tokes as $t) {
            $entryStmt->execute([
                ':sid' => $sessionId,
                ':mid' => $t['member_id'],
                ':amt' => $t['amount']
            ]);
        }
    }

    // 5. Update Online Payments Status
    if (!empty($online_payment_ids)) {
        $opStmt = $conn->prepare("UPDATE `online_payments` SET status = 'processed', session_id = :sid WHERE id = :id");
        foreach ($online_payment_ids as $op_id) {
            $opStmt->execute([
                ':sid' => $sessionId,
                ':id' => $op_id
            ]);
        }
    }

    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Collection session saved successfully!', 'session_id' => $sessionId]);

} catch (Exception $e) {
    $conn->rollBack();
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>