<?php
session_start();
require_once 'vendor/autoload.php';
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->safeLoad();
require_once 'database/db.php';

header('Content-Type: application/json');

// Auth check
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$db = new Database();
$conn = $db->connect();

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {

    // ── LIST all funds ────────────────────────────────────────────────────────
    case 'list':
        $stmt = $conn->query("
            SELECT f.*,
                   COUNT(CASE WHEN e.status = 'active' THEN 1 END) AS expense_count,
                   COALESCE(SUM(CASE WHEN e.status = 'active' THEN e.amount END), 0) AS total_expenses,
                   MAX(e.expense_date) AS last_expense_date
            FROM funds f
            LEFT JOIN expenses e ON f.id = e.fund_id
            GROUP BY f.id
            ORDER BY f.name ASC
        ");
        $funds = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => $funds]);
        break;

    // ── GET single fund ───────────────────────────────────────────────────────
    case 'get':
        $id = intval($_GET['id'] ?? 0);
        $stmt = $conn->prepare("SELECT * FROM funds WHERE id = ?");
        $stmt->execute([$id]);
        $fund = $stmt->fetch(PDO::FETCH_ASSOC);
        echo $fund
            ? json_encode(['success' => true, 'data' => $fund])
            : json_encode(['success' => false, 'message' => 'Fund not found']);
        break;

    // ── ADD new fund ──────────────────────────────────────────────────────────
    case 'add':
        $name        = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $status      = in_array($_POST['status'] ?? '', ['active','inactive']) ? $_POST['status'] : 'active';

        if (empty($name)) {
            echo json_encode(['success' => false, 'message' => 'Fund name is required.']);
            exit;
        }

        // Check duplicate name
        $dup = $conn->prepare("SELECT id FROM funds WHERE name = ?");
        $dup->execute([$name]);
        if ($dup->fetch()) {
            echo json_encode(['success' => false, 'message' => 'A fund with this name already exists.']);
            exit;
        }

        $stmt = $conn->prepare("INSERT INTO funds (name, description, status) VALUES (?, ?, ?)");
        $stmt->execute([$name, $description, $status]);
        echo json_encode(['success' => true, 'message' => 'Fund created successfully.', 'id' => $conn->lastInsertId()]);
        break;

    // ── EDIT fund ─────────────────────────────────────────────────────────────
    case 'edit':
        $id          = intval($_POST['id'] ?? 0);
        $name        = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $status      = in_array($_POST['status'] ?? '', ['active','inactive']) ? $_POST['status'] : 'active';

        if (!$id || empty($name)) {
            echo json_encode(['success' => false, 'message' => 'ID and fund name are required.']);
            exit;
        }

        // Check duplicate name (exclude self)
        $dup = $conn->prepare("SELECT id FROM funds WHERE name = ? AND id != ?");
        $dup->execute([$name, $id]);
        if ($dup->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Another fund already has this name.']);
            exit;
        }

        $stmt = $conn->prepare("UPDATE funds SET name=?, description=?, status=? WHERE id=?");
        $stmt->execute([$name, $description, $status, $id]);
        echo json_encode(['success' => true, 'message' => 'Fund updated successfully.']);
        break;

    // ── DELETE fund ───────────────────────────────────────────────────────────
    case 'delete':
        $id = intval($_POST['id'] ?? 0);
        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'Invalid fund ID.']);
            exit;
        }

        // Check if fund is used in active expenses
        $inUse = $conn->prepare("SELECT COUNT(*) FROM expenses WHERE fund_id = ? AND status = 'active'");
        $inUse->execute([$id]);
        if ($inUse->fetchColumn() > 0) {
            echo json_encode(['success' => false, 'message' => 'Cannot delete: this fund has active expense records linked to it.']);
            exit;
        }

        $stmt = $conn->prepare("DELETE FROM funds WHERE id=?");
        $stmt->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Fund deleted successfully.']);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Unknown action.']);
}
