<?php 
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}
require_once 'database/db.php';
$db = new Database();
$conn = $db->connect();

// Fetch staff and admins only
$stmt = $conn->query("SELECT * FROM users WHERE role IN ('admin', 'staff') ORDER BY role ASC, first_name ASC");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Staff Management";
include 'includes/header.php'; 
include 'includes/sidebar.php'; 
?>

<main class="main-content">
    <?php include 'includes/navbar.php'; ?>

    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
        <h2 style="font-size: 1.5rem; font-weight: 700;">Finance Staff Management</h2>
        <div style="display: flex; gap: 12px;">
            <button class="btn-primary" onclick="openModal('addUserModal')" style="width: auto; padding: 10px 20px; display: flex; align-items: center; gap: 8px;">
                <i data-lucide="plus-circle"></i> Register New Finance
            </button>
        </div>
    </div>


    <!-- Users Table Card -->
    <section class="table-container glass">
        <table class="datatable">
            <thead>
                <tr>
                    <th>Avatar</th>
                    <th>Full Name</th>
                    <th>Email Address</th>
                    <th>Role</th>
                    <th>Phone</th>
                    <th style="text-align: center;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td><img src="https://i.pravatar.cc/40?u=<?php echo $u['id']; ?>" class="avatar" style="border-radius: 12px;"></td>
                    <td style="font-weight: 600;"><?php echo htmlspecialchars($u['first_name'] . ' ' . $u['last_name']); ?></td>
                    <td><?php echo htmlspecialchars($u['email']); ?></td>
                    <td><span style="background: rgba(79, 70, 229, 0.15); color: var(--primary-light); padding: 4px 10px; border-radius: 20px; font-size: 0.75rem; text-transform: uppercase;"><?php echo htmlspecialchars($u['role']); ?></span></td>
                    <td><?php echo htmlspecialchars($u['phone'] ?: '—'); ?></td>
                    <td>
                        <div style="display: flex; gap: 8px; justify-content: center;">
                            <button class="tool-btn" onclick='openEditModal(<?php echo json_encode($u); ?>)'>
                                <i data-lucide="edit-3" style="width: 16px;"></i>
                            </button>
                            <?php if ($u['id'] !== (int)$_SESSION['user_id']): ?>
                                <button class="tool-btn" onclick="confirmDeleteStaff(<?php echo $u['id']; ?>, '<?php echo addslashes($u['first_name'] . ' ' . $u['last_name']); ?>')" style="color: var(--danger);">
                                    <i data-lucide="trash-2" style="width: 16px;"></i>
                                </button>
                            <?php else: ?>
                                <button class="tool-btn" style="opacity: 0.3; cursor: not-allowed;" title="You cannot delete yourself">
                                    <i data-lucide="user-minus" style="width: 16px;"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</main>

<script>
    let staffToDelete = null;

    function submitAddStaff() {
        const data = {
            first_name: document.getElementById('staff_first_name').value,
            last_name: document.getElementById('staff_last_name').value,
            email: document.getElementById('staff_email').value,
            phone: document.getElementById('staff_phone').value,
            role: document.getElementById('staff_role').value,
            password: document.getElementById('staff_password').value
        };

        if(!data.first_name || !data.last_name || !data.email || !data.password) {
            alert("Please fill in all required fields.");
            return;
        }

        fetch('add_staff.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        })
        .then(res => res.json())
        .then(res => {
            if(res.success) {
                location.reload();
            } else {
                alert(res.message);
            }
        });
    }

    function openEditModal(user) {
        document.getElementById('edit_staff_id').value = user.id;
        document.getElementById('edit_staff_first_name').value = user.first_name;
        document.getElementById('edit_staff_last_name').value = user.last_name;
        document.getElementById('edit_staff_email').value = user.email;
        document.getElementById('edit_staff_phone').value = user.phone || '';
        document.getElementById('edit_staff_role').value = user.role;
        document.getElementById('edit_staff_password').value = ''; // Always clear password field

        openModal('editUserModal');
        lucide.createIcons();
    }

    function submitEditStaff() {
        const data = {
            id: document.getElementById('edit_staff_id').value,
            first_name: document.getElementById('edit_staff_first_name').value,
            last_name: document.getElementById('edit_staff_last_name').value,
            email: document.getElementById('edit_staff_email').value,
            phone: document.getElementById('edit_staff_phone').value,
            role: document.getElementById('edit_staff_role').value,
            password: document.getElementById('edit_staff_password').value
        };

        if(!data.first_name || !data.last_name || !data.email || !data.role) {
            alert("Please fill in all required fields.");
            return;
        }

        fetch('update_staff.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        })
        .then(res => res.json())
        .then(res => {
            if(res.success) {
                location.reload();
            } else {
                alert(res.message);
            }
        });
    }

    function confirmDeleteStaff(id, name) {
        staffToDelete = id;
        const modal = document.getElementById('deleteConfirmModal');
        modal.querySelector('h3').innerText = "Delete " + name + "?";
        modal.querySelector('p').innerText = "Are you sure you want to remove this staff member? This will permanently disable their access to the system.";
        
        // Update the delete button in modal
        const deleteBtn = modal.querySelector('.btn-primary[style*="var(--danger)"]');
        deleteBtn.onclick = function() {
            proceedWithDelete();
        };

        openModal('deleteConfirmModal');
    }

    function proceedWithDelete() {
        if(!staffToDelete) return;

        fetch('delete_user.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: staffToDelete })
        })
        .then(res => res.json())
        .then(res => {
            if(res.success) {
                location.reload();
            } else {
                alert(res.message);
                closeModal('deleteConfirmModal');
            }
        });
    }
</script>


<?php include 'includes/footer.php'; ?>

