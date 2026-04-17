<?php
session_start();
require_once 'database/function.php';
require_once 'database/db.php';

// Authorization Check (Admin/Staff only)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] === 'member') {
    header("Location: login.php");
    exit;
}

$db = new Database();
$conn = $db->connect();

// Fetch all pending members
$query = "SELECT * FROM users WHERE status = 'pending' AND role = 'member' ORDER BY created_at DESC";
$pending_members = $conn->query($query)->fetchAll(PDO::FETCH_ASSOC);

// Check for duplicates
foreach ($pending_members as &$pm) {
    $pm['duplicates'] = [];
    $dup_stmt = $conn->prepare("SELECT id, first_name, last_name, email FROM users WHERE status = 'active' AND role = 'member' AND (first_name = :first OR last_name = :last OR email = :email)");
    $dup_stmt->execute([
        'first' => $pm['first_name'],
        'last' => $pm['last_name'],
        'email' => $pm['email']
    ]);
    $pm['duplicates'] = $dup_stmt->fetchAll(PDO::FETCH_ASSOC);
}
unset($pm);

$page_title = "Member Approvals";
include 'includes/header.php';
include 'includes/sidebar.php';
?>

<main class="main-content">
    <?php include 'includes/navbar.php'; ?>

    <div class="glass" style="display: flex; justify-content: space-between; align-items: center; padding: 24px 32px; border-radius: 20px; margin-bottom: 32px;">
        <div>
            <h2 style="font-size: 1.6rem; font-weight: 700; margin-bottom: 4px;">Pending Member Approvals</h2>
            <p style="color: var(--text-dim); font-size: 0.9rem;">Review and approve new church member registrations.</p>
        </div>
    </div>

    <!-- Approvals Table Section -->
    <section class="table-container glass">
        <table class="datatable" id="approvalsTable">
            <thead>
                <tr>
                    <th>Full Name</th>
                    <th>Network</th>
                    <th>Email Address</th>
                    <th>Date Registered</th>
                    <th>Status / Warnings</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pending_members as $m): ?>
                    <tr>
                        <td style="font-weight: 600;"><?php echo htmlspecialchars($m['last_name'] . ', ' . $m['first_name']); ?></td>
                        <td>
                            <span style="background: rgba(16, 185, 129, 0.1); color: var(--success); padding: 4px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: 600;">
                                <?php echo htmlspecialchars($m['network']); ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($m['email'] ?: '—'); ?></td>
                        <td style="color: var(--text-dim); font-size: 0.85rem;"><?php echo date('M j, Y H:i', strtotime($m['created_at'])); ?></td>
                        <td>
                            <?php if (count($m['duplicates']) > 0): ?>
                                <span style="background: rgba(245, 158, 11, 0.1); color: #f59e0b; padding: 4px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; display: inline-flex; align-items: center; gap: 4px;">
                                    <i data-lucide="alert-triangle" style="width: 14px;"></i> Possible Duplicate
                                </span>
                                <div style="font-size: 0.75rem; color: var(--text-dim); margin-top: 4px;">
                                    Matches: <?php echo htmlspecialchars($m['duplicates'][0]['first_name'] . ' ' . $m['duplicates'][0]['last_name']); ?>
                                </div>
                            <?php else: ?>
                                <span style="background: rgba(59, 130, 246, 0.1); color: #3b82f6; padding: 4px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: 600;">
                                    Clean Record
                                </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="display: flex; gap: 8px;">
                                <button class="btn-primary" style="padding: 6px 12px; font-size: 0.85rem;" 
                                    onclick="processApproval(<?php echo $m['id']; ?>, 'approve')"
                                    title="Approve Member">
                                    Approve
                                </button>
                                <button class="btn-pill-danger" style="padding: 6px 12px; font-size: 0.85rem;" 
                                    onclick="processApproval(<?php echo $m['id']; ?>, 'duplicate')"
                                    title="Mark as Duplicate">
                                    Duplicate
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</main>

<script>
    $(document).ready(function() {
        $('#approvalsTable').DataTable({
            "drawCallback": function(settings) {
                lucide.createIcons();
            }
        });
    });

    function processApproval(id, action) {
        let msg = action === 'approve' ? 'Approve this member?' : 'Mark this member as duplicate?';
        if (!confirm(msg)) return;

        fetch('ajax_process_approval.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: id, action: action })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                location.reload();
            } else {
                alert("Error: " + data.message);
            }
        })
        .catch(err => {
            console.error(err);
            alert("A network error occurred.");
        });
    }
</script>

<?php include 'includes/footer.php'; ?>
