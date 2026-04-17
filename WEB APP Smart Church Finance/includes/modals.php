<!-- Add Fund Modal -->
<div class="modal-overlay" id="addFundModal">
    <div class="modal-content glass">
        <div class="modal-header">
            <h3>Add New Church Fund</h3>
            <button class="modal-close" onclick="closeModal('addFundModal')">
                <i data-lucide="x"></i>
            </button>
        </div>
        <form class="modal-body">
            <div class="form-group">
                <label>Fund Name</label>
                <div style="position: relative;">
                    <i data-lucide="library" style="position: absolute; left: 16px; top: 13px; width: 18px; color: var(--text-dim);"></i>
                    <input type="text" class="input-glass" style="padding-left: 48px;" placeholder="e.g. Building Fund, Missions">
                </div>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea class="input-glass" style="height: 100px; resize: none;" placeholder="Purpose of this fund..."></textarea>
            </div>
            
            <div class="form-group">
                <label>Target Amount (Optional)</label>
                <input type="number" step="0.01" class="input-glass" placeholder="0.00">
            </div>

            <div class="form-group">
                <label>Fund Status</label>
                <select class="input-glass">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive / Archived</option>
                </select>
            </div>
        </form>
        <div class="modal-footer">
            <button class="btn-primary" style="background: rgba(255,255,255,0.05); color: var(--text-white);" onclick="closeModal('addFundModal')">Cancel</button>
            <button class="btn-primary">Create Fund</button>
        </div>
    </div>
</div>

<!-- Edit Fund Modal -->
<div class="modal-overlay" id="editModal">
    <div class="modal-content glass">
        <div class="modal-header">
            <h3>Modify Fund Details</h3>
            <button class="modal-close" onclick="closeModal('editModal')">
                <i data-lucide="x"></i>
            </button>
        </div>
        <form class="modal-body">
            <input type="hidden" id="edit_id">
            <div class="form-group">
                <label>Fund Name</label>
                <input type="text" class="input-glass" id="edit_name">
            </div>

            <div class="form-group">
                <label>Description</label>
                <textarea class="input-glass" id="edit_description" style="height: 100px; resize: none;"></textarea>
            </div>
            
            <div class="form-group">
                <label>Status</label>
                <select class="input-glass" id="edit_status">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
        </form>
        <div class="modal-footer">
            <button class="btn-primary" style="background: rgba(255,255,255,0.05); color: var(--text-white);" onclick="closeModal('editModal')">Cancel</button>
            <button class="btn-primary">Update Fund</button>
        </div>
    </div>
</div>

<!-- Add Contribution Modal -->
<div class="modal-overlay" id="addContributionModal">
    <div class="modal-content glass">
        <div class="modal-header">
            <h3>Record New Contribution</h3>
            <button class="modal-close" onclick="closeModal('addContributionModal')">
                <i data-lucide="x"></i>
            </button>
        </div>
        <form class="modal-body">
            <div class="form-group">
                <label>Select Member</label>
                <select class="input-glass">
                    <option value="">Anonymous / Walk-in</option>
                    <option value="1">John Doe</option>
                    <option value="2">Jane Smith</option>
                </select>
            </div>
            <div class="form-group">
                <label>Fund Category</label>
                <select class="input-glass">
                    <option value="1">Tithes</option>
                    <option value="2">Offering</option>
                    <option value="3">Building Fund</option>
                    <option value="4">Missions</option>
                </select>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div class="form-group">
                    <label>Amount (₱)</label>
                    <input type="number" step="0.01" class="input-glass" placeholder="0.00">
                </div>
                <div class="form-group">
                    <label>Payment Method</label>
                    <select class="input-glass">
                        <option value="cash">Cash</option>
                        <option value="gcash">G-Cash</option>
                        <option value="bank">Bank Transfer</option>
                        <option value="check">Check</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Reference Number (If Any)</label>
                <input type="text" class="input-glass" placeholder="Ref # or Check #">
            </div>
            <div class="form-group">
                <label>Notes</label>
                <textarea class="input-glass" style="height: 60px; resize: none;" placeholder="Optional notes..."></textarea>
            </div>
        </form>
        <div class="modal-footer">
            <button class="btn-primary" style="background: rgba(255,255,255,0.05); color: var(--text-white);" onclick="closeModal('addContributionModal')">Cancel</button>
            <button class="btn-primary">Save Contribution</button>
        </div>
    </div>
</div>

<!-- Add Expense Modal -->
<div class="modal-overlay" id="addExpenseModal">
    <div class="modal-content glass">
        <div class="modal-header">
            <h3>Record Church Expense</h3>
            <button class="modal-close" onclick="closeModal('addExpenseModal')">
                <i data-lucide="x"></i>
            </button>
        </div>
        <form class="modal-body">
            <div class="form-group">
                <label>Expense Date</label>
                <input type="date" class="input-glass" value="<?php echo date('Y-m-d'); ?>">
            </div>
            <div class="form-group">
                <label>Fund Source</label>
                <select class="input-glass">
                    <option value="1">General Fund</option>
                    <option value="2">Building Fund</option>
                    <option value="3">Missions</option>
                </select>
            </div>
            <div class="form-group">
                <label>Amount (₱)</label>
                <input type="number" step="0.01" class="input-glass" placeholder="0.00">
            </div>
            <div class="form-group">
                <label>Description / Purpose</label>
                <textarea class="input-glass" style="height: 80px; resize: none;" placeholder="e.g. Utility bills, Outreach logistics..."></textarea>
            </div>
        </form>
        <div class="modal-footer">
            <button class="btn-primary" style="background: rgba(255,255,255,0.05); color: var(--text-white);" onclick="closeModal('addExpenseModal')">Cancel</button>
            <button class="btn-primary" style="background: var(--danger);">Authorize Expense</button>
        </div>
    </div>
</div>

<!-- Add Staff Modal -->
<div class="modal-overlay" id="addUserModal">
    <div class="modal-content glass">
        <div class="modal-header">
            <h3>Register New Finance</h3>
            <button class="modal-close" onclick="closeModal('addUserModal')">
                <i data-lucide="x"></i>
            </button>
        </div>
        <form class="modal-body" id="addStaffForm">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div class="form-group">
                    <label>First Name</label>
                    <input type="text" id="staff_first_name" class="input-glass" placeholder="First Name" required>
                </div>
                <div class="form-group">
                    <label>Last Name</label>
                    <input type="text" id="staff_last_name" class="input-glass" placeholder="Last Name" required>
                </div>
            </div>
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" id="staff_email" class="input-glass" placeholder="staff@church.com" required>
            </div>
            <div class="form-group">
                <label>Phone Number</label>
                <input type="text" id="staff_phone" class="input-glass" placeholder="09xxxxxxxxx">
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div class="form-group">
                    <label>Assigned Role</label>
                    <select id="staff_role" class="input-glass">
                        <option value="staff">Finance Staff</option>
                        <option value="admin">Administrator</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Initial Password</label>
                    <div style="position: relative;">
                        <input type="password" id="staff_password" class="input-glass" placeholder="••••••••" required>
                        <button type="button" class="tool-btn" onclick="togglePassword(this)" style="position: absolute; right: 10px; top: 10px; padding: 4px;">
                            <i data-lucide="eye" style="width: 16px;"></i>
                        </button>
                    </div>
                </div>
            </div>
        </form>
        <div class="modal-footer">
            <button class="btn-primary" style="background: rgba(255,255,255,0.05); color: var(--text-white);" onclick="closeModal('addUserModal')">Cancel</button>
            <button class="btn-primary" onclick="submitAddStaff()">Create Account</button>
        </div>

    </div>
</div>

<!-- Edit Staff Modal -->
<div class="modal-overlay" id="editUserModal">
    <div class="modal-content glass">
        <div class="modal-header">
            <h3>Modify Accountant Details</h3>
            <button class="modal-close" onclick="closeModal('editUserModal')">
                <i data-lucide="x"></i>
            </button>
        </div>
        <form class="modal-body" id="editStaffForm">
            <input type="hidden" id="edit_staff_id">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div class="form-group">
                    <label>First Name</label>
                    <input type="text" id="edit_staff_first_name" class="input-glass" placeholder="First Name" required>
                </div>
                <div class="form-group">
                    <label>Last Name</label>
                    <input type="text" id="edit_staff_last_name" class="input-glass" placeholder="Last Name" required>
                </div>
            </div>
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" id="edit_staff_email" class="input-glass" placeholder="staff@church.com" required>
            </div>
            <div class="form-group">
                <label>Phone Number</label>
                <input type="text" id="edit_staff_phone" class="input-glass" placeholder="09xxxxxxxxx">
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div class="form-group">
                    <label>Assigned Role</label>
                    <select id="edit_staff_role" class="input-glass">
                        <option value="staff">Finance Staff</option>
                        <option value="admin">Administrator</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>New Password (Leave blank for no change)</label>
                    <div style="position: relative;">
                        <input type="password" id="edit_staff_password" class="input-glass" placeholder="••••••••">
                        <button type="button" class="tool-btn" onclick="togglePassword(this)" style="position: absolute; right: 10px; top: 10px; padding: 4px;">
                            <i data-lucide="eye" style="width: 16px;"></i>
                        </button>
                    </div>
                </div>
            </div>
        </form>
        <div class="modal-footer">
            <button class="btn-primary" style="background: rgba(255,255,255,0.05); color: var(--text-white);" onclick="closeModal('editUserModal')">Cancel</button>
            <button class="btn-primary" onclick="submitEditStaff()">Update Account</button>
        </div>
    </div>
</div>

<!-- Add Member Modal -->

<div class="modal-overlay" id="addMemberModal">
    <div class="modal-content glass">
        <div class="modal-header">
            <h3>Register New Member</h3>
            <button class="modal-close" onclick="closeModal('addMemberModal')">
                <i data-lucide="x"></i>
            </button>
        </div>
        <form class="modal-body">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" class="input-glass" placeholder="Member's Name">
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="text" class="input-glass" placeholder="09xxxxxxxxx">
                </div>
                <div class="form-group">
                    <label>Email (Optional)</label>
                    <input type="email" class="input-glass" placeholder="email@example.com">
                </div>
            </div>
            <div class="form-group">
                <label>Address</label>
                <textarea class="input-glass" style="height: 60px; resize: none;" placeholder="Full Address"></textarea>
            </div>
        </form>
        <div class="modal-footer">
            <button class="btn-primary" style="background: rgba(255,255,255,0.05); color: var(--text-white);" onclick="closeModal('addMemberModal')">Cancel</button>
            <button class="btn-primary">Add Member</button>
        </div>
    </div>
</div>

<!-- Detailed View Modal -->
<div class="modal-overlay" id="viewModal">
    <div class="modal-content glass" style="max-width: 600px;">
        <div class="modal-header">
            <h3>Record Details</h3>
            <button class="modal-close" onclick="closeModal('viewModal')">
                <i data-lucide="x"></i>
            </button>
        </div>
        <div class="modal-body" id="view_content">
            <p style="color: var(--text-dim); text-align: center;">Loading record details...</p>
        </div>
        <div class="modal-footer">
            <button class="btn-primary" onclick="closeModal('viewModal')">Close View</button>
        </div>
    </div>
</div>

<!-- Confirmation Delete Modal -->
<div class="modal-overlay" id="deleteConfirmModal">
    <div class="modal-content glass" style="max-width: 400px; text-align: center;">
        <div class="modal-header" style="justify-content: center; border: none; padding-bottom: 0;">
            <div style="background: rgba(239, 68, 68, 0.1); padding: 16px; border-radius: 50%; margin-bottom: 16px;">
                <i data-lucide="alert-triangle" style="color: var(--danger); width: 42px; height: 42px;"></i>
            </div>
        </div>
        <div class="modal-body" style="padding-top: 0;">
            <h3 style="font-size: 1.4rem;">Confirm Deletion</h3>
            <p style="color: var(--text-dim); margin-top: 12px; font-size: 0.95rem;">You are about to remove this record from the database. This action is irreversible.</p>
        </div>
        <div class="modal-footer" style="justify-content: center; background: transparent; padding-top: 0; padding-bottom: 40px;">
            <button class="btn-primary" style="background: rgba(255,255,255,0.05); color: var(--text-white);" onclick="closeModal('deleteConfirmModal')">Cancel Action</button>
            <button class="btn-primary" style="background: var(--danger); box-shadow: 0 4px 20px rgba(239, 68, 68, 0.4);">Permanent Delete</button>
        </div>
    </div>
</div>
