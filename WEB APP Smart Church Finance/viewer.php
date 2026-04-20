<?php
session_start();
$page_title = "Tithes Viewer";
$no_sidebar = true;
include 'includes/header.php';
require_once 'database/function.php';
require_once 'database/db.php';

$dbFunc = new DBFunctions();
$database = new Database();
$conn = $database->connect();

// Auto-authenticate if already logged in as a member
if (isset($_SESSION['user_id']) && isset($_SESSION['role']) && $_SESSION['role'] === 'member') {
    $_SESSION['viewer_step'] = 3;
    $_SESSION['viewer_member_id'] = $_SESSION['user_id'];
    $_SESSION['viewer_member_name'] = $_SESSION['user_name'];
}

$step = $_SESSION['viewer_step'] ?? 1;
$error_msg = '';
$success_msg = '';
$results = null;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['action']) && $_POST['action'] === 'request_otp') {
        $search_query = trim($_POST['identifier']);
        if (!empty($search_query)) {
            // Find member in users table (only role='member')
            $stmt = $conn->prepare("SELECT id, first_name, last_name, email, phone FROM users WHERE (email = :id OR phone = :id) AND role = 'member' LIMIT 1");
            $stmt->execute(['id' => $search_query]);
            $member = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($member) {
                // Generate 6-digit OTP
                $otp = "111111"; // Fixed default OTP for testing
                
                $_SESSION['viewer_otp'] = $otp;
                $_SESSION['viewer_member_id'] = $member['id'];
                $_SESSION['viewer_member_name'] = $member['first_name'] . ' ' . $member['last_name'];
                $_SESSION['viewer_identifier'] = $search_query;
                $_SESSION['viewer_step'] = 2;
                $step = 2;
                $success_msg = "An authentication code has been sent. <small>(Dev Note: {$otp})</small>";
            } else {
                $error_msg = "No member found with that email or phone number.";
            }
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'verify_otp') {
        $entered_otp = trim($_POST['otp']);
        if ($entered_otp === $_SESSION['viewer_otp']) {
            $_SESSION['viewer_step'] = 3;
            $step = 3;
        } else {
            $error_msg = "Invalid authentication code. Please try again.";
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'logout') {
        if (isset($_SESSION['role']) && $_SESSION['role'] === 'member') {
            session_destroy();
            header("Location: login.php");
        } else {
            unset($_SESSION['viewer_step'], $_SESSION['viewer_otp'], $_SESSION['viewer_member_id'], $_SESSION['viewer_member_name'], $_SESSION['viewer_identifier']);
            header("Location: viewer.php");
        }
        exit;
    }
}

// Fetch results using the consolidated users table
if ($step === 3 && isset($_SESSION['viewer_member_id'])) {
    $mid = $_SESSION['viewer_member_id'];

    // 1. Fetch History with Service Types
    $col_stmt = $conn->prepare("
        SELECT 
            ce.amount, 
            cs.service_date, 
            cs.service_type, 
            f.name as fund_name 
        FROM collection_entries ce
        JOIN collection_sessions cs ON ce.session_id = cs.id
        LEFT JOIN funds f ON f.id = 1 -- Assuming default Fund ID 1 is Tithes
        WHERE ce.member_id = :member_id 
        ORDER BY cs.service_date DESC, ce.created_at DESC
    ");
    $col_stmt->execute(['member_id' => $mid]);
    $results = $col_stmt->fetchAll(PDO::FETCH_ASSOC);

    // 2. Fetch Analytics
    // Lifetime Giving
    $stmt = $conn->prepare("SELECT SUM(amount) as total FROM collection_entries WHERE member_id = ?");
    $stmt->execute([$mid]);
    $total_giving = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

    // Latest Contribution
    $stmt = $conn->prepare("SELECT amount FROM collection_entries WHERE member_id = ? ORDER BY created_at DESC LIMIT 1");
    $stmt->execute([$mid]);
    $latest_contribution = $stmt->fetch(PDO::FETCH_ASSOC)['amount'] ?? 0;

    // Service Attendance (Unique Sessions)
    $stmt = $conn->prepare("SELECT COUNT(DISTINCT session_id) as count FROM collection_entries WHERE member_id = ?");
    $stmt->execute([$mid]);
    $service_attendance = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    // 3. SECURELY Fetch Profile Data for Editing
    $stmt = $conn->prepare("SELECT first_name, last_name, email, phone FROM users WHERE id = ?");
    $stmt->execute([$mid]);
    $uProfile = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>



<main class="auth-wrapper" style="padding: 2rem;">
    <div class="auth-card glass" style="max-width: 800px; width: 100%;">
        
        <div style="margin-bottom: 2rem; display: flex; align-items: center; justify-content: space-between;">
            <div>
                <?php if ($step === 1): ?>
                    <a href="landingpage.php" style="color: var(--primary-light); text-decoration: none; display: flex; align-items: center; gap: 4px; font-size: 0.9rem; margin-bottom: 1rem;">
                        <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i> Back home
                    </a>
                <?php endif; ?>
                
                <h1><i data-lucide="shield-check" style="color: var(--primary); display: inline-block; vertical-align: middle; margin-right: 8px;"></i> Secure Tithes Viewer</h1>
                <?php if ($step === 1): ?>
                    <p>Enter your contact details to receive a secure access code.</p>
                <?php elseif ($step === 2): ?>
                    <p>Verification Code Required</p>
                <?php elseif ($step === 3): ?>
                    <p>Viewing contributions for <strong><?php echo htmlspecialchars($_SESSION['viewer_member_name']); ?></strong></p>
                <?php endif; ?>
            </div>
            <i data-lucide="church" style="width: 48px; height: 48px; color: var(--primary); opacity: 0.2;"></i>
        </div>

        <?php if (!empty($error_msg)): ?>
            <div style="background: rgba(239, 68, 68, 0.1); color: #ef4444; padding: 1rem; border-radius: 8px; border: 1px solid rgba(239, 68, 68, 0.2); margin-bottom: 1.5rem;">
                <i data-lucide="alert-circle" style="display: inline-block; vertical-align: text-bottom; margin-right: 4px; width: 18px; height: 18px;"></i>
                <?php echo htmlspecialchars($error_msg); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($success_msg)): ?>
            <div style="background: rgba(16, 185, 129, 0.1); color: #10b981; padding: 1rem; border-radius: 8px; border: 1px solid rgba(16, 185, 129, 0.2); margin-bottom: 1.5rem;">
                <i data-lucide="check-circle" style="display: inline-block; vertical-align: text-bottom; margin-right: 4px; width: 18px; height: 18px;"></i>
                <?php echo $success_msg; ?>
            </div>
        <?php endif; ?>

        <?php if ($step === 1): ?>
            <!-- STEP 1: Form to enter Identifier (Email/Phone) -->
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST" style="margin-bottom: 2rem;">
                <input type="hidden" name="action" value="request_otp">
                <div class="form-group" style="display: flex; flex-direction: column; align-items: center; gap: 1rem;">
                    <div style="width: 100%; max-width: 400px; text-align: center;">
                        <label style="display: block; margin-bottom: 0.5rem;">Email Address or Phone Number</label>
                        <div style="position: relative;">
                            <i data-lucide="user" style="position: absolute; left: 16px; top: 13px; width: 18px; color: var(--text-dim);"></i>
                            <input type="text" name="identifier" class="input-glass" style="padding-left: 48px; text-align: center;" placeholder="e.g. member@gmail.com or 09123456789" required>
                        </div>
                    </div>
                    <button type="submit" class="btn-primary" style="white-space: nowrap; padding: 12px 32px; width: 100%; max-width: 400px;">Send Code</button>
                </div>
            </form>
            
        <?php elseif ($step === 2): ?>
            <!-- STEP 2: Form to enter OTP -->
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST" style="margin-bottom: 2rem; display: flex; flex-direction: column; align-items: center;">
                <input type="hidden" name="action" value="verify_otp">
                
                <div class="form-group" style="width: 100%; max-width: 400px; text-align: center;">
                    <label style="display: block; margin-bottom: 0.5rem;">Enter the 6-digit code sent to <?php echo htmlspecialchars($_SESSION['viewer_identifier']); ?></label>
                    <div style="position: relative; margin: 0 auto; max-width: 300px;">
                        <i data-lucide="key" style="position: absolute; left: 16px; top: 13px; width: 18px; color: var(--text-dim);"></i>
                        <input type="text" name="otp" class="input-glass" style="padding-left: 48px; letter-spacing: 4px; font-weight: bold; font-size: 1.1rem; text-align: center;" placeholder="------" required maxlength="6" autocomplete="one-time-code">
                    </div>
                </div>
                
                <div style="display: flex; gap: 1rem; width: 100%; max-width: 400px; justify-content: center;">
                    <button type="submit" class="btn-primary" style="flex: 1;">Verify</button>
                    <!-- Allow user to go back and try a different email -->
                    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST" style="flex: 1;">
                        <input type="hidden" name="action" value="logout">
                        <button type="submit" style="background: transparent; border: 1px solid rgba(255,255,255,0.1); color: var(--text-dim); padding: 12px 24px; border-radius: 8px; cursor: pointer; transition: all 0.2s; width: 100%;">Cancel</button>
                    </form>
                </div>
            </form>

        <?php elseif ($step === 3 && $results !== null): ?>
            <!-- STEP 3: Premium Dashboard View -->
            <div>
                <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 2rem;">
                    <div>
                        <h2 style="font-size: 1.8rem; font-weight: 800; color: var(--text-white); margin-bottom: 4px;">Welcome back, <?php echo htmlspecialchars(explode(' ', $_SESSION['viewer_member_name'])[0]); ?>!</h2>
                        <p style="color: var(--text-dim);">Member Dashboard & Financial stewardship record for <?php echo htmlspecialchars($_SESSION['viewer_member_name']); ?></p>
                    </div>
                    <div style="display: flex; gap: 12px; align-items: center;">
                        <button onclick="openModal('editProfileModal')" class="tool-btn" title="Account Settings" style="padding: 8px 12px; border-radius: 8px;">
                            <i data-lucide="settings" style="width: 18px; color: var(--text-dim);"></i>
                        </button>
                        <button onclick="openModal('onlineGivingModal')" class="btn-pill-green glow" style="padding: 8px 16px; border-radius: 8px; font-size: 0.9rem; display: flex; align-items: center; gap: 8px;">
                            <i data-lucide="smartphone" style="width: 16px;"></i> Online Giving
                        </button>
                        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST" style="margin: 0;">
                            <input type="hidden" name="action" value="logout">
                            <button type="submit" class="tool-btn" style="color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.2); background: rgba(239, 68, 68, 0.1); padding: 8px 16px; border-radius: 8px; display: flex; align-items: center; gap: 8px; cursor: pointer;">
                                <i data-lucide="log-out" style="width: 16px;"></i> Logout
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Modals -->
                <!-- DECLARE ONLINE GIVING MODAL -->
                <div class="modal-overlay" id="onlineGivingModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); z-index: 1000; align-items: center; justify-content: center;">
                    <div class="modal-content glass" style="max-width: 500px; width: 100%; border: 1px solid var(--primary); border-radius: 20px; padding: 32px; background: var(--bg-dark);">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                            <h3 style="color: var(--text-white); font-size: 1.4rem; font-weight: 700;">Declare Online Tithes & Offerings</h3>
                            <button onclick="document.getElementById('onlineGivingModal').style.display='none'" style="background: transparent; border: none; color: var(--text-dim); cursor: pointer;"><i data-lucide="x"></i></button>
                        </div>
                        <div style="display: grid; gap: 16px;">
                            <div class="input-group">
                                <label>Amount (PHP)</label>
                                <input type="number" id="ogAmount" class="pill-input" placeholder="0.00" required>
                            </div>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                                <div class="input-group">
                                    <label>Fund Type</label>
                                    <select id="ogFundType" class="pill-input">
                                        <option value="tithe">Tithe</option>
                                        <option value="offering">Offering</option>
                                    </select>
                                </div>
                                <div class="input-group">
                                    <label>Mode of Payment</label>
                                    <select id="ogMode" class="pill-input">
                                        <option value="gcash">GCash</option>
                                        <option value="bank_transfer">Bank Transfer</option>
                                        <option value="maya">Maya</option>
                                    </select>
                                </div>
                            </div>
                            <div class="input-group">
                                <label>Reference Number</label>
                                <input type="text" id="ogRefStr" class="pill-input" placeholder="Enter Transaction Ref No." required>
                            </div>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                                <div class="input-group">
                                    <label>Service Date</label>
                                    <input type="date" id="ogServiceDate" class="pill-input" value="<?php echo date('Y-m-d'); ?>" required>
                                </div>
                                <div class="input-group">
                                    <label>Service Type</label>
                                    <select id="ogServiceType" class="pill-input">
                                        <option value="First Service">First Service</option>
                                        <option value="Second Service">Second Service</option>
                                        <option value="Third Service">Third Service</option>
                                        <option value="Empowerment">Empowerment</option>
                                    </select>
                                </div>
                            </div>
                            <div class="input-group">
                                <label>Upload Receipt / Screenshot</label>
                                <div id="ogReceiptDropzone" onclick="document.getElementById('ogReceipt').click()"
                                    style="border: 2px dashed var(--glass-border); border-radius: 12px; padding: 24px; text-align: center; cursor: pointer; transition: border-color 0.2s; background: rgba(255,255,255,0.02);"
                                    onmouseenter="this.style.borderColor='var(--primary)'" onmouseleave="this.style.borderColor='var(--glass-border)'">
                                    <i data-lucide="upload-cloud" style="width:28px; height:28px; color:var(--text-dim); margin-bottom:8px;"></i>
                                    <p style="color:var(--text-dim); font-size:0.85rem; margin:0;">Click to upload receipt</p>
                                    <p style="color:var(--text-dim); font-size:0.75rem; margin-top:4px;">JPG, PNG, PDF supported</p>
                                </div>
                                <input type="file" id="ogReceipt" class="pill-input" accept="image/*, .pdf" style="display:none;" onchange="previewReceipt(this, 'ogReceiptDropzone', 'ogReceiptPreview')">
                                <div id="ogReceiptPreview" style="margin-top: 10px; display:none; text-align: center;"></div>
                            </div>
                            <button onclick="submitOnlinePayment()" class="btn-pill-green" style="margin-top: 16px; padding: 16px; width: 100%;">
                                Submit for Verification
                            </button>
                        </div>
                    </div>
                </div>

                <!-- EDIT PROFILE MODAL -->
                <div class="modal-overlay" id="editProfileModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); z-index: 1000; align-items: center; justify-content: center;">
                    <div class="modal-content glass" style="max-width: 500px; width: 100%; border: 1px solid var(--primary); border-radius: 20px; padding: 32px; background: var(--bg-dark);">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                            <h3 style="color: var(--text-white); font-size: 1.4rem; font-weight: 700;">Account Settings</h3>
                            <button onclick="document.getElementById('editProfileModal').style.display='none'" style="background: transparent; border: none; color: var(--text-dim); cursor: pointer;"><i data-lucide="x"></i></button>
                        </div>
                        <div style="display: grid; gap: 16px;">
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                                <div class="input-group">
                                    <label>First Name</label>
                                    <input type="text" id="editFirstName" class="pill-input" value="<?php echo htmlspecialchars($uProfile['first_name'] ?? ''); ?>" required>
                                </div>
                                <div class="input-group">
                                    <label>Last Name</label>
                                    <input type="text" id="editLastName" class="pill-input" value="<?php echo htmlspecialchars($uProfile['last_name'] ?? ''); ?>" required>
                                </div>
                            </div>
                            <div class="input-group">
                                <label>Email Address</label>
                                <input type="email" id="editEmail" class="pill-input" value="<?php echo htmlspecialchars($uProfile['email'] ?? ''); ?>" required>
                            </div>
                            <div class="input-group">
                                <label>Phone Number</label>
                                <input type="text" id="editPhone" class="pill-input" value="<?php echo htmlspecialchars($uProfile['phone'] ?? ''); ?>" placeholder="09123456789" required maxlength="11" pattern="\d{11}" title="Please enter exactly 11 numeric digits" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                            </div>
                            
                            <hr style="border: 0; border-top: 1px solid rgba(255,255,255,0.05); margin: 10px 0;">
                            
                            <p style="font-size: 0.8rem; color: var(--text-dim); margin-bottom: -10px;">Change Password (optional)</p>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                                <div class="input-group">
                                    <label>New Password</label>
                                    <input type="password" id="editPassword" class="pill-input" placeholder="••••••••">
                                </div>
                                <div class="input-group">
                                    <label>Confirm Password</label>
                                    <input type="password" id="editConfirmPassword" class="pill-input" placeholder="••••••••">
                                </div>
                            </div>

                            <button onclick="updateAccountInfo()" id="updateProfileBtn" class="btn-primary" style="margin-top: 16px; padding: 16px; width: 100%;">
                                Save Changes
                            </button>
                        </div>
                    </div>
                </div>

                <script>
                    function openModal(id) {
                        document.getElementById(id).style.display = 'flex';
                    }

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
                                preview.innerHTML = `<img src="${e.target.result}" style="max-width:100%; max-height:200px; border-radius: 10px; border: 1px solid var(--glass-border);">`;
                            };
                            reader.readAsDataURL(file);
                        } else {
                            preview.innerHTML = `<div style="background: rgba(255,255,255,0.05); padding: 12px; border-radius: 8px; border: 1px solid var(--glass-border); color: var(--text-white); font-size: 0.9rem;">
                                <i data-lucide="file-text" style="width:16px; margin-right:8px; vertical-align:text-bottom;"></i> ${file.name}
                            </div>`;
                            lucide.createIcons();
                        }
                    }

                    async function submitOnlinePayment() {
                        const amount = document.getElementById('ogAmount').value;
                        const fund_type = document.getElementById('ogFundType').value;
                        const payment_method = document.getElementById('ogMode').value;
                        const reference_number = document.getElementById('ogRefStr').value;
                        const service_date = document.getElementById('ogServiceDate').value;
                        const service_type = document.getElementById('ogServiceType').value;
                        const receiptFile = document.getElementById('ogReceipt').files[0];
                        
                        if(!amount || !reference_number) {
                            alert("Please fill in Amount and Reference Number.");
                            return;
                        }

                        const formData = new FormData();
                        formData.append('amount', amount);
                        formData.append('fund_type', fund_type);
                        formData.append('payment_method', payment_method);
                        formData.append('reference_number', reference_number);
                        formData.append('service_date', service_date);
                        formData.append('service_type', service_type);
                        if(receiptFile) formData.append('receipt', receiptFile);

                        try {
                            const btn = event.target;
                            btn.disabled = true;
                            btn.innerText = "Uploading...";

                            let res = await fetch('ajax_submit_online_payment.php', {
                                method: 'POST',
                                body: formData
                            });
                            let data = await res.json();
                            if(data.success) {
                                alert("Online payment submitted successfully. Staff will verify it shortly.");
                                location.reload();
                            } else {
                                alert("Error: " + data.message);
                            }
                        } catch (e) {
                            alert("Network error.");
                        }
                    }
                    async function updateAccountInfo() {
                        const payload = {
                            first_name: document.getElementById('editFirstName').value,
                            last_name: document.getElementById('editLastName').value,
                            email: document.getElementById('editEmail').value,
                            phone: document.getElementById('editPhone').value,
                            password: document.getElementById('editPassword').value,
                            confirm_password: document.getElementById('editConfirmPassword').value
                        };
                        
                        if(!payload.first_name || !payload.last_name || !payload.email || !payload.phone) {
                            alert("Please fill in all required fields.");
                            return;
                        }

                        if(payload.password && payload.password !== payload.confirm_password) {
                            alert("Passwords do not match.");
                            return;
                        }

                        try {
                            const btn = document.getElementById('updateProfileBtn');
                            btn.disabled = true;
                            btn.innerText = "Updating...";

                            let res = await fetch('ajax_update_viewer_profile.php', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify(payload)
                            });
                            let data = await res.json();
                            if(data.success) {
                                alert("Account information updated successfully.");
                                location.reload();
                            } else {
                                alert("Error: " + data.message);
                                btn.disabled = false;
                                btn.innerText = "Save Changes";
                            }
                        } catch (e) {
                            alert("Network error.");
                            document.getElementById('updateProfileBtn').disabled = false;
                        }
                    }
                </script>

                <!-- Stats Grid -->
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-bottom: 2rem;">
                    <div class="glass" style="padding: 24px; border-radius: 20px; text-align: left; border-left: 4px solid #10b981;">
                        <p style="font-size: 0.8rem; color: var(--text-dim); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px;">Total Lifetime Giving</p>
                        <h3 style="font-size: 1.8rem; font-weight: 800; color: #10b981;">₱<?php echo number_format($total_giving, 2); ?></h3>
                    </div>
                    <div class="glass" style="padding: 24px; border-radius: 20px; text-align: left; border-left: 4px solid var(--primary);">
                        <p style="font-size: 0.8rem; color: var(--text-dim); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px;">Latest Tithe</p>
                        <h3 style="font-size: 1.8rem; font-weight: 800;">₱<?php echo number_format($latest_contribution, 2); ?></h3>
                    </div>
                    <div class="glass" style="padding: 24px; border-radius: 20px; text-align: left; border-left: 4px solid #f59e0b;">
                        <p style="font-size: 0.8rem; color: var(--text-dim); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px;">Service Attendance</p>
                        <h3 style="font-size: 1.8rem; font-weight: 800; color: #f59e0b;"><?php echo $service_attendance; ?> <small style="font-size: 0.8rem; opacity: 0.6; font-weight: 400;">Services</small></h3>
                    </div>
                </div>

                <div class="table-container" style="background: transparent; padding: 0;">
                    <h3 style="margin-bottom: 1.5rem; font-size: 1.1rem; display: flex; align-items: center; gap: 8px;">
                        <i data-lucide="history" style="width: 20px; color: var(--primary);"></i> Contribution History
                    </h3>
                    <?php if (count($results) > 0): ?>
                        <table style="width: 100%; border-collapse: separate; border-spacing: 0 8px;">
                            <thead>
                                <tr style="text-align: left;">
                                    <th style="padding: 12px; color: var(--text-dim); font-size: 0.85rem;">Date</th>
                                    <th style="padding: 12px; color: var(--text-dim); font-size: 0.85rem;">Service</th>
                                    <th style="padding: 12px; color: var(--text-dim); font-size: 0.85rem;">Fund</th>
                                    <th style="padding: 12px; color: var(--text-dim); font-size: 0.85rem; text-align: right;">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($results as $row): ?>
                                    <tr class="glass" style="border-radius: 12px;">
                                        <td style="padding: 16px; border-radius: 12px 0 0 12px; font-weight: 600;">
                                            <?php echo date('M d, Y', strtotime($row['service_date'])); ?>
                                        </td>
                                        <td style="padding: 16px;">
                                            <div style="display: flex; align-items: center; gap: 8px;">
                                                <i data-lucide="calendar-check" style="width: 14px; color: var(--primary-light);"></i>
                                                <?php echo htmlspecialchars($row['service_type']); ?>
                                            </div>
                                        </td>
                                        <td style="padding: 16px;">
                                            <span style="background: rgba(16, 185, 129, 0.1); color: #10b981; padding: 4px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase;">
                                                <?php echo htmlspecialchars($row['fund_name']); ?>
                                            </span>
                                        </td>
                                        <td style="padding: 16px; border-radius: 0 12px 12px 0; text-align: right; font-weight: 800; color: #10b981;">
                                            ₱<?php echo number_format($row['amount'], 2); ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div style="text-align: center; padding: 3rem;" class="glass">
                            <i data-lucide="info" style="width: 48px; height: 48px; color: var(--text-dim); opacity: 0.3; margin-bottom: 1rem;"></i>
                            <p style="color: var(--text-dim);">No contribution records found yet. Faithfully keep serving!</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>


    </div>
</main>

<?php include 'includes/footer.php'; ?>
