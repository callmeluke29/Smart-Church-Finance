<?php 
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

require_once 'vendor/autoload.php';
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->safeLoad();
require_once 'database/db.php';

$db = new Database();
$conn = $db->connect();

// Fetch funds with expense stats
$stmt = $conn->query("
    SELECT f.*,
           COUNT(CASE WHEN e.status = 'active' THEN 1 END) AS expense_count,
           COALESCE(SUM(CASE WHEN e.status = 'active' THEN e.amount END), 0) AS total_expenses,
           MAX(CASE WHEN e.status = 'active' THEN e.expense_date END) AS last_expense_date
    FROM funds f
    LEFT JOIN expenses e ON f.id = e.fund_id
    GROUP BY f.id
    ORDER BY f.status ASC, f.name ASC
");
$funds = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Church Funds Management";
include 'includes/header.php'; 
include 'includes/sidebar.php'; 
?>

<main class="main-content">
    <?php include 'includes/navbar.php'; ?>

    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 12px;">
        <h2 style="font-size: 1.5rem; font-weight: 700;">Church Funds</h2>
        <button class="btn-primary" onclick="openModal('addFundModal')" style="width: auto; padding: 10px 20px; display: flex; align-items: center; gap: 8px;">
            <i data-lucide="plus"></i> Create New Fund
        </button>
    </div>

    <!-- Funds Table Card -->
    <section class="table-container glass">
        <table class="datatable" id="fundsTable">
            <thead>
                <tr>
                    <th>Fund Name</th>
                    <th>Description</th>
                    <th>Total Expenses</th>
                    <th>Expense Count</th>
                    <th>Last Activity</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($funds as $fund): ?>
                <tr>
                    <td>
                        <div style="font-weight: 600;"><?php echo htmlspecialchars($fund['name']); ?></div>
                    </td>
                    <td style="color: var(--text-dim); font-size: 0.88rem;"><?php echo htmlspecialchars($fund['description'] ?? '—'); ?></td>
                    <td style="font-weight: 700;">₱<?php echo number_format($fund['total_expenses'], 2); ?></td>
                    <td style="text-align: center;">
                        <span style="background: rgba(255,255,255,0.07); padding: 4px 12px; border-radius: 20px; font-size: 0.82rem;">
                            <?php echo $fund['expense_count']; ?> record<?php echo $fund['expense_count'] != 1 ? 's' : ''; ?>
                        </span>
                    </td>
                    <td style="color: var(--text-dim); font-size: 0.88rem;">
                        <?php echo $fund['last_expense_date'] ? date('M d, Y', strtotime($fund['last_expense_date'])) : '—'; ?>
                    </td>
                    <td>
                        <?php if ($fund['status'] === 'active'): ?>
                        <span style="background: rgba(16,185,129,0.15); color: var(--success); padding: 4px 12px; border-radius: 20px; font-size: 0.78rem;">Active</span>
                        <?php else: ?>
                        <span style="background: rgba(239,68,68,0.1); color: var(--danger); padding: 4px 12px; border-radius: 20px; font-size: 0.78rem;">Inactive</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div style="display: flex; gap: 8px;">
                            <button class="tool-btn" onclick="openEditFundModal(<?php echo $fund['id']; ?>)" title="Edit Fund">
                                <i data-lucide="edit-3" style="width: 16px;"></i>
                            </button>
                            <button class="tool-btn" onclick="confirmDeleteFund(<?php echo $fund['id']; ?>, '<?php echo addslashes(htmlspecialchars($fund['name'])); ?>', <?php echo $fund['expense_count']; ?>)" title="Delete Fund" style="color: var(--danger);">
                                <i data-lucide="trash-2" style="width: 16px;"></i>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($funds)): ?>
                <tr><td colspan="7" style="text-align:center; color:var(--text-dim); padding: 40px;">No funds created yet. Click "Create New Fund" to get started.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </section>
</main>

<!-- ── MODALS ──────────────────────────────────────────────────────────────── -->

<!-- Add Fund Modal -->
<div class="modal-overlay" id="addFundModal">
    <div class="modal-content glass">
        <div class="modal-header">
            <h3 style="display:flex; align-items:center; gap:8px;">
                <i data-lucide="library" style="width:20px; color:var(--primary-light);"></i> Create New Fund
            </h3>
            <button class="modal-close" onclick="closeModal('addFundModal')">
                <i data-lucide="x"></i>
            </button>
        </div>
        <form id="addFundForm" class="modal-body">
            <div class="form-group">
                <label>Fund Name <span style="color:var(--danger)">*</span></label>
                <div style="position: relative;">
                    <i data-lucide="library" style="position: absolute; left: 16px; top: 13px; width: 18px; color: var(--text-dim);"></i>
                    <input type="text" name="name" id="add_fund_name" class="input-glass" style="padding-left: 48px;" placeholder="e.g. Building Fund, Missions" required>
                </div>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" id="add_fund_desc" class="input-glass" style="height: 90px; resize: none;" placeholder="Purpose of this fund..."></textarea>
            </div>
            <div class="form-group">
                <label>Fund Status</label>
                <select name="status" id="add_fund_status" class="input-glass">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive / Archived</option>
                </select>
            </div>
        </form>
        <div class="modal-footer">
            <button class="btn-primary" style="background: rgba(255,255,255,0.05); color: var(--text-white);" onclick="closeModal('addFundModal')">Cancel</button>
            <button class="btn-primary" onclick="submitAddFund()">Create Fund</button>
        </div>
    </div>
</div>

<!-- Edit Fund Modal -->
<div class="modal-overlay" id="editFundModal">
    <div class="modal-content glass">
        <div class="modal-header">
            <h3 style="display:flex; align-items:center; gap:8px;">
                <i data-lucide="edit-3" style="width:20px; color:var(--primary-light);"></i> Edit Fund
            </h3>
            <button class="modal-close" onclick="closeModal('editFundModal')">
                <i data-lucide="x"></i>
            </button>
        </div>
        <form id="editFundForm" class="modal-body">
            <input type="hidden" name="id" id="edit_fund_id">
            <div class="form-group">
                <label>Fund Name <span style="color:var(--danger)">*</span></label>
                <input type="text" name="name" id="edit_fund_name" class="input-glass" required>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" id="edit_fund_desc" class="input-glass" style="height: 90px; resize: none;"></textarea>
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="status" id="edit_fund_status" class="input-glass">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
        </form>
        <div class="modal-footer">
            <button class="btn-primary" style="background: rgba(255,255,255,0.05); color: var(--text-white);" onclick="closeModal('editFundModal')">Cancel</button>
            <button class="btn-primary" onclick="submitEditFund()">Update Fund</button>
        </div>
    </div>
</div>

<!-- Delete Fund Confirm Modal -->
<div class="modal-overlay" id="deleteFundModal">
    <div class="modal-content glass" style="max-width: 400px; text-align: center;">
        <div class="modal-header" style="justify-content: center; border: none; padding-bottom: 0;">
            <div style="background: rgba(239,68,68,0.1); padding: 16px; border-radius: 50%; margin-bottom: 16px;">
                <i data-lucide="alert-triangle" style="color: var(--danger); width: 42px; height: 42px;"></i>
            </div>
        </div>
        <div class="modal-body" style="padding-top: 0;">
            <h3 style="font-size: 1.3rem;">Delete Fund?</h3>
            <p style="color: var(--text-dim); margin-top: 10px; font-size: 0.9rem;" id="deleteFundDesc"></p>
            <p id="deleteFundWarning" style="display:none; color: var(--danger); margin-top: 10px; font-size: 0.82rem; background: rgba(239,68,68,0.1); padding: 10px; border-radius: 8px;"></p>
        </div>
        <input type="hidden" id="deleteFundId">
        <div class="modal-footer" style="justify-content: center; background: transparent; padding-top: 0; padding-bottom: 32px;">
            <button class="btn-primary" style="background: rgba(255,255,255,0.05); color: var(--text-white);" onclick="closeModal('deleteFundModal')">Cancel</button>
            <button class="btn-primary" id="deleteFundBtn" style="background: var(--danger); box-shadow: 0 4px 20px rgba(239,68,68,0.35);" onclick="deleteFund()">Delete Fund</button>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
// ── Add Fund ─────────────────────────────────────────────────────────────────
function submitAddFund() {
    const form = document.getElementById('addFundForm');
    if (!form.reportValidity()) return;
    const fd = new FormData(form);
    fd.append('action', 'add');

    fetch('ajax_funds.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                closeModal('addFundModal');
                showToast(res.message, 'success');
                setTimeout(() => location.reload(), 900);
            } else {
                showToast(res.message, 'error');
            }
        })
        .catch(() => showToast('Network error.', 'error'));
}

// ── Open Edit Fund Modal ──────────────────────────────────────────────────────
function openEditFundModal(id) {
    fetch(`ajax_funds.php?action=get&id=${id}`)
        .then(r => r.json())
        .then(res => {
            if (!res.success) { showToast('Failed to load fund.', 'error'); return; }
            const f = res.data;
            document.getElementById('edit_fund_id').value = f.id;
            document.getElementById('edit_fund_name').value = f.name;
            document.getElementById('edit_fund_desc').value = f.description || '';
            document.getElementById('edit_fund_status').value = f.status;
            openModal('editFundModal');
        });
}

// ── Submit Edit Fund ──────────────────────────────────────────────────────────
function submitEditFund() {
    const form = document.getElementById('editFundForm');
    if (!form.reportValidity()) return;
    const fd = new FormData(form);
    fd.append('action', 'edit');

    fetch('ajax_funds.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                closeModal('editFundModal');
                showToast(res.message, 'success');
                setTimeout(() => location.reload(), 900);
            } else {
                showToast(res.message, 'error');
            }
        })
        .catch(() => showToast('Network error.', 'error'));
}

// ── Confirm Delete Fund ───────────────────────────────────────────────────────
function confirmDeleteFund(id, name, expenseCount) {
    document.getElementById('deleteFundId').value = id;
    document.getElementById('deleteFundDesc').textContent = `You are about to delete the fund "${name}".`;
    
    const warning = document.getElementById('deleteFundWarning');
    const btn = document.getElementById('deleteFundBtn');
    if (expenseCount > 0) {
        warning.style.display = 'block';
        warning.textContent = `⚠ This fund has ${expenseCount} active expense record(s) linked to it and cannot be deleted.`;
        btn.disabled = true;
        btn.style.opacity = '0.5';
        btn.style.cursor = 'not-allowed';
    } else {
        warning.style.display = 'none';
        btn.disabled = false;
        btn.style.opacity = '1';
        btn.style.cursor = 'pointer';
    }
    openModal('deleteFundModal');
}

function deleteFund() {
    const id = document.getElementById('deleteFundId').value;
    const fd = new FormData();
    fd.append('action', 'delete');
    fd.append('id', id);

    fetch('ajax_funds.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
            closeModal('deleteFundModal');
            showToast(res.message, res.success ? 'success' : 'error');
            if (res.success) setTimeout(() => location.reload(), 900);
        });
}

// ── Toast ─────────────────────────────────────────────────────────────────────
function showToast(message, type = 'success') {
    const container = document.getElementById('toastContainer');
    if (!container) return;
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `<i data-lucide="${type === 'success' ? 'check-circle' : 'alert-circle'}" style="width:16px;"></i> ${message}`;
    container.appendChild(toast);
    lucide.createIcons();
    setTimeout(() => toast.classList.add('show'), 10);
    setTimeout(() => { toast.classList.remove('show'); setTimeout(() => toast.remove(), 400); }, 4000);
}
</script>
