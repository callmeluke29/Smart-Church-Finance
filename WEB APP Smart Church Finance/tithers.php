<?php
session_start();
require_once 'database/function.php';
require_once 'database/db.php';
$db = new Database();
$conn = $db->connect();

// Fetch all members from unified users table
$query = "SELECT * FROM users WHERE role = 'member' ORDER BY last_name ASC, first_name ASC";
$members = $conn->query($query)->fetchAll(PDO::FETCH_ASSOC);


$page_title = "Tithers Database";
include 'includes/header.php';
include 'includes/sidebar.php';
?>

<main class="main-content">
    <?php include 'includes/navbar.php'; ?>

    <div class="glass" style="display: flex; justify-content: space-between; align-items: center; padding: 24px 32px; border-radius: 20px; margin-bottom: 32px;">
        <div>
            <h2 style="font-size: 1.6rem; font-weight: 700; margin-bottom: 4px;">Tithers Database</h2>
            <p style="color: var(--text-dim); font-size: 0.9rem;">View and manage all church tithers and official members.</p>
        </div>
        <div style="display: flex; gap: 16px;">
            <button class="btn-pill-green" onclick="openModal('addMemberModal')" style="padding: 12px 28px; font-size: 0.95rem; display: flex; align-items: center; gap: 12px;">
                <i data-lucide="user-plus" style="width: 20px; height: 20px;"></i>
                <span style="font-weight: 700; letter-spacing: 0.3px;">Add New Tither</span>
            </button>
        </div>
    </div>

    <!-- Members Table Section -->
    <section class="table-container glass">
        <div style="padding: 0 8px 16px; margin-bottom: 16px; border-bottom: 1px solid var(--glass-border); display: flex; justify-content: space-between; align-items: center;">
            <h3 style="font-size: 1.1rem; font-weight: 600; color: var(--primary);">Church Tithers List</h3>
        </div>

        <table class="datatable" id="membersTable">
            <thead>
                <tr>
                    <th>Full Name</th>
                    <th>Network</th>
                    <th>Email Address</th>
                    <th>Phone Number</th>
                    <th>Joined</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($members)): ?>
                    <tr><td colspan="6" style="text-align: center; padding: 40px; color: var(--text-dim);">No members found in the database.</td></tr>
                <?php else: ?>
                    <?php foreach ($members as $m): ?>
                    <tr>
                        <td style="font-weight: 600;"><?php echo htmlspecialchars($m['last_name'] . ', ' . $m['first_name']); ?></td>
                        <td>
                            <span style="background: rgba(16, 185, 129, 0.1); color: var(--success); padding: 4px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: 600;">
                                <?php echo htmlspecialchars($m['network']); ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($m['email'] ?: '—'); ?></td>
                        <td><?php echo htmlspecialchars($m['phone'] ?: '—'); ?></td>
                        <td style="color: var(--text-dim); font-size: 0.85rem;"><?php echo date('M j, Y', strtotime($m['created_at'])); ?></td>
                        <td>
                            <div style="display: flex; gap: 8px;">
                                <button class="tool-btn" 
                                    onclick="openEditModal(<?php echo htmlspecialchars(json_encode($m)); ?>)" 
                                    title="Edit Member Information">
                                    <i data-lucide="edit-3" style="width: 16px;"></i>
                                </button>
                                <button class="tool-btn" style="color: var(--danger);" 
                                    onclick="confirmDelete(<?php echo $m['id']; ?>, '<?php echo addslashes($m['last_name'] . ', ' . $m['first_name']); ?>')"
                                    title="Delete Member Profile">
                                    <i data-lucide="user-x" style="width: 16px;"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </section>
</main>

<!-- DELETE CONFIRMATION MODAL -->
<div id="deleteConfirmModal" class="modal-overlay">
    <div class="modal-content glass" style="max-width: 420px; text-align: center; padding: 40px; border: 1px solid var(--danger);">
        <div style="background: rgba(239, 68, 68, 0.15); width: 80px; height: 80px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 28px; box-shadow: 0 0 20px rgba(239, 68, 68, 0.2);">
            <i data-lucide="alert-triangle" style="color: var(--danger); width: 40px; height: 40px;"></i>
        </div>
        <h3 style="font-size: 1.6rem; margin-bottom: 12px; font-weight: 700; color: var(--text-white);">Delete Tither?</h3>
        <p style="color: var(--text-dim); margin-bottom: 32px; line-height: 1.6;">Are you sure you want to remove <strong id="deleteMemberName" style="color: var(--text-white); border-bottom: 2px solid var(--danger);"><?php echo 'Member Name'; ?></strong>? This action is permanent and cannot be undone.</p>
        
        <input type="hidden" id="deleteMemberId">
        
        <div style="display: flex; gap: 16px;">
            <button class="pill-input" style="background: rgba(255,255,255,0.05); color: var(--text-white); flex: 1; cursor: pointer; border: 1px solid var(--glass-border);" onclick="closeModal('deleteConfirmModal')">Cancel</button>
            <button class="btn-pill-danger" style="flex: 1;" onclick="executeDelete()">Delete Now</button>
        </div>
    </div>
</div>

<!-- ADD NEW TITHER MODAL -->
<div class="modal-overlay" id="addMemberModal">
    <div class="modal-content glass" style="max-width: 520px; border: 1px solid var(--primary);">
        <div class="modal-header">
            <h3 style="color: var(--primary); font-size: 1.5rem; font-weight: 700;">Add New Tither</h3>
            <button class="modal-close" onclick="closeModal('addMemberModal')"><i data-lucide="x"></i></button>
        </div>

        <div class="modal-body">
            <div style="display: grid; gap: 20px;">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                    <div class="input-group">
                        <label>First Name</label>
                        <input type="text" id="newFirstName" class="pill-input" placeholder="e.g. Luke">
                    </div>
                    <div class="input-group">
                        <label>Last Name</label>
                        <input type="text" id="newLastName" class="pill-input" placeholder="e.g. Skywalker">
                    </div>
                </div>

                <div class="input-group">
                    <label>Network Category</label>
                    <select id="newNetwork" class="pill-input">
                        <option value="KKB">KKB</option>
                        <option value="YAN">YAN (Young Adults)</option>
                        <option value="Men">Men's Network</option>
                        <option value="Women">Women's Network</option>
                    </select>
                </div>

                <div class="input-group">
                    <label>Email Address</label>
                    <input type="email" id="newEmail" class="pill-input" placeholder="luke@rebellion.com">
                </div>

                <div class="input-group">
                    <label>Phone Number</label>
                    <input type="text" id="newPhone" class="pill-input" placeholder="09123456789" maxlength="11" pattern="\d{11}" title="Please enter exactly 11 numeric digits" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                </div>

                <button class="btn-pill-green" style="margin-top: 10px; width: 100%;" onclick="submitNewMember()">
                    <i data-lucide="save"></i> Save Tither Record
                </button>
            </div>
        </div>
    </div>
</div>

<!-- EDIT TITHER MODAL -->
<div class="modal-overlay" id="editMemberModal">
    <div class="modal-content glass" style="max-width: 520px; border: 1px solid var(--primary-light);">
        <div class="modal-header">
            <h3 style="color: var(--primary); font-size: 1.5rem; font-weight: 700;">Edit Tither Details</h3>
            <button class="modal-close" onclick="closeModal('editMemberModal')"><i data-lucide="x"></i></button>
        </div>

        <div class="modal-body">
            <input type="hidden" id="editMemberId">

            <div style="display: grid; gap: 20px;">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                    <div class="input-group">
                        <label>First Name</label>
                        <input type="text" id="editFirstName" class="pill-input">
                    </div>
                    <div class="input-group">
                        <label>Last Name</label>
                        <input type="text" id="editLastName" class="pill-input">
                    </div>
                </div>

                <div class="input-group">
                    <label>Network Category</label>
                    <select id="editNetwork" class="pill-input">
                        <option value="KKB">KKB</option>
                        <option value="YAN">YAN (Young Adults)</option>
                        <option value="Men">Men's Network</option>
                        <option value="Women">Women's Network</option>
                    </select>
                </div>

                <div class="input-group">
                    <label>Email Address</label>
                    <input type="email" id="editEmail" class="pill-input">
                </div>

                <div class="input-group">
                    <label>Phone Number</label>
                    <input type="text" id="editPhone" class="pill-input" placeholder="09123456789" maxlength="11" pattern="\d{11}" title="Please enter exactly 11 numeric digits" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                </div>

                <button class="btn-pill-green" style="margin-top: 10px; width: 100%;" onclick="saveMemberEdits()">
                    <i data-lucide="refresh-cw"></i> Update Information
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        $('#membersTable').DataTable({
            "drawCallback": function(settings) {
                // Re-initialize Lucide icons every time the table is redrawn (search, page change)
                lucide.createIcons();
            }
        });
    });

    function openEditModal(member) {
        document.getElementById('editMemberId').value = member.id;
        document.getElementById('editFirstName').value = member.first_name;
        document.getElementById('editLastName').value = member.last_name;
        document.getElementById('editNetwork').value = member.network;
        document.getElementById('editEmail').value = member.email || '';
        document.getElementById('editPhone').value = member.phone || '';
        
        openModal('editMemberModal');
    }

    function confirmDelete(id, name) {
        document.getElementById('deleteMemberId').value = id;
        document.getElementById('deleteMemberName').innerText = name;
        openModal('deleteConfirmModal');
    }

    function executeDelete() {
        const id = document.getElementById('deleteMemberId').value;
        fetch('delete_member.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: id })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                alert("Member deleted successfully!");
                location.reload();
            } else {
                alert(data.message);
                closeModal('deleteConfirmModal');
            }
        });
    }

    function submitNewMember() {
        const payload = {
            first_name: document.getElementById('newFirstName').value.trim(),
            last_name:  document.getElementById('newLastName').value.trim(),
            network:    document.getElementById('newNetwork').value,
            email:      document.getElementById('newEmail').value.trim(),
            phone:      document.getElementById('newPhone').value.trim()
        };

        if (!payload.first_name || !payload.last_name) return alert("Please provide full name.");

        fetch('add_member.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                alert("New member added successfully!");
                location.reload();
            } else {
                alert(data.message);
            }
        });
    }

    function saveMemberEdits() {
        const payload = {
            id:         document.getElementById('editMemberId').value,
            first_name: document.getElementById('editFirstName').value.trim(),
            last_name:  document.getElementById('editLastName').value.trim(),
            network:    document.getElementById('editNetwork').value,
            email:      document.getElementById('editEmail').value.trim(),
            phone:      document.getElementById('editPhone').value.trim()
        };

        if (!payload.first_name || !payload.last_name) return alert("Please provide full name.");

        fetch('edit_member.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                alert("Member information updated successfully!");
                location.reload();
            } else {
                alert(data.message);
            }
        })
        .catch(err => {
            console.error(err);
            alert("Error updating member.");
        });
    }
</script>

<?php include 'includes/footer.php'; ?>
