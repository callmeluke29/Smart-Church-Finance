<?php
ob_start();
session_start();
require_once 'database/function.php'; // handles autoload, dotenv, and DB

header('Content-Type: application/json');

// Global error catcher — ensures we always return valid JSON
set_exception_handler(function($e) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
    exit;
});

function send_json($data) {
    ob_clean();
    echo json_encode($data);
    exit;
}

// Auth check
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'staff'])) {
    send_json(['success' => false, 'message' => 'Unauthorized']);
}

$db = new Database();
$conn = $db->connect();

if (!$conn) {
    send_json(['success' => false, 'message' => 'Database connection failed.']);
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

// ─── Auto-purge: permanently delete records archived > 30 days ago ───────────
try {
    $conn->exec("DELETE FROM expenses WHERE status = 'archived' AND archived_at IS NOT NULL AND archived_at <= NOW() - INTERVAL 30 DAY");
} catch (Exception $e) {
    // Non-fatal
}

// ─── Route actions ────────────────────────────────────────────────────────────
switch ($action) {

    // ── LIST active expenses ──────────────────────────────────────────────────
    case 'list':
        $show = $_GET['show'] ?? 'active';
        $statusFilter = $show === 'archived' ? 'archived' : 'active';
        $stmt = $conn->prepare("
            SELECT e.*, f.name AS fund_name,
                   CONCAT(u.first_name, ' ', u.last_name) AS recorded_by_name
            FROM expenses e
            LEFT JOIN funds f ON e.fund_id = f.id
            LEFT JOIN users u ON e.recorded_by = u.id
            WHERE e.status = ?
            ORDER BY e.expense_date DESC, e.created_at DESC
        ");
        $stmt->execute([$statusFilter]);
        $expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);
        send_json(['success' => true, 'data' => $expenses]);

    // ── GET single expense for edit modal ─────────────────────────────────────
    case 'get':
        $id = intval($_GET['id'] ?? 0);
        $stmt = $conn->prepare("SELECT * FROM expenses WHERE id = ?");
        $stmt->execute([$id]);
        $expense = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($expense) {
            send_json(['success' => true, 'data' => $expense]);} else {
            send_json(['success' => false, 'message' => 'Record not found']);}
        break;

    // ── ADD new expense ───────────────────────────────────────────────────────
    case 'add':
        $fund_id     = !empty($_POST['fund_id']) ? intval($_POST['fund_id']) : null;
        if (!$fund_id) {
            $fStmt = $conn->query("SELECT id FROM funds WHERE status = 'active' ORDER BY id ASC LIMIT 1");
            $fund_id = $fStmt->fetchColumn() ?: 1;
        }
        $category    = trim($_POST['category'] ?? 'Others');
        $amount      = floatval($_POST['amount'] ?? 0);
        $description = trim($_POST['description'] ?? '');
        $expense_date = $_POST['expense_date'] ?? date('Y-m-d');
        $recorded_by = $_SESSION['user_id'];

        if ($amount <= 0 || empty($description)) {
            send_json(['success' => false, 'message' => 'Amount and description are required.']);
        }

        // Handle receipt upload
        $receipt_image = null;
        if (isset($_FILES['receipt']) && $_FILES['receipt']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/uploads/receipts/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            $ext = strtolower(pathinfo($_FILES['receipt']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg','jpeg','png','gif','pdf','webp'];
            if (!in_array($ext, $allowed)) {
                send_json(['success' => false, 'message' => 'Invalid file type. Allowed: JPG, PNG, PDF.']);
            }
            $filename = 'exp_' . time() . '_' . uniqid() . '.' . $ext;
            if (move_uploaded_file($_FILES['receipt']['tmp_name'], $uploadDir . $filename)) {
                $receipt_image = $filename;
            }
        }

        $stmt = $conn->prepare("
            INSERT INTO expenses (fund_id, category, amount, description, expense_date, receipt_image, recorded_by)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$fund_id, $category, $amount, $description, $expense_date, $receipt_image, $recorded_by]);
        send_json(['success' => true, 'message' => 'Expense recorded successfully.', 'id' => $conn->lastInsertId()]);

    // ── EDIT expense ──────────────────────────────────────────────────────────
    case 'edit':
        $id          = intval($_POST['id'] ?? 0);
        $fund_id     = !empty($_POST['fund_id']) ? intval($_POST['fund_id']) : null;
        if (!$fund_id) {
            $fStmt = $conn->query("SELECT id FROM funds WHERE status = 'active' ORDER BY id ASC LIMIT 1");
            $fund_id = $fStmt->fetchColumn() ?: 1;
        }
        $category    = trim($_POST['category'] ?? 'Others');
        $amount      = floatval($_POST['amount'] ?? 0);
        $description = trim($_POST['description'] ?? '');
        $expense_date = $_POST['expense_date'] ?? date('Y-m-d');

        if (!$id || $amount <= 0 || empty($description)) {
            send_json(['success' => false, 'message' => 'Invalid data provided.']);
        }

        // Fetch existing record
        $check = $conn->prepare("SELECT * FROM expenses WHERE id = ?");
        $check->execute([$id]);
        $existing = $check->fetch(PDO::FETCH_ASSOC);
        if (!$existing) {
            send_json(['success' => false, 'message' => 'Expense not found.']);
        }

        $receipt_image = $existing['receipt_image'];

        // Check for new receipt upload
        if (isset($_FILES['receipt']) && $_FILES['receipt']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/uploads/receipts/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            $ext = strtolower(pathinfo($_FILES['receipt']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg','jpeg','png','gif','pdf','webp'];
            if (!in_array($ext, $allowed)) {
                send_json(['success' => false, 'message' => 'Invalid file type.']);
            }
            $filename = 'exp_' . time() . '_' . uniqid() . '.' . $ext;
            if (move_uploaded_file($_FILES['receipt']['tmp_name'], $uploadDir . $filename)) {
                // Delete old receipt
                if ($receipt_image && file_exists(__DIR__ . '/uploads/receipts/' . $receipt_image)) {
                    @unlink(__DIR__ . '/uploads/receipts/' . $receipt_image);
                }
                $receipt_image = $filename;
            }
        }

        $stmt = $conn->prepare("
            UPDATE expenses SET fund_id=?, category=?, amount=?, description=?, expense_date=?, receipt_image=?
            WHERE id=?
        ");
        $stmt->execute([$fund_id, $category, $amount, $description, $expense_date, $receipt_image, $id]);
        send_json(['success' => true, 'message' => 'Expense updated successfully.']);

    // ── ARCHIVE expense (soft-delete, permanent after 30 days) ───────────────
    case 'archive':
        $id = intval($_POST['id'] ?? 0);
        if (!$id) {
            send_json(['success' => false, 'message' => 'Invalid ID.']);
        }
        $stmt = $conn->prepare("UPDATE expenses SET status='archived', archived_at=NOW() WHERE id=?");
        $stmt->execute([$id]);
        send_json(['success' => true, 'message' => 'Expense archived. It will be permanently deleted after 30 days.']);

    // ── RESTORE archived expense ──────────────────────────────────────────────
    case 'restore':
        $id = intval($_POST['id'] ?? 0);
        if (!$id) {
            send_json(['success' => false, 'message' => 'Invalid ID.']);
        }
        $stmt = $conn->prepare("UPDATE expenses SET status='active', archived_at=NULL WHERE id=?");
        $stmt->execute([$id]);
        send_json(['success' => true, 'message' => 'Expense restored successfully.']);

    // ── PERMANENT DELETE (admin only, bypasses 30-day wait) ──────────────────
    case 'delete':
        if ($_SESSION['role'] !== 'admin') {
            send_json(['success' => false, 'message' => 'Only admins can permanently delete.']);
        }
        $id = intval($_POST['id'] ?? 0);
        // Remove receipt file
        $check = $conn->prepare("SELECT receipt_image FROM expenses WHERE id=?");
        $check->execute([$id]);
        $row = $check->fetch(PDO::FETCH_ASSOC);
        if ($row && $row['receipt_image'] && file_exists(__DIR__ . '/uploads/receipts/' . $row['receipt_image'])) {
            @unlink(__DIR__ . '/uploads/receipts/' . $row['receipt_image']);
        }
        $stmt = $conn->prepare("DELETE FROM expenses WHERE id=?");
        $stmt->execute([$id]);
        send_json(['success' => true, 'message' => 'Expense permanently deleted.']);

    default:
        send_json(['success' => false, 'message' => 'Unknown action.']);}
