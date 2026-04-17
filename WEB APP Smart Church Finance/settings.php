<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}
$page_title = "Global System Settings";
include 'includes/header.php';
include 'includes/sidebar.php';
?>

<main class="main-content">
    <?php include 'includes/navbar.php'; ?>

    <div style="margin-bottom: 32px;">
        <h2 style="font-size: 1.8rem; font-weight: 700;">Configuration Hub</h2>
        <p style="color: var(--text-dim);">Manage your church profile and system behavior.</p>
    </div>

    <!-- Under Development Message -->
    <div class="glass" style="padding: 60px 24px; text-align: center; display: flex; flex-direction: column; align-items: center; justify-content: center; min-height: 450px; gap: 24px; border: 2px dashed var(--glass-border);">
        <div style="background: rgba(0, 100, 0, 0.05); width: 100px; height: 100px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-bottom: 12px; border: 2px dashed var(--primary);">
            <i data-lucide="construction" style="width: 48px; height: 48px; color: var(--primary);"></i>
        </div>
        
        <div style="max-width: 500px;">
            <h3 style="font-size: 1.5rem; font-weight: 700; margin-bottom: 12px; color: var(--text-white);">Module Restricted</h3>
            <p style="color: var(--text-dim); font-size: 1.1rem; line-height: 1.6;">
                The system settings are <br>
                <span style="color: var(--primary); font-weight: 600; font-size: 1.3rem;">"Not available right now"</span><br>
                <span style="opacity: 0.8;">Current In-Development</span>
            </p>
        </div>

        <div style="display: flex; gap: 12px; align-items: center; padding: 12px 24px; background: rgba(0,0,0,0.03); border-radius: 12px; color: var(--text-dim); font-size: 0.95rem; font-weight: 500; border: 1px solid var(--glass-border);">
            <i data-lucide="info" style="width: 18px; height: 18px; color: var(--primary);"></i>
            This feature is scheduled for a future update.
        </div>

        <button onclick="window.location.href='index.php'" class="btn-primary" style="width: auto; padding: 12px 32px; margin-top: 12px;">
            Return to Dashboard
        </button>
    </div>
</main>

<?php include 'includes/footer.php'; ?>