<?php 
session_start();
$page_title = "Church Funds Management";
include 'includes/header.php'; 
include 'includes/sidebar.php'; 
?>

<main class="main-content">
    <?php include 'includes/navbar.php'; ?>

    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
        <h2 style="font-size: 1.5rem; font-weight: 700;">Church Funds</h2>
        <button class="btn-primary" onclick="openModal('addFundModal')" style="width: auto; padding: 10px 20px; display: flex; align-items: center; gap: 8px;">
            <i data-lucide="plus"></i> Create New Fund
        </button>
    </div>


    <!-- Funds Table Card -->
    <section class="table-container glass">
        <table class="datatable">
            <thead>
                <tr>
                    <th>Fund ID</th>
                    <th>Fund Name</th>
                    <th>Description</th>
                    <th>Total Collected</th>
                    <th>Last Transaction</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><code style="background: rgba(255,255,255,0.05); padding: 4px 8px; border-radius: 6px; font-size: 0.8rem; border: 1px solid var(--glass-border);">FND-001</code></td>
                    <td>
                        <div style="font-weight: 600;">Tithes</div>
                        <div style="font-size: 0.75rem; color: var(--text-dim);">General Member Contribution</div>
                    </td>
                    <td>10% Biblical giving</td>
                    <td>
                        <div style="font-weight: 600;">₱150,500.00</div>
                        <div style="width: 100px; height: 4px; background: rgba(255,255,255,0.1); border-radius: 2px; margin-top: 4px;">
                            <div style="width: 100%; height: 100%; background: var(--success); border-radius: 2px;"></div>
                        </div>
                    </td>
                    <td>Mar 30, 2026</td>
                    <td><span style="background: rgba(16, 185, 129, 0.15); color: var(--success); padding: 4px 10px; border-radius: 20px; font-size: 0.75rem;">Active</span></td>
                    <td>
                        <div style="display: flex; gap: 8px;">
                            <button class="tool-btn" onclick="openModal('viewModal')" title="View"><i data-lucide="eye" style="width: 16px;"></i></button>
                            <button class="tool-btn" onclick="openModal('editModal')" title="Edit"><i data-lucide="edit-3" style="width: 16px;"></i></button>
                            <button class="tool-btn" onclick="openModal('deleteConfirmModal')" title="Delete" style="color: var(--danger);"><i data-lucide="trash-2" style="width: 16px;"></i></button>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td><code style="background: rgba(255,255,255,0.05); padding: 4px 8px; border-radius: 6px; font-size: 0.8rem; border: 1px solid var(--glass-border);">FND-002</code></td>
                    <td>
                        <div style="font-weight: 600;">Building Fund</div>
                        <div style="font-size: 0.75rem; color: var(--text-dim);">Infrastructure & Maintenance</div>
                    </td>
                    <td>For new sanctuary construction</td>
                    <td>
                        <div style="font-weight: 600;">₱2,450,000.00</div>
                        <div style="width: 100px; height: 4px; background: rgba(255,255,255,0.1); border-radius: 2px; margin-top: 4px;">
                            <div style="width: 65%; height: 100%; background: var(--primary); border-radius: 2px;"></div>
                        </div>
                    </td>
                    <td>Mar 28, 2026</td>
                    <td><span style="background: rgba(16, 185, 129, 0.15); color: var(--success); padding: 4px 10px; border-radius: 20px; font-size: 0.75rem;">Active</span></td>
                    <td>
                        <div style="display: flex; gap: 8px;">
                            <button class="tool-btn" onclick="openModal('viewModal')" title="View"><i data-lucide="eye" style="width: 16px;"></i></button>
                            <button class="tool-btn" onclick="openModal('editModal')" title="Edit"><i data-lucide="edit-3" style="width: 16px;"></i></button>
                            <button class="tool-btn" onclick="openModal('deleteConfirmModal')" title="Delete" style="color: var(--danger);"><i data-lucide="trash-2" style="width: 16px;"></i></button>
                        </div>
                    </td>
                </tr>


            </tbody>
        </table>
    </section>
</main>

<?php include 'includes/footer.php'; ?>

