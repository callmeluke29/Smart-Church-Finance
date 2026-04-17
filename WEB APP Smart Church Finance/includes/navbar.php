<header class="top-header glass">
    <div style="display: flex; align-items: center; gap: 16px;">
        <!-- Mobile Sidebar Toggle -->
        <div class="mobile-toggle" onclick="toggleSidebar()">
            <i data-lucide="menu"></i>
        </div>
        <h3 style="font-weight: 500; font-size: 1.1rem;"><?php echo $page_title; ?></h3>
    </div>
    
    <div class="nav-tools">
        <!-- Full Screen Toggle -->
        <button class="tool-btn" onclick="toggleFullScreen()" title="Full Screen">
            <i data-lucide="maximize"></i>
        </button>

        <!-- Dark Mode Toggle (Visual Only for now) -->
        <button class="tool-btn" onclick="toggleDarkMode()" title="Toggle Dark Mode">
            <i data-lucide="moon"></i>
        </button>

        <!-- Profile Dropdown -->
        <div class="dropdown" id="profileDropdown">
            <div class="user-profile" style="cursor: pointer;" onclick="toggleDropdown()">
                <div style="text-align: right; margin-right: 12px;" class="hide-mobile">
                    <p style="font-weight: 500; font-size: 0.9rem;"><?php echo $_SESSION['user_name']; ?></p>
                    <p style="color: var(--text-dim); font-size: 0.75rem; text-transform: capitalize;"><?php echo $_SESSION['role']; ?></p>
                </div>
                <img src="https://i.pravatar.cc/40?u=icctithe" alt="Avatar" class="avatar">
            </div>

            <div class="dropdown-menu">
                <a href="profile.php" class="dropdown-item">
                    <i data-lucide="user" style="width: 16px;"></i> My Profile
                </a>
                <div style="border-top: 1px solid var(--glass-border); margin: 8px 0;"></div>
                <a href="logout.php" class="dropdown-item" style="color: var(--danger);">
                    <i data-lucide="log-out" style="width: 16px;"></i> Sign Out
                </a>
            </div>

        </div>
    </div>
</header>

