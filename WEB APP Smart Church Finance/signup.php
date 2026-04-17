<?php
session_start();
require_once 'database/function.php';
require_once 'database/db.php';

$error = '';
$success = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $network = $_POST['network'] ?? '';
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($first_name) || empty($last_name) || empty($network) || empty($email) || empty($phone) || empty($password)) {
        $error = "All fields are required.";
    } elseif (!preg_match('/^[0-9]{11}$/', $phone)) {
        $error = "Phone number must be exactly 11 numeric digits (e.g. 09123456789).";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        $db = new Database();
        $conn = $db->connect();

        // Check if email or phone already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? OR phone = ? LIMIT 1");
        $stmt->execute([$email, $phone]);
        $existing = $stmt->fetch();
        if ($existing) {
            $error = "Email address or Phone number is already registered.";
        } else {
            // Create member account
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $insert = $conn->prepare("INSERT INTO users (first_name, last_name, network, email, phone, password, role, status) VALUES (?, ?, ?, ?, ?, ?, 'member', 'pending')");
            if ($insert->execute([$first_name, $last_name, $network, $email, $phone, $hashed_password])) {
                $success = "Registration successful! Your account is pending approval by the finance staff.";
            } else {
                $error = "Registration failed. Please try again.";
            }
        }
    }
}

$page_title = "Member Sign Up";
$no_sidebar = true;
include 'includes/header.php';
?>

<main class="auth-wrapper">
    <div class="auth-card glass" style="max-width: 500px;">
        <div style="margin-bottom: 2rem;">
            <div style="text-align: left; margin-bottom: 1rem;">
                <i data-lucide="user-plus" style="width: 48px; height: 48px; color: var(--primary); margin-bottom: 1rem;"></i>
            </div>
            <h1>Blessed to Be a Blessing.</h1>
            <p>Create your tither account to view your contributions</p>
        </div>

        <?php if ($error): ?>
            <div style="background: rgba(239, 68, 68, 0.1); color: #f87171; padding: 12px; border-radius: 8px; border: 1px solid rgba(239, 68, 68, 0.2); margin-bottom: 1.5rem; font-size: 0.9rem;">
                <i data-lucide="alert-circle" style="width: 16px; height: 16px; display: inline-block; vertical-align: middle; margin-right: 8px;"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div style="background: rgba(16, 185, 129, 0.1); color: #34d399; padding: 12px; border-radius: 8px; border: 1px solid rgba(16, 185, 129, 0.2); margin-bottom: 1.5rem; font-size: 0.9rem;">
                <i data-lucide="check-circle" style="width: 16px; height: 16px; display: inline-block; vertical-align: middle; margin-right: 8px;"></i>
                <?php echo $success; ?>
                <div style="margin-top: 10px;">
                    <a href="login.php" class="btn-primary" style="padding: 8px 16px; display: inline-block; text-decoration: none; font-size: 0.85rem;">Back to Login</a>
                </div>
            </div>
        <?php else: ?>
            <form action="signup.php" method="POST">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label>First Name</label>
                        <input type="text" name="first_name" class="input-glass" placeholder="John" required value="<?php echo htmlspecialchars($first_name ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>Last Name</label>
                        <input type="text" name="last_name" class="input-glass" placeholder="Doe" required value="<?php echo htmlspecialchars($last_name ?? ''); ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label>Network Category</label>
                    <select name="network" class="input-glass" style="width: 100%; appearance: none; cursor: pointer;" required>
                        <option value="" disabled selected>Select your network</option>
                        <option value="Children">Children</option>
                        <option value="KKB">KKB</option>
                        <option value="YAN">YAN (Young Adults)</option>
                        <option value="Men">Men's Network</option>
                        <option value="Women">Women's Network</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Email Address</label>
                    <div style="position: relative;">
                        <i data-lucide="mail" style="position: absolute; left: 16px; top: 13px; width: 18px; color: var(--text-dim);"></i>
                        <input type="email" name="email" class="input-glass" style="padding-left: 48px;" placeholder="john.doe@example.com" required value="<?php echo htmlspecialchars($email ?? ''); ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label>Phone Number (11 Digits)</label>
                    <div style="position: relative;">
                        <i data-lucide="phone" style="position: absolute; left: 16px; top: 13px; width: 18px; color: var(--text-dim);"></i>
                        <input type="text" name="phone" class="input-glass" style="padding-left: 48px;" placeholder="09123456789" required maxlength="11" pattern="\d{11}" title="Please enter exactly 11 digits" value="<?php echo htmlspecialchars($phone ?? ''); ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <div style="position: relative;">
                        <i data-lucide="lock" style="position: absolute; left: 16px; top: 13px; width: 18px; color: var(--text-dim);"></i>
                        <input type="password" name="password" class="input-glass" style="padding-left: 48px;" placeholder="••••••••" required>
                        <button type="button" class="tool-btn" onclick="togglePassword(this)" style="position: absolute; right: 8px; top: 4px; padding: 12px; background: transparent; border: none;">
                            <i data-lucide="eye" style="width: 18px; color: var(--text-dim);"></i>
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label>Confirm Password</label>
                    <div style="position: relative;">
                        <i data-lucide="lock-keyhole" style="position: absolute; left: 16px; top: 13px; width: 18px; color: var(--text-dim);"></i>
                        <input type="password" name="confirm_password" class="input-glass" style="padding-left: 48px;" placeholder="••••••••" required>
                        <button type="button" class="tool-btn" onclick="togglePassword(this)" style="position: absolute; right: 8px; top: 4px; padding: 12px; background: transparent; border: none;">
                            <i data-lucide="eye" style="width: 18px; color: var(--text-dim);"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-primary" style="margin-top: 1rem;">Register Account</button>
            </form>
        <?php endif; ?>

        <p style="margin-top: 2rem; font-size: 0.85rem; color: var(--text-dim);">
            Already have an account? <a href="login.php" style="color: var(--primary-light); text-decoration: none; font-weight: 600;">Sign in here</a>
        </p>
    </div>
</main>

<?php include 'includes/footer.php'; ?>
