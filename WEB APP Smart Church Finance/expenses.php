<?php 
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}
$page_title = "Expense Tracking";
include 'includes/header.php'; 
include 'includes/sidebar.php'; 
?>

<main class="main-content">
    <?php include 'includes/navbar.php'; ?>

    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
        <h2 style="font-size: 1.5rem; font-weight: 700;">Church Expenses</h2>
        <button class="btn-primary" onclick="openModal('addExpenseModal')" style="width: auto; padding: 10px 20px; display: flex; align-items: center; gap: 8px;">
            <i data-lucide="plus-circle"></i> Record New Expense
        </button>
    </div>


    <!-- Expenses Table Card -->
    <section class="table-container glass">
        <table class="datatable">
            <thead>
                <tr>
                    <th>Expense Date</th>
                    <th>Fund Used</th>
                    <th>Amount</th>
                    <th>Description</th>
                    <th>Recorded By</th>
                    <th>Receipt</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td style="font-weight: 600; color: var(--primary-light);">Mar 25, 2026</td>
                    <td><span style="background: rgba(255, 255, 255, 0.05); padding: 4px 10px; border-radius: 8px; font-size: 0.8rem;">General Fund</span></td>
                    <td style="font-weight: 700;">₱2,500.00</td>
                    <td>Electricity Bill - March 2026</td>
                    <td>Admin User</td>
                    <td><i data-lucide="file-text" style="width: 16px; color: var(--primary-light);"></i></td>
                    <td>
                        <div style="display: flex; gap: 8px;">
                            <button class="tool-btn" onclick="openModal('editExpenseModal')"><i data-lucide="edit-3" style="width: 16px;"></i></button>
                            <button class="tool-btn" onclick="openModal('deleteConfirmModal')" style="color: var(--danger);"><i data-lucide="trash-2" style="width: 16px;"></i></button>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td style="font-weight: 600; color: var(--primary-light);">Mar 20, 2026</td>
                    <td><span style="background: rgba(255, 255, 255, 0.05); padding: 4px 10px; border-radius: 8px; font-size: 0.8rem;">Missions</span></td>
                    <td style="font-weight: 700;">₱10,000.00</td>
                    <td>Outreach Program - Barangay San Jose</td>
                    <td>Finance Staff</td>
                    <td><i data-lucide="file-text" style="width: 16px; color: var(--primary-light);"></i></td>
                    <td>
                        <div style="display: flex; gap: 8px;">
                            <button class="tool-btn" onclick="openModal('editExpenseModal')"><i data-lucide="edit-3" style="width: 16px;"></i></button>
                            <button class="tool-btn" onclick="openModal('deleteConfirmModal')" style="color: var(--danger);"><i data-lucide="trash-2" style="width: 16px;"></i></button>
                        </div>
                    </td>
                </tr>

            </tbody>
        </table>
    </section>
</main>

<?php include 'includes/footer.php'; ?>
