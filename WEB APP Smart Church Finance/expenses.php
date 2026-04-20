<?php 
session_start();
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'staff'])) {
    header("Location: index.php");
    exit;
}

require_once 'vendor/autoload.php';
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->safeLoad();
require_once 'database/db.php';

$db = new Database();
$conn = $db->connect();

// Auto-purge archived expenses older than 30 days
try {
    $conn->exec("DELETE FROM expenses WHERE status = 'archived' AND archived_at IS NOT NULL AND archived_at <= NOW() - INTERVAL 30 DAY");
} catch (Exception $e) {}

// Fetch active expenses
$stmt = $conn->query("
    SELECT e.*, f.name AS fund_name,
           CONCAT(u.first_name, ' ', u.last_name) AS recorded_by_name
    FROM expenses e
    LEFT JOIN funds f ON e.fund_id = f.id
    LEFT JOIN users u ON e.recorded_by = u.id
    WHERE e.status = 'active'
    ORDER BY e.expense_date DESC, e.created_at DESC
");
$expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch funds for form dropdowns
$fundsStmt = $conn->query("SELECT id, name FROM funds WHERE status = 'active' ORDER BY name ASC");
$funds_list = $fundsStmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Expense Tracking";
include 'includes/header.php'; 
include 'includes/sidebar.php'; 
?>

<main class="main-content">
    <?php include 'includes/navbar.php'; ?>

    <!-- Top bar -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 12px;">
        <h2 style="font-size: 1.5rem; font-weight: 700;">Church Expenses</h2>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <button class="btn-primary" id="btnShowArchived" onclick="toggleArchivedView()" style="width: auto; padding: 10px 18px; display: flex; align-items: center; gap: 8px; background: rgba(255,255,255,0.07);">
                <i data-lucide="archive" style="width: 16px;"></i> <span id="archivedBtnLabel">View Archived</span>
            </button>
            <button class="btn-primary" onclick="openAddExpenseModal()" style="width: auto; padding: 10px 20px; display: flex; align-items: center; gap: 8px;">
                <i data-lucide="plus-circle"></i> Record New Expense
            </button>
        </div>
    </div>

    <!-- Expenses Table Card -->
    <section class="table-container glass" id="activeExpensesSection">
        <table class="table-plain" id="expensesTable" style="width:100%;">
            <thead>
                <tr>
                    <th>Expense Date</th>
                    <th>Category</th>
                    <th>Amount</th>
                    <th>Description</th>
                    <th>Recorded By</th>
                    <th>Receipt</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($expenses as $exp): ?>
                <tr>
                    <td style="font-weight: 600; color: var(--primary-light);">
                        <?php echo date('M d, Y', strtotime($exp['expense_date'])); ?>
                    </td>
                    <td>
                        <span class="badge" style="background: rgba(255,255,255,0.1); padding: 4px 8px; border-radius: 6px; font-size: 0.85rem;">
                            <?php echo htmlspecialchars($exp['category']); ?>
                        </span>
                    </td>
                    <td style="font-weight: 700;">₱<?php echo number_format($exp['amount'], 2); ?></td>
                    <td><?php echo htmlspecialchars($exp['description']); ?></td>
                    <td><?php echo htmlspecialchars($exp['recorded_by_name']); ?></td>
                    <td>
                        <?php if ($exp['receipt_image']): ?>
                            <?php 
                                $ext = strtolower(pathinfo($exp['receipt_image'], PATHINFO_EXTENSION));
                                if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])): 
                            ?>
                                <img src="uploads/receipts/<?php echo htmlspecialchars($exp['receipt_image']); ?>" onclick="viewReceipt('<?php echo htmlspecialchars($exp['receipt_image']); ?>')" style="width: 40px; height: 40px; object-fit: cover; border-radius: 6px; cursor: pointer; border: 1px solid var(--glass-border);" title="View Receipt">
                            <?php else: ?>
                                <button class="tool-btn" onclick="viewReceipt('<?php echo htmlspecialchars($exp['receipt_image']); ?>')" title="View Receipt">
                                    <i data-lucide="file-text" style="width: 16px; color: var(--primary-light);"></i>
                                </button>
                            <?php endif; ?>
                        <?php else: ?>
                            <span style="color: var(--text-dim); font-size: 0.8rem;">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div style="display: flex; gap: 8px;">
                            <button class="tool-btn" onclick="openEditExpenseModal(<?php echo $exp['id']; ?>)" title="Edit">
                                <i data-lucide="edit-3" style="width: 16px;"></i>
                            </button>
                            <button class="tool-btn" onclick="confirmArchive(<?php echo $exp['id']; ?>, '<?php echo addslashes(htmlspecialchars($exp['description'])); ?>')" title="Archive" style="color: var(--danger);">
                                <i data-lucide="trash-2" style="width: 16px;"></i>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <!-- Archived Expenses Section (hidden by default) -->
    <section class="table-container glass" id="archivedExpensesSection" style="display:none; margin-top: 24px;">
        <div style="display:flex; justify-content:space-between; align-items:center; padding: 16px 20px; border-bottom: 1px solid var(--glass-border);">
            <h3 style="font-size: 1rem; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                <i data-lucide="archive" style="width:18px; color:var(--warning);"></i> Archived Expenses
                <span style="font-size: 0.75rem; color: var(--text-dim); font-weight: 400;">(Auto-deleted after 30 days)</span>
            </h3>
        </div>
        <table class="table-plain" id="archivedTable" style="width:100%; border-collapse:collapse;">
            <thead>
                <tr>
                    <th>Expense Date</th>
                    <th>Category</th>
                    <th>Amount</th>
                    <th>Description</th>
                    <th>Recorded By</th>
                    <th>Archived On</th>
                    <th>Deletes In</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody id="archivedTableBody">
            </tbody>
        </table>
    </section>
</main>

<!-- ── MODALS ───────────────────────────────────────────────────────────────── -->

<!-- Add Expense Modal -->
<div class="modal-overlay" id="addExpenseModal">
    <div class="modal-content glass" style="max-width: 520px;">
        <div class="modal-header">
            <h3 style="display:flex; align-items:center; gap:8px;">
                <i data-lucide="receipt" style="width:20px; color:var(--primary-light);"></i> Record Church Expense
            </h3>
            <button class="modal-close" onclick="closeModal('addExpenseModal')">
                <i data-lucide="x"></i>
            </button>
        </div>
        <form id="addExpenseForm" class="modal-body" enctype="multipart/form-data">
            <input type="hidden" name="action" value="add">

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div class="form-group">
                    <label>Expense Date <span style="color:var(--danger)">*</span></label>
                    <input type="date" name="expense_date" id="add_expense_date" class="input-glass" required>
                </div>
                <div class="form-group">
                    <label>Category <span style="color:var(--danger)">*</span></label>
                    <select name="category" class="input-glass" required>
                        <option value="">Select Category</option>
                        <option value="Foods">Foods</option>
                        <option value="Bills">Bills</option>
                        <option value="Outreach">Outreach</option>
                        <option value="Others">Others</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Amount (₱) <span style="color:var(--danger)">*</span></label>
                <input type="number" name="amount" step="0.01" min="0.01" class="input-glass" placeholder="0.00" required>
            </div>


            <div class="form-group">
                <label>Description / Purpose <span style="color:var(--danger)">*</span></label>
                <textarea name="description" class="input-glass" style="height: 80px; resize: none;" placeholder="e.g. Utility bills, Outreach logistics..." required></textarea>
            </div>

            <div class="form-group">
                <label>Receipt / Proof of Expense</label>
                <div id="addReceiptDropzone" onclick="document.getElementById('addReceiptInput').click()"
                    style="border: 2px dashed var(--glass-border); border-radius: 12px; padding: 24px; text-align: center; cursor: pointer; transition: border-color 0.2s;"
                    onmouseenter="this.style.borderColor='var(--primary)'" onmouseleave="this.style.borderColor='var(--glass-border)'">
                    <i data-lucide="upload-cloud" style="width:28px; height:28px; color:var(--text-dim); margin-bottom:8px;"></i>
                    <p style="color:var(--text-dim); font-size:0.85rem; margin:0;">Click to upload receipt</p>
                    <p style="color:var(--text-dim); font-size:0.75rem; margin-top:4px;">JPG, PNG, PDF supported</p>
                </div>
                <input type="file" id="addReceiptInput" name="receipt" accept="image/*,.pdf" style="display:none;" onchange="previewReceipt(this, 'addReceiptDropzone', 'addReceiptPreview')">
                <div id="addReceiptPreview" style="margin-top: 10px; display:none;"></div>
            </div>
        </form>
        <div class="modal-footer">
            <button class="btn-primary" style="background: rgba(255,255,255,0.05); color: var(--text-white);" onclick="closeModal('addExpenseModal')">Cancel</button>
            <button class="btn-primary" onclick="submitAddExpense()">
                <span id="addExpenseBtn">Save Expense</span>
            </button>
        </div>
    </div>
</div>

<!-- Edit Expense Modal -->
<div class="modal-overlay" id="editExpenseModal">
    <div class="modal-content glass" style="max-width: 520px;">
        <div class="modal-header">
            <h3 style="display:flex; align-items:center; gap:8px;">
                <i data-lucide="edit-3" style="width:20px; color:var(--primary-light);"></i> Edit Expense
            </h3>
            <button class="modal-close" onclick="closeModal('editExpenseModal')">
                <i data-lucide="x"></i>
            </button>
        </div>
        <form id="editExpenseForm" class="modal-body" enctype="multipart/form-data">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="edit_expense_id">

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div class="form-group">
                    <label>Expense Date <span style="color:var(--danger)">*</span></label>
                    <input type="date" name="expense_date" id="edit_expense_date" class="input-glass" required>
                </div>
                <div class="form-group">
                    <label>Category <span style="color:var(--danger)">*</span></label>
                    <select name="category" id="edit_expense_category" class="input-glass" required>
                        <option value="">Select Category</option>
                        <option value="Foods">Foods</option>
                        <option value="Bills">Bills</option>
                        <option value="Outreach">Outreach</option>
                        <option value="Others">Others</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Amount (₱) <span style="color:var(--danger)">*</span></label>
                <input type="number" name="amount" id="edit_expense_amount" step="0.01" min="0.01" class="input-glass" placeholder="0.00" required>
            </div>


            <div class="form-group">
                <label>Description / Purpose <span style="color:var(--danger)">*</span></label>
                <textarea name="description" id="edit_expense_desc" class="input-glass" style="height: 80px; resize: none;" required></textarea>
            </div>

            <div class="form-group">
                <label>Replace Receipt (leave blank to keep existing)</label>
                <div id="editReceiptDropzone" onclick="document.getElementById('editReceiptInput').click()"
                    style="border: 2px dashed var(--glass-border); border-radius: 12px; padding: 20px; text-align: center; cursor: pointer; transition: border-color 0.2s;"
                    onmouseenter="this.style.borderColor='var(--primary)'" onmouseleave="this.style.borderColor='var(--glass-border)'">
                    <i data-lucide="upload-cloud" style="width:24px; height:24px; color:var(--text-dim); margin-bottom:6px;"></i>
                    <p id="editDropzoneText" style="color:var(--text-dim); font-size:0.82rem; margin:0;">Click to upload new receipt</p>
                </div>
                <input type="file" id="editReceiptInput" name="receipt" accept="image/*,.pdf" style="display:none;" onchange="previewReceipt(this, 'editReceiptDropzone', 'editReceiptPreview')">
                <div id="editReceiptPreview" style="margin-top: 10px; display:none;"></div>
                <!-- Current receipt indicator -->
                <div id="currentReceiptBadge" style="display:none; margin-top:8px; padding: 6px 12px; background: rgba(16,185,129,0.1); border-radius: 8px; font-size: 0.8rem; color: var(--success); display: flex; align-items: center; gap: 6px;">
                    <i data-lucide="file-check" style="width:14px;"></i> <span id="currentReceiptName"></span>
                </div>
            </div>
        </form>
        <div class="modal-footer">
            <button class="btn-primary" style="background: rgba(255,255,255,0.05); color: var(--text-white);" onclick="closeModal('editExpenseModal')">Cancel</button>
            <button class="btn-primary" onclick="submitEditExpense()">Update Expense</button>
        </div>
    </div>
</div>

<!-- Archive Confirm Modal -->
<div class="modal-overlay" id="archiveConfirmModal">
    <div class="modal-content glass" style="max-width: 400px; text-align: center;">
        <div class="modal-header" style="justify-content: center; border: none; padding-bottom: 0;">
            <div style="background: rgba(245, 158, 11, 0.1); padding: 16px; border-radius: 50%; margin-bottom: 16px;">
                <i data-lucide="archive" style="color: var(--warning); width: 42px; height: 42px;"></i>
            </div>
        </div>
        <div class="modal-body" style="padding-top: 0;">
            <h3 style="font-size: 1.3rem;">Archive Expense?</h3>
            <p style="color: var(--text-dim); margin-top: 10px; font-size: 0.9rem;" id="archiveExpenseDesc"></p>
            <p style="color: var(--warning); margin-top: 10px; font-size: 0.82rem; background: rgba(245,158,11,0.1); padding: 10px; border-radius: 8px;">
                <i data-lucide="clock" style="width:14px;"></i> This record will be permanently deleted after <strong>30 days</strong>. You can restore it from the Archived view before then.
            </p>
        </div>
        <input type="hidden" id="archiveExpenseId">
        <div class="modal-footer" style="justify-content: center; background: transparent; padding-top: 0; padding-bottom: 32px;">
            <button class="btn-primary" style="background: rgba(255,255,255,0.05); color: var(--text-white);" onclick="closeModal('archiveConfirmModal')">Cancel</button>
            <button class="btn-primary" style="background: var(--warning); color: #000; box-shadow: 0 4px 20px rgba(245,158,11,0.35);" onclick="archiveExpense()">Archive It</button>
        </div>
    </div>
</div>

<!-- Receipt Viewer Modal -->
<div class="modal-overlay" id="receiptViewerModal">
    <div class="modal-content glass" style="max-width: 700px;">
        <div class="modal-header">
            <h3 style="display:flex; align-items:center; gap:8px;">
                <i data-lucide="file-text" style="width:18px;"></i> Expense Receipt
            </h3>
            <button class="modal-close" onclick="closeModal('receiptViewerModal')">
                <i data-lucide="x"></i>
            </button>
        </div>
        <div class="modal-body" id="receiptViewerContent" style="text-align: center; padding: 24px;">
            <!-- receipt rendered here -->
        </div>
        <div class="modal-footer">
            <a id="receiptDownloadLink" href="#" target="_blank" class="btn-primary" style="text-decoration: none; display: inline-flex; align-items: center; gap: 6px;">
                <i data-lucide="download" style="width:16px;"></i> Download
            </a>
            <button class="btn-primary" style="background: rgba(255,255,255,0.05); color: var(--text-white);" onclick="closeModal('receiptViewerModal')">Close</button>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
// ── Override global DataTables init: only apply to #expensesTable on this page ─
// This prevents the column-count mismatch caused by archivedTable having 7 cols.
$(document).off('ready').ready(function() {
    $('#expensesTable').DataTable({
        responsive: true,
        pageLength: 10,
        pagingType: "full_numbers",
        dom: '<"dt-header"fl>rt<"dt-footer"ip>',
        language: {
            search: "",
            searchPlaceholder: "Search records...",
            lengthMenu: "Show _MENU_ entries",
            info: "Displaying _START_ to _END_ of _TOTAL_ entries",
            paginate: { first: "«", last: "»", next: "›", previous: "‹" }
        }
    });
    lucide.createIcons();
});

// ── Set today as default for add date ─────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('add_expense_date').value = today;
});

// ── Open Add Modal ────────────────────────────────────────────────────────────
function openAddExpenseModal() {
    document.getElementById('addExpenseForm').reset();
    document.getElementById('add_expense_date').value = new Date().toISOString().split('T')[0];
    document.getElementById('addReceiptPreview').style.display = 'none';
    document.getElementById('addReceiptPreview').innerHTML = '';
    document.getElementById('addReceiptInput').value = '';
    openModal('addExpenseModal');
}

// ── Receipt Preview helper ────────────────────────────────────────────────────
function previewReceipt(input, dropzoneId, previewId) {
    const file = input.files[0];
    const preview = document.getElementById(previewId);
    const dropzone = document.getElementById(dropzoneId);
    if (!file) return;

    const p = dropzone.querySelector('p');
    if (p) p.textContent = '✓ ' + file.name;

    preview.style.display = 'block';
    preview.innerHTML = '';

    if (file.type.startsWith('image/')) {
        const reader = new FileReader();
        reader.onload = e => {
            preview.innerHTML = `<img src="${e.target.result}" style="max-width:100%; max-height:250px; border-radius: 10px; border: 1px solid var(--glass-border);">`;
        };
        reader.readAsDataURL(file);
    } else {
        preview.innerHTML = `<div style="padding:12px; background: rgba(255,255,255,0.05); border-radius:8px; font-size:0.85rem; color:var(--text-dim);">📄 ${file.name}</div>`;
    }
}

// ── Submit Add Expense ────────────────────────────────────────────────────────
function submitAddExpense() {
    const form = document.getElementById('addExpenseForm');
    const btn = document.getElementById('addExpenseBtn');

    if (!form.reportValidity()) return;

    btn.textContent = 'Saving...';
    const fd = new FormData(form);

    fetch('ajax_expenses.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
            btn.textContent = 'Save Expense';
            if (res.success) {
                closeModal('addExpenseModal');
                showToast(res.message, 'success');
                setTimeout(() => location.reload(), 1000);
            } else {
                showToast(res.message, 'error');
            }
        })
        .catch(() => { btn.textContent = 'Save Expense'; showToast('Network error.', 'error'); });
}

// ── Open Edit Modal + populate ────────────────────────────────────────────────
function openEditExpenseModal(id) {
    fetch(`ajax_expenses.php?action=get&id=${id}`)
        .then(r => r.json())
        .then(res => {
            if (!res.success) { showToast('Failed to load expense.', 'error'); return; }
            const e = res.data;
            document.getElementById('edit_expense_id').value = e.id;
            document.getElementById('edit_expense_date').value = e.expense_date;
            document.getElementById('edit_expense_category').value = e.category || 'Others';
            document.getElementById('edit_expense_amount').value = e.amount;
            document.getElementById('edit_expense_desc').value = e.description;

            // Show current receipt badge
            const badge = document.getElementById('currentReceiptBadge');
            const nameSpan = document.getElementById('currentReceiptName');
            if (e.receipt_image) {
                badge.style.display = 'flex';
                nameSpan.textContent = 'Current: ' + e.receipt_image;
            } else {
                badge.style.display = 'none';
            }

            document.getElementById('editReceiptPreview').style.display = 'none';
            document.getElementById('editReceiptPreview').innerHTML = '';
            document.getElementById('editReceiptInput').value = '';
            document.getElementById('editDropzoneText').textContent = 'Click to upload new receipt';

            openModal('editExpenseModal');
            lucide.createIcons();
        });
}

// ── Submit Edit Expense ───────────────────────────────────────────────────────
function submitEditExpense() {
    const form = document.getElementById('editExpenseForm');
    if (!form.reportValidity()) return;

    const fd = new FormData(form);

    fetch('ajax_expenses.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                closeModal('editExpenseModal');
                showToast(res.message, 'success');
                setTimeout(() => location.reload(), 1000);
            } else {
                showToast(res.message, 'error');
            }
        })
        .catch(() => showToast('Network error.', 'error'));
}

// ── Confirm Archive ───────────────────────────────────────────────────────────
function confirmArchive(id, desc) {
    document.getElementById('archiveExpenseId').value = id;
    document.getElementById('archiveExpenseDesc').textContent = '"' + desc + '"';
    openModal('archiveConfirmModal');
    lucide.createIcons();
}

function archiveExpense() {
    const id = document.getElementById('archiveExpenseId').value;
    const fd = new FormData();
    fd.append('action', 'archive');
    fd.append('id', id);

    fetch('ajax_expenses.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
            closeModal('archiveConfirmModal');
            if (res.success) {
                showToast(res.message, 'success');
                setTimeout(() => location.reload(), 1000);
            } else {
                showToast(res.message, 'error');
            }
        });
}

// ── View Receipt ──────────────────────────────────────────────────────────────
function viewReceipt(filename) {
    const url = 'uploads/receipts/' + filename;
    const content = document.getElementById('receiptViewerContent');
    const ext = filename.split('.').pop().toLowerCase();
    document.getElementById('receiptDownloadLink').href = url;

    if (['jpg','jpeg','png','gif','webp'].includes(ext)) {
        content.innerHTML = `<img src="${url}" style="max-width:100%; max-height:500px; border-radius:10px; border:1px solid var(--glass-border);">`;
    } else if (ext === 'pdf') {
        content.innerHTML = `<iframe src="${url}" style="width:100%; height:500px; border:none; border-radius:10px;"></iframe>`;
    } else {
        content.innerHTML = `<p style="color:var(--text-dim);">Cannot preview this file type. <a href="${url}" target="_blank" style="color:var(--primary-light);">Download it here</a>.</p>`;
    }

    openModal('receiptViewerModal');
}

// ── Toggle Archived View ──────────────────────────────────────────────────────
let archivedLoaded = false;
function toggleArchivedView() {
    const section = document.getElementById('archivedExpensesSection');
    const label = document.getElementById('archivedBtnLabel');
    const isVisible = section.style.display !== 'none';

    if (isVisible) {
        section.style.display = 'none';
        label.textContent = 'View Archived';
    } else {
        section.style.display = 'block';
        label.textContent = 'Hide Archived';
        if (!archivedLoaded) loadArchivedExpenses();
    }
}

function loadArchivedExpenses() {
    fetch('ajax_expenses.php?action=list&show=archived')
        .then(r => r.json())
        .then(res => {
            archivedLoaded = true;
            const tbody = document.getElementById('archivedTableBody');
            if (!res.success || res.data.length === 0) {
                tbody.innerHTML = '<tr><td colspan="8" style="text-align:center; color:var(--text-dim); padding:30px;">No archived expenses.</td></tr>';
                return;
            }
            tbody.innerHTML = res.data.map(e => {
                const archivedDate = new Date(e.archived_at);
                const deleteDate = new Date(archivedDate);
                deleteDate.setDate(deleteDate.getDate() + 30);
                const daysLeft = Math.max(0, Math.ceil((deleteDate - new Date()) / (1000*60*60*24)));
                return `<tr>
                    <td style="font-weight:600; color:var(--text-dim);">${formatDate(e.expense_date)}</td>
                    <td><span class="badge" style="background: rgba(255,255,255,0.1); padding: 4px 8px; border-radius: 6px; font-size: 0.85rem;">${escHtml(e.category)}</span></td>
                    <td>₱${parseFloat(e.amount).toLocaleString('en-PH', {minimumFractionDigits:2})}</td>
                    <td>${escHtml(e.description)}</td>
                    <td>${escHtml(e.recorded_by_name)}</td>
                    <td style="color:var(--warning);">${formatDate(e.archived_at.split(' ')[0])}</td>
                    <td><span style="color:${daysLeft <= 7 ? 'var(--danger)' : 'var(--text-dim)'}; font-size:0.82rem;">${daysLeft} day${daysLeft !== 1 ? 's':''}</span></td>
                    <td>
                        <button class="tool-btn" onclick="restoreExpense(${e.id})" title="Restore" style="color:var(--success);">
                            <i data-lucide="rotate-ccw" style="width:15px;"></i>
                        </button>
                    </td>
                </tr>`;
            }).join('');
            lucide.createIcons();
        });
}

function restoreExpense(id) {
    const fd = new FormData();
    fd.append('action', 'restore');
    fd.append('id', id);
    fetch('ajax_expenses.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
            showToast(res.message, res.success ? 'success' : 'error');
            if (res.success) { archivedLoaded = false; setTimeout(() => location.reload(), 1000); }
        });
}

// ── Helpers ───────────────────────────────────────────────────────────────────
function formatDate(d) {
    if (!d) return '—';
    const opts = { year: 'numeric', month: 'short', day: 'numeric' };
    return new Date(d).toLocaleDateString('en-US', opts);
}
function escHtml(str) {
    return (str || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

// ── Toast notification ────────────────────────────────────────────────────────
function showToast(message, type = 'success') {
    const container = document.getElementById('toastContainer');
    if (!container) return;
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `<i data-lucide="${type === 'success' ? 'check-circle' : 'alert-circle'}" style="width:16px;"></i> ${message}`;
    container.appendChild(toast);
    lucide.createIcons();
    setTimeout(() => { toast.classList.add('show'); }, 10);
    setTimeout(() => { toast.classList.remove('show'); setTimeout(() => toast.remove(), 400); }, 4000);
}
</script>
