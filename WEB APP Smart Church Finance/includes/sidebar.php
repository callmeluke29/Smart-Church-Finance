<?php
// Detect current page
$current_page = basename($_SERVER['PHP_SELF']);

?>


<aside class="sidebar glass">
    <div class="sidebar-logo">
        <i data-lucide="church" style="color: var(--primary);"></i>
        <span>Smart Church Finance</span>
    </div>

    <ul class="nav-links">
        <li>
            <a href="index.php" class="nav-link <?php echo ($current_page == 'index.php') ? 'active' : ''; ?>">
                <i data-lucide="layout-dashboard"></i>
                <span>Dashboard</span>
            </a>
        </li>

        <li>
            <a href="collections.php"
                class="nav-link <?php echo ($current_page == 'collections.php') ? 'active' : ''; ?>">
                <i data-lucide="hand-coins"></i>
                <span>Collections</span>
            </a>
        </li>

        <li>
            <a href="tithers.php"
                class="nav-link <?php echo ($current_page == 'tithers.php') ? 'active' : ''; ?>">
                <i data-lucide="users"></i>
                <span>Tithers Database</span>
            </a>
        </li>

        <li>
            <a href="approvals.php" class="nav-link <?php echo ($current_page == 'approvals.php') ? 'active' : ''; ?>">
                <i data-lucide="user-check"></i>
                <span>Member Approvals</span>
            </a>
        </li>





        <!-- Admin Only View -->
        <?php if ($_SESSION['role'] == 'admin'): ?>
            <div
                style="margin: 24px 16px 8px; font-size: 0.75rem; color: var(--text-dim); text-transform: uppercase; letter-spacing: 1px;">
                Admin Only</div>

            <li>
                <a href="expenses.php" class="nav-link <?php echo ($current_page == 'expenses.php') ? 'active' : ''; ?>">
                    <i data-lucide="receipt"></i>
                    <span>Expenses</span>
                </a>
            </li>

            <li>
                <a href="users.php" class="nav-link <?php echo ($current_page == 'users.php') ? 'active' : ''; ?>">
                    <i data-lucide="shield-check"></i>
                    <span>Manage Finance Staff</span>
                </a>
            </li>


            <li>
                <a href="reports.php" class="nav-link <?php echo ($current_page == 'reports.php') ? 'active' : ''; ?>">
                    <i data-lucide="bar-chart-big"></i>
                    <span>Reports</span>
                </a>
            </li>

            <li>
                <a href="settings.php" class="nav-link <?php echo ($current_page == 'settings.php') ? 'active' : ''; ?>">
                    <i data-lucide="settings"></i>
                    <span>System settings</span>
                </a>
            </li>
        <?php endif; ?>
    </ul>
</aside>