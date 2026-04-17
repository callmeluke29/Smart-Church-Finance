<?php 
session_start();
require_once 'database/db.php';

// Authentication Check
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$db = new Database();
$conn = $db->connect();

// Fetch fresh user data
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$page_title = "User Profile";
include 'includes/header.php'; 
include 'includes/sidebar.php'; 
?>


<main class="main-content">
    <?php include 'includes/navbar.php'; ?>

    <div style="max-width: 800px; margin: 0 auto;">
        <!-- Profile Header Card -->
        <section class="glass" style="padding: 40px; text-align: center; margin-bottom: 24px;">
            <div style="position: relative; display: inline-block;">
                <img src="https://i.pravatar.cc/150?u=icctithe" alt="User Avatar" style="width: 120px; height: 120px; border-radius: 50%; border: 4px solid var(--primary); margin-bottom: 16px;">
                <button class="tool-btn" style="position: absolute; bottom: 10px; right: 0; background: var(--primary); color: white; border-radius: 50%; width: 32px; height: 32px; border: 2px solid var(--bg-dark);">
                    <i data-lucide="camera" style="width: 16px;"></i>
                </button>
            </div>
            <h2 style="font-size: 1.8rem; font-weight: 700;"><?php echo $_SESSION['user_name']; ?></h2>
            <p style="color: var(--text-dim); text-transform: capitalize;"><?php echo $_SESSION['role']; ?> Account</p>
        </section>

        <!-- Information Tiling -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">
            <section class="glass" style="padding: 32px;">
                <h3 style="font-size: 1.1rem; margin-bottom: 24px;">Personal Details</h3>
                
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" class="input-glass" value="<?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>" readonly>
                </div>

                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" class="input-glass" value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
                </div>

                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="text" class="input-glass" value="<?php echo htmlspecialchars($user['phone'] ?? '—'); ?>" readonly>
                </div>

                <p style="font-size: 0.8rem; color: var(--text-dim); margin-top: 10px;">
                    <i data-lucide="info" style="width: 14px; vertical-align: middle;"></i> 
                    To update your profile details, please contact a System Administrator.
                </p>
            </section>

            <section class="glass" style="padding: 32px;">
                <h3 style="font-size: 1.1rem; margin-bottom: 24px;">Account Security</h3>
                               <div class="form-group">
                    <label>Current Password</label>
                    <div style="position: relative;">
                        <input type="password" id="v_auth_code_x" class="input-glass" placeholder="Enter current password" 
                               autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly')">
                        <button type="button" class="tool-btn" onclick="togglePassword(this)" style="position: absolute; right: 10px; top: 10px; padding: 4px;">
                            <i data-lucide="eye" style="width: 16px;"></i>
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label>New Password</label>
                    <div style="position: relative;">
                        <input type="password" id="v_key_new_x" class="input-glass" placeholder="Enter new password" autocomplete="new-password">
                        <button type="button" class="tool-btn" onclick="togglePassword(this)" style="position: absolute; right: 10px; top: 10px; padding: 4px;">
                            <i data-lucide="eye" style="width: 16px;"></i>
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label>Confirm New Password</label>
                    <div style="position: relative;">
                        <input type="password" id="v_key_conf_x" class="input-glass" placeholder="Confirm new password" autocomplete="new-password">
                        <button type="button" class="tool-btn" onclick="togglePassword(this)" style="position: absolute; right: 10px; top: 10px; padding: 4px;">
                            <i data-lucide="eye" style="width: 16px;"></i>
                        </button>
                    </div>
                </div>


                <button class="btn-primary" style="background: rgba(255,255,255,0.05); color: var(--text-white);" onclick="submitPasswordChange()">Change Password</button>
            </section>
        </div>

        <!-- System Activity Log (Mockup) -->
        <section class="table-container glass" style="margin-top: 24px; padding: 24px;">
            <h3 style="font-size: 1.1rem; margin-bottom: 20px;">Recent Activity</h3>
            <table class="datatable">
                <thead>
                    <tr>
                        <th>Activity</th>
                        <th>Module</th>
                        <th>Device</th>
                        <th>Timestamp</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Logged in successfully</td>
                        <td>Authentication</td>
                        <td>Chrome / Linux</td>
                        <td>2 mins ago</td>
                    </tr>
                    <tr>
                        <td>Contribution Record #TXN-001</td>
                        <td>Financials</td>
                        <td>Chrome / Linux</td>
                        <td>1 hour ago</td>
                    </tr>
                </tbody>
            </table>
        </section>
    </div>
</main>

<script>
    function submitPasswordChange() {
        const current_pw = document.getElementById('v_auth_code_x').value;
        const new_pw = document.getElementById('v_key_new_x').value;
        const confirm_pw = document.getElementById('v_key_conf_x').value;

        if (!current_pw || !new_pw || !confirm_pw) {
            alert("Please fill in all password fields.");
            return;
        }

        if (new_pw !== confirm_pw) {
            alert("New passwords do not match.");
            return;
        }

        if (new_pw.length < 6) {
            alert("New password must be at least 6 characters.");
            return;
        }

        fetch('change_password.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                current_password: current_pw,
                new_password: new_pw
            })
        })
        .then(res => res.json())
        .then(res => {
            alert(res.message);
            if (res.success) {
                document.getElementById('v_auth_code_x').value = '';
                document.getElementById('v_key_new_x').value = '';
                document.getElementById('v_key_conf_x').value = '';
            }
        });
    }

    // Force clear autofilled passwords on load
    window.addEventListener('load', () => {
        setTimeout(() => {
            if(document.getElementById('v_auth_code_x')) document.getElementById('v_auth_code_x').value = '';
            if(document.getElementById('v_key_new_x')) document.getElementById('v_key_new_x').value = '';
            if(document.getElementById('v_key_conf_x')) document.getElementById('v_key_conf_x').value = '';
        }, 500);
    });
</script>


<?php include 'includes/footer.php'; ?>
