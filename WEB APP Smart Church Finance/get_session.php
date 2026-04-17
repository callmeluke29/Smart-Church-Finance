<?php
session_start();
header('Content-Type: application/json');
require_once 'database/db.php';

$id = $_GET['id'] ?? null;
if (!$id) {
    echo json_encode(['success' => false, 'message' => 'No session ID provided.']);
    exit;
}

$db = new Database();
$conn = $db->connect();

try {
    // Session header
    $stmt = $conn->prepare("
        SELECT cs.*, 
               CONCAT(u1.first_name, ' ', u1.last_name) AS recorded_by_name
        FROM collection_sessions cs
        LEFT JOIN users u1 ON cs.recorded_by = u1.id
        WHERE cs.id = ?
    ");
    $stmt->execute([$id]);
    $session = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$session) {
        echo json_encode(['success' => false, 'message' => 'Session not found.']);
        exit;
    }

    // Handle Multiple Counter Checkers
    $checker_names = [];
    if (!empty($session['counter_checked_by'])) {
        $checker_ids = explode(',', $session['counter_checked_by']);
        $placeholders = implode(',', array_fill(0, count($checker_ids), '?'));
        
        $chk_stmt = $conn->prepare("SELECT CONCAT(first_name, ' ', last_name) as name FROM users WHERE id IN ($placeholders)");
        $chk_stmt->execute($checker_ids);
        $checker_names = $chk_stmt->fetchAll(PDO::FETCH_COLUMN);
    }
    $session['counter_checked_by_name'] = !empty($checker_names) ? implode(', ', $checker_names) : 'Not verified';

    // Individual entries (cash)
    $entries_stmt = $conn->prepare("
        SELECT ce.amount, u.first_name, u.last_name, u.network, 'Cash' as payment_type
        FROM collection_entries ce
        JOIN users u ON ce.member_id = u.id
        WHERE ce.session_id = ?
    ");
    $entries_stmt->execute([$id]);
    $cash_entries = $entries_stmt->fetchAll(PDO::FETCH_ASSOC);

    // Online entries
    $online_stmt = $conn->prepare("
        SELECT op.amount, u.first_name, u.last_name, u.network, UPPER(op.payment_method) as payment_type
        FROM online_payments op
        JOIN users u ON op.member_id = u.id
        WHERE op.session_id = ?
    ");
    $online_stmt->execute([$id]);
    $online_entries = $online_stmt->fetchAll(PDO::FETCH_ASSOC);

    $entries = array_merge($cash_entries, $online_entries);
    usort($entries, function($a, $b) {
        return strcmp($a['last_name'], $b['last_name']);
    });

    echo json_encode([
        'success' => true,
        'session' => $session,
        'entries' => $entries
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
