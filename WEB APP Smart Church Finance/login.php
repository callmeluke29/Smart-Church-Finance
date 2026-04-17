<?php
session_start();
require_once 'database/function.php';
require_once 'database/db.php';

$error = '';
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!empty($email) && !empty($password)) {
        $db = new Database();
        $conn = $db->connect();
        $log_file = __DIR__ . '/debug.log';
        $db_info = "DB: " . ($_ENV['DB_NAME'] ?? 'default') . " | Host: " . ($_ENV['DB_HOST'] ?? 'localhost') . " | Path: " . __DIR__;
        file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Login attempt for: $email ($db_info)\n", FILE_APPEND);


        
        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            if ($user['status'] === 'pending') {
                $error = "Your account is currently pending approval by the finance staff.";
                file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Login rejected: Pending approval\n", FILE_APPEND);
            } elseif ($user['status'] === 'duplicate') {
                $error = "You already have an account. Please contact the admin or staff.";
                file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Login rejected: Duplicate account\n", FILE_APPEND);
            } elseif ($user['status'] === 'inactive') {
                $error = "Your account has been deactivated. Please contact support.";
                file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Login rejected: Inactive account\n", FILE_APPEND);
            } else {
                file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Password verified successfully\n", FILE_APPEND);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
                
                // Automatic Redirection
                if ($user['role'] === 'member') {
                    header("Location: viewer.php");
                } else {
                    header("Location: index.php");
                }
                exit;
            }
        } else {
            file_put_contents($log_file, date('[Y-m-d H:i:s] ') . "Login verification failed\n", FILE_APPEND);
            $error = "Invalid email or password.";
        }
    } else {
        $error = "Please fill in all fields.";
    }
}


$page_title = "Login";
$no_sidebar = true;
include 'includes/header.php';
?>

<div style="position: fixed; top: 20px; right: 20px; z-index: 1000;">
    <button class="tool-btn" onclick="toggleDarkMode()" title="Toggle Dark Mode" style="background: var(--glass-bg); border: 1px solid var(--glass-border); padding: 10px; border-radius: 12px; cursor: pointer;">
        <i data-lucide="moon"></i>
    </button>
</div>

<main class="auth-wrapper">
    <div class="auth-card glass">
        <div style="margin-bottom: 2rem;">
            <div style="text-align: left; margin-bottom: 1rem;">
                <i data-lucide="church" style="width: 48px; height: 48px; color: var(--primary); margin-bottom: 1rem;"></i>
            </div>
            <h1>Smart Church Finance</h1>
            <p>Enter your credentials to access the system</p>
        </div>

        <?php if ($error): ?>
            <div style="background: rgba(239, 68, 68, 0.1); color: #f87171; padding: 12px; border-radius: 8px; border: 1px solid rgba(239, 68, 68, 0.2); margin-bottom: 1.5rem; font-size: 0.9rem;">
                <i data-lucide="alert-circle" style="width: 16px; height: 16px; display: inline-block; vertical-align: middle; margin-right: 8px;"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form action="login.php" method="POST">
            <div class="form-group">
                <label>Email Address</label>
                <div style="position: relative;">
                    <i data-lucide="mail"
                        style="position: absolute; left: 16px; top: 13px; width: 18px; color: var(--text-dim);"></i>
                    <input type="email" name="email" class="input-glass" style="padding-left: 48px;" placeholder="admin@church.com"
                        required>
                </div>
            </div>

            <div class="form-group">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                    <label style="margin-bottom: 0;">Password</label>
                    <a href="#"
                        style="font-size: 0.75rem; color: var(--primary-light); text-decoration: none;">Forgot?</a>
                </div>
                <div style="position: relative;">
                    <i data-lucide="lock"
                        style="position: absolute; left: 16px; top: 13px; width: 18px; color: var(--text-dim);"></i>
                    <input type="password" name="password" class="input-glass" style="padding-left: 48px;" placeholder="••••••••"
                        required>
                    <button type="button" class="tool-btn" onclick="togglePassword(this)" style="position: absolute; right: 8px; top: 4px; padding: 12px; background: transparent; border: none;">
                        <i data-lucide="eye" style="width: 18px; color: var(--text-dim);"></i>
                    </button>
                </div>
            </div>

            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 2rem;">
                <input type="checkbox" id="remember" style="accent-color: var(--primary);">
                <label for="remember" style="font-size: 0.85rem; color: var(--text-dim);">Keep me logged in</label>
            </div>

            <button type="submit" class="btn-primary">Sign In</button>
        </form>

        <p style="margin-top: 2rem; font-size: 0.85rem; color: var(--text-dim);">
            New member? <a href="signup.php" style="color: var(--primary-light); text-decoration: none; font-weight: 600;">Create an account</a>
        </p>
    </div>
</main>

<?php include 'includes/footer.php'; ?>