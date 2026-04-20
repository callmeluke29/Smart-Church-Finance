<?php
session_start();
require_once 'database/function.php';
require_once 'database/db.php';

// Authentication Check
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Authorization Check (Only Admin/Staff for Dashboard)
if ($_SESSION['role'] === 'member') {
    header("Location: viewer.php");
    exit;
}

$db = new Database();
$conn = $db->connect();

$page_title = "Dashboard";
include 'includes/header.php';
include 'includes/sidebar.php';
?>


<!-- Dashboard Content -->
<main class="main-content">
    <?php include 'includes/navbar.php'; ?>

    <!-- [NEW] Dynamic Draft Recall Widget -->
    <div id="draftRecallContainer" style="margin-bottom: 32px; display: none; animation: slideIn 0.5s ease-out;">
        <div class="glass glow"
            style="border-left: 4px solid var(--primary); padding: 24px; display: flex; justify-content: space-between; align-items: center; background: linear-gradient(135deg, rgba(16, 185, 129, 0.1), rgba(0,0,0,0.2));">
            <div style="display: flex; align-items: center; gap: 20px;">
                <div
                    style="background: var(--primary); padding: 12px; border-radius: 50%; box-shadow: 0 0 20px rgba(16, 185, 129, 0.4);">
                    <i data-lucide="sparkles" style="color: white; width: 24px; height: 24px;"></i>
                </div>
                <div>
                    <h3 style="font-size: 1.2rem; font-weight: 800; color: var(--text-white); margin-bottom: 4px;">
                        Unfinished Collection Found</h3>
                    <p id="draftDetails" style="color: var(--text-dim); font-size: 0.9rem;">Service: - | Date: -</p>
                </div>
            </div>
            <div style="display: flex; gap: 12px;">
                <button onclick="clearDraftAndRefresh()" class="tool-btn"
                    style="background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); color: #f87171; padding: 10px 20px;">
                    Discard Draft
                </button>
                <a href="collections.php?resume=1" class="btn-pill-green"
                    style="text-decoration: none; padding: 10px 25px; height: auto;">
                    <i data-lucide="play-circle"></i> Resume Session
                </a>
            </div>
        </div>
    </div>

    <!-- Welcome Section -->
    <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 40px;">
        <div>
            <h1
                style="font-size: 2.4rem; font-weight: 800; letter-spacing: -1.5px; color: var(--text-white); margin-bottom: 8px;">
                Blessed Day, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Finance Team'); ?>!
            </h1>
            <p style="color: var(--text-dim); font-size: 1.1rem; display: flex; align-items: center; gap: 8px;">
                <i data-lucide="calendar" style="width: 18px; color: var(--primary);"></i>
                It's <?php echo date('F j, Y - l'); ?>
            </p>
        </div>
        <div
            style="text-align: right; background: rgba(255,255,255,0.03); padding: 12px 20px; border-radius: 16px; border: 1px solid var(--glass-border);">
            <div
                style="font-size: 0.75rem; color: var(--text-dim); text-transform: uppercase; font-weight: 700; letter-spacing: 1px;">
                Current Status</div>
            <div style="display: flex; align-items: center; gap: 8px; color: var(--success); font-weight: 700;">
                <span
                    style="width: 8px; height: 8px; background: var(--success); border-radius: 50%; box-shadow: 0 0 10px var(--success); display: inline-block;"></span>
                Live Hub Sync
            </div>
        </div>
    </div>

    <!-- Quick Stats Grid -->
    <?php
    // Fetch real stats from the database
    try {
        // Today's total (tithes + offering for today's active sessions)
        $today_stmt = $conn->prepare("SELECT COALESCE(SUM(total_tithes + total_offering + total_online_tithes + total_online_offering), 0) as total FROM collection_sessions WHERE service_date = CURRENT_DATE AND status = 'active'");
        $today_stmt->execute();
        $today_total = $today_stmt->fetch(PDO::FETCH_ASSOC)['total'];

        // Active tithers (unique contributors across physical and online)
        $contributors_stmt = $conn->query("SELECT COUNT(DISTINCT member_id) as total FROM (SELECT member_id FROM collection_entries UNION SELECT member_id FROM online_payments WHERE status = 'processed') as unified");
        $total_contributors = $contributors_stmt->fetch(PDO::FETCH_ASSOC)['total'];

        // Total registered church members
        $members_stmt = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'member'");
        $total_members = $members_stmt->fetch(PDO::FETCH_ASSOC)['total'];

        // Total active sessions
        $sessions_stmt = $conn->query("SELECT COUNT(*) as total FROM collection_sessions WHERE status = 'active'");
        $sessions_recorded = $sessions_stmt->fetch(PDO::FETCH_ASSOC)['total'];

        $stats = [
            'today_total' => $today_total,
            'total_contributors' => $total_contributors,
            'total_members' => $total_members,
            'sessions_recorded' => $sessions_recorded
        ];
    } catch (PDOException $e) {
        $stats = ['today_total' => 0, 'total_contributors' => 0, 'total_members' => 0, 'sessions_recorded' => 0];
    }
    ?>
    <section class="grid-stats">
        <?php if($_SESSION['role'] == 'admin'): ?>
        <div class="stat-card glass glow">
            <div
                style="display: flex; justify-content: space-between; align-items: flex-start; position: relative; z-index: 2;">
                <div>
                    <p class="label">Today's Seed</p>
                    <h3>₱<?php echo number_format($stats['today_total'], 2); ?></h3>
                </div>
                <div
                    style="background: linear-gradient(135deg, rgba(16, 185, 129, 0.2), rgba(5, 150, 105, 0.4)); padding: 12px; border-radius: 16px;">
                    <i data-lucide="trending-up" style="color: #4ade80; width: 28px; height: 28px;"></i>
                </div>
            </div>
            <p style="font-size: 0.75rem; color: var(--success); margin-top: 16px; font-weight: 600;">Real-time service
                total</p>
        </div>
        <?php endif; ?>

        <div class="stat-card glass glow">
            <div
                style="display: flex; justify-content: space-between; align-items: flex-start; position: relative; z-index: 2;">
                <div>
                    <p class="label">Active Tithers</p>
                    <h3><?php echo number_format($stats['total_contributors']); ?></h3>
                </div>
                <div
                    style="background: linear-gradient(135deg, rgba(59, 130, 246, 0.2), rgba(37, 99, 235, 0.4)); padding: 12px; border-radius: 16px;">
                    <i data-lucide="users" style="color: #60a5fa; width: 28px; height: 28px;"></i>
                </div>
            </div>
            <p style="font-size: 0.75rem; color: var(--text-dim); margin-top: 16px; font-weight: 600;">Unique
                contributors recorded</p>
        </div>

        <div class="stat-card glass glow">
            <div
                style="display: flex; justify-content: space-between; align-items: flex-start; position: relative; z-index: 2;">
                <div>
                    <p class="label">Total Tithers</p>
                    <h3><?php echo number_format($stats['total_members']); ?></h3>
                </div>
                <div
                    style="background: linear-gradient(135deg, rgba(167, 139, 250, 0.2), rgba(139, 92, 246, 0.4)); padding: 12px; border-radius: 16px;">
                    <i data-lucide="database" style="color: #a78bfa; width: 28px; height: 28px;"></i>
                </div>
            </div>
            <p style="font-size: 0.75rem; color: var(--text-dim); margin-top: 16px; font-weight: 600;">Database
                population</p>
        </div>

        <div class="stat-card glass glow">
            <div
                style="display: flex; justify-content: space-between; align-items: flex-start; position: relative; z-index: 2;">
                <div>
                    <p class="label">Total Sessions</p>
                    <h3><?php echo number_format($stats['sessions_recorded']); ?></h3>
                </div>
                <div
                    style="background: linear-gradient(135deg, rgba(245, 158, 11, 0.2), rgba(217, 119, 6, 0.4)); padding: 12px; border-radius: 16px;">
                    <i data-lucide="history" style="color: #fbbf24; width: 28px; height: 28px;"></i>
                </div>
            </div>
            <p style="font-size: 0.75rem; color: var(--text-dim); margin-top: 16px; font-weight: 600;">Service
                collections logged</p>
        </div>
    </section>

    <section>
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
            <h3 style="font-size: 1.4rem; font-weight: 800; color: var(--text-white);">Recent Service Sessions</h3>
            <div style="display: flex; gap: 10px; align-items: center;">
                <button onclick="window.print()" class="btn-pill-green outline" style="height: 38px; padding: 0 16px; font-size: 0.8rem; background: rgba(255,255,255,0.05); border: 1px solid var(--text-white);">
                    <i data-lucide="printer" style="width: 14px;"></i> Print
                </button>
                <button onclick="exportTableToCSV('recent_sessions.csv', 'latestSessionsTable')" class="btn-pill-green outline" style="height: 38px; padding: 0 16px; font-size: 0.8rem; background: rgba(255,255,255,0.05); border: 1px solid var(--text-white);">
                    <i data-lucide="download" style="width: 14px;"></i> Export
                </button>
                <a href="contributions.php" class="tool-btn"
                    style="text-decoration: none; font-size: 0.85rem; background: rgba(255,255,255,0.05); padding: 8px 16px; border-radius: 12px; border: 1px solid var(--glass-border); height: 38px; display: flex; align-items: center;">
                    Full History <i data-lucide="external-link" style="width: 14px; margin-left: 6px;"></i>
                </a>
            </div>
        </div>

        <?php
        $session_query = "
            SELECT 
                cs.id,
                cs.service_type,
                cs.service_date,
                cs.total_tithes,
                cs.total_offering,
                cs.total_online_tithes,
                cs.total_online_offering,
                (cs.total_tithes + cs.total_offering + cs.total_online_tithes + cs.total_online_offering) as grand_total,
                CONCAT(u.first_name, ' ', u.last_name) as recorder_name
            FROM collection_sessions cs
            LEFT JOIN users u ON cs.recorded_by = u.id
            WHERE cs.status = 'active'
            ORDER BY cs.service_date DESC, cs.id DESC
            LIMIT 10
        ";
        try {
            $sessions = $conn->query($session_query)->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $sessions = [];
        }
        ?>

        <table class="glass-table" id="latestSessionsTable" style="margin-top: 0;">
            <thead>
                <tr>
                    <th style="width: 220px;">Service Type</th>
                    <th>Session Date</th>
                    <th style="text-align: right;">Tithes</th>
                    <th style="text-align: right;">Offering</th>
                    <th style="text-align: right;">Grand Total</th>
                    <th style="text-align: right;">Recorded By</th>
                    <th style="text-align: center; width: 80px;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($sessions)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 60px; color: var(--text-dim);">No service
                            sessions found. Start a new session to begin.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($sessions as $row):
                        // Map service type to badge styles
                        $service_type = $row['service_type'];
                        $badge_class = 'badge-network';
                        if ($service_type == 'First Service')
                            $badge_class .= ' badge-children'; // Using green for 1st
                        if ($service_type == 'Second Service')
                            $badge_class .= ' badge-kkb'; // Using blue for 2nd
                        if ($service_type == 'Third Service')
                            $badge_class .= ' badge-yan'; // Using purple for 3rd
                        if ($service_type == 'Empowerment')
                            $badge_class .= ' badge-men'; // Using gold for Empowerment
                        ?>
                        <tr>
                            <td>
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    <div
                                        style="width: 10px; height: 10px; border-radius: 50%; background: var(--primary); box-shadow: 0 0 10px var(--primary);">
                                    </div>
                                    <span class="<?php echo $badge_class; ?>" style="min-width: 120px; text-align: center;">
                                        <?php echo htmlspecialchars($service_type); ?>
                                    </span>
                                </div>
                            </td>
                            <td style="font-weight: 600;"><?php echo date('M j, Y', strtotime($row['service_date'])); ?></td>
                            <td style="text-align: right;">
                                <div style="font-weight: 700; color: var(--text-white);">₱<?php echo number_format($row['total_tithes'] + $row['total_online_tithes'], 2); ?></div>
                                <div style="font-size: 0.7rem; color: var(--text-dim); margin-top: 2px;">
                                    Cash: ₱<?php echo number_format($row['total_tithes'], 2); ?> | Online: ₱<?php echo number_format($row['total_online_tithes'], 2); ?>
                                </div>
                            </td>
                            <td style="text-align: right;">
                                <div style="font-weight: 700; color: var(--text-white);">₱<?php echo number_format($row['total_offering'] + $row['total_online_offering'], 2); ?></div>
                                <div style="font-size: 0.7rem; color: var(--text-dim); margin-top: 2px;">
                                    Cash: ₱<?php echo number_format($row['total_offering'], 2); ?> | Online: ₱<?php echo number_format($row['total_online_offering'], 2); ?>
                                </div>
                            </td>
                            <td style="text-align: right; font-weight: 800; color: var(--primary); font-size: 1rem;">
                                ₱<?php echo number_format($row['grand_total'], 2); ?>
                            </td>
                            <td style="text-align: right;">
                                <span
                                    style="font-size: 0.85rem; color: var(--text-white);"><?php echo htmlspecialchars($row['recorder_name'] ?? 'System'); ?></span><br>
                                <span style="font-size: 0.7rem; color: rgba(255,255,255,0.2);">Finance Team</span>
                            </td>
                            <td style="text-align: center;">
                                <button onclick="viewSession(<?php echo $row['id']; ?>)" class="tool-btn" title="View Details"
                                    style="padding: 6px 10px;">
                                    <i data-lucide="eye" style="width: 16px; height: 16px;"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </section>
</main>

<!-- Session Viewer Modal -->
<div class="modal-overlay" id="sessionViewerModal">
    <div class="modal-content glass"
        style="max-width: 800px; border: 1px solid var(--primary); max-height: 90vh; overflow-y: auto;">
        <div class="modal-header"
            style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 24px;">
            <div>
                <h3 id="viewerServiceTitle" style="color: var(--primary); font-size: 1.5rem; font-weight: 800;">Service
                    Details</h3>
                <p id="viewerDateTitle" style="color: var(--text-dim); font-size: 0.9rem; margin-top: 4px;"></p>
            </div>
            <div style="display: flex; gap: 8px;">
                <button onclick="window.print()" class="btn-pill-green outline" style="padding: 6px 12px; font-size: 0.8rem; background: rgba(255,255,255,0.05); border: 1px solid var(--text-white);">
                    <i data-lucide="printer" style="width: 14px;"></i> Print
                </button>
                <button onclick="exportTableToCSV('session_export.csv', 'viewerTitherTable')" class="btn-pill-green outline" style="padding: 6px 12px; font-size: 0.8rem; background: rgba(255,255,255,0.05); border: 1px solid var(--text-white);">
                    <i data-lucide="download" style="width: 14px;"></i> Export
                </button>
                <button class="modal-close" style="margin-left: 12px; height: 32px;"
                    onclick="document.getElementById('sessionViewerModal').classList.remove('active')">
                    <i data-lucide="x"></i>
                </button>
            </div>
        </div>
        <div class="modal-body">
            <!-- Accountability Row -->
            <div style="display: flex; gap: 16px; margin-bottom: 24px;">
                <div
                    style="flex: 1; background: rgba(255,255,255,0.03); padding: 14px 18px; border-radius: 14px; border: 1px solid var(--glass-border);">
                    <div
                        style="font-size: 0.7rem; color: var(--text-dim); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 4px;">
                        Encoded by</div>
                    <div id="viewerRecordedBy" style="font-weight: 700; color: var(--text-white);">—</div>
                </div>
                <div
                    style="flex: 1; background: rgba(255,255,255,0.03); padding: 14px 18px; border-radius: 14px; border: 1px solid var(--glass-border);">
                    <div
                        style="font-size: 0.7rem; color: var(--text-dim); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 4px;">
                        Counter Checked by</div>
                    <div id="viewerCounterCheck" style="font-weight: 700; color: var(--text-white);">—</div>
                </div>
            </div>

            <!-- Two Column Layout -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">
                <!-- Tither List -->
                <div>
                    <h4
                        style="font-size: 0.85rem; text-transform: uppercase; letter-spacing: 1px; color: var(--text-dim); margin-bottom: 12px;">
                        Tither Records</h4>
                    <table class="glass-table" id="viewerTitherTable" style="margin: 0;">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Network</th>
                                <th>Type</th>
                                <th style="text-align: right;">Amount</th>
                            </tr>
                        </thead>
                        <tbody id="viewerTitherBody">
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="2" style="font-weight: 700; text-align: right;">Tithes Total</td>
                                <td id="viewerTithesTotal"
                                    style="text-align: right; font-weight: 800; color: var(--primary);">₱0</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- Summary -->
                <div>
                    <h4
                        style="font-size: 0.85rem; text-transform: uppercase; letter-spacing: 1px; color: var(--text-dim); margin-bottom: 12px;">
                        Financial Summary</h4>
                    <div
                        style="background: rgba(16, 185, 129, 0.05); border: 1px solid rgba(16, 185, 129, 0.15); border-radius: 16px; padding: 20px;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 12px;">
                            <span style="color: var(--text-dim);">Total Tithes</span>
                            <span id="viewerSumTithes" style="font-weight: 700;">₱0</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 12px;">
                            <span style="color: var(--text-dim);">Special Offering</span>
                            <span id="viewerSumOffering" style="font-weight: 700;">₱0</span>
                        </div>
                        <div
                            style="border-top: 1px solid var(--glass-border); padding-top: 12px; display: flex; justify-content: space-between;">
                            <span style="font-weight: 800; color: var(--primary);">Grand Total</span>
                            <span id="viewerGrandTotal"
                                style="font-weight: 800; color: var(--primary); font-size: 1.3rem;">₱0</span>
                        </div>
                    </div>

                    <!-- Denomination Breakdown -->
                    <h4
                        style="font-size: 0.85rem; text-transform: uppercase; letter-spacing: 1px; color: var(--text-dim); margin: 20px 0 12px;">
                        Denomination Breakdown</h4>
                    <div id="viewerDenomContainer"
                        style="background: rgba(255,255,255,0.02); border-radius: 12px; padding: 12px; border: 1px solid var(--glass-border);">
                        <p style="color: var(--text-dim); font-size: 0.85rem; text-align: center;">No denomination data
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Force Redraw for Alignment Sync -->
<script>
    $(document).ready(function () {
        // [NEW] Draft Detection Logic
        const draft = localStorage.getItem('collection_draft');
        if (draft) {
            const state = JSON.parse(draft);
            if (state.tokes && state.tokes.length > 0) {
                document.getElementById('draftRecallContainer').style.display = 'block';
                document.getElementById('draftDetails').innerText =
                    `Service: ${state.service || 'Unknown'} | Date: ${state.date || 'Pending'} | Entries: ${state.tokes.length}`;
            }
        }

        setTimeout(function () {
            var table = $('#latestOrdersTable').DataTable();
            if (table) table.columns.adjust().draw();
        }, 500);
    });

    function clearDraftAndRefresh() {
        if (confirm("Are you sure you want to discard this unfinished session? This cannot be undone.")) {
            localStorage.removeItem('collection_draft');
            document.getElementById('draftRecallContainer').style.display = 'none';
        }
    }
    
    function exportTableToCSV(filename, tableId) {
        var csv = [];
        var rows = document.querySelectorAll("#" + tableId + " tr");
        
        for (var i = 0; i < rows.length; i++) {
            var row = [], cols = rows[i].querySelectorAll("td, th");
            for (var j = 0; j < cols.length; j++) 
                row.push('"' + cols[j].innerText.replace(/"/g, '""') + '"');
            csv.push(row.join(","));        
        }

        var csvFile = new Blob([csv.join("\n")], {type: "text/csv"});
        var downloadLink = document.createElement("a");
        downloadLink.download = filename;
        downloadLink.href = window.URL.createObjectURL(csvFile);
        downloadLink.style.display = "none";
        document.body.appendChild(downloadLink);
        downloadLink.click();
    }
    // Session Viewer
    function viewSession(id) {
        fetch('get_session.php?id=' + id)
            .then(res => res.json())
            .then(data => {
                if (!data.success) return alert(data.message);
                const s = data.session;
                const entries = data.entries;

                // Header
                document.getElementById('viewerServiceTitle').innerText = s.service_type;
                const dateObj = new Date(s.service_date);
                document.getElementById('viewerDateTitle').innerText = dateObj.toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' });

                // Accountability
                document.getElementById('viewerRecordedBy').innerText = s.recorded_by_name || 'System';
                document.getElementById('viewerCounterCheck').innerText = s.counter_checked_by_name || 'Not verified';

                // Tither table
                const tbody = document.getElementById('viewerTitherBody');
                tbody.innerHTML = '';
                entries.forEach(e => {
                    let typeBadge = e.payment_type === 'Cash' 
                        ? `<span style="color: var(--text-dim); font-size: 0.85rem;"><i data-lucide="banknote" style="width: 14px; vertical-align: bottom;"></i> Cash</span>`
                        : `<span style="color: #3b82f6; font-size: 0.85rem; font-weight: 600;"><i data-lucide="smartphone" style="width: 14px; vertical-align: bottom;"></i> ${e.payment_type}</span>`;
                        
                    tbody.innerHTML += `<tr>
                        <td style="font-weight: 600; ${e.payment_type !== 'Cash' ? 'color:#3b82f6;' : ''}">${e.last_name}, ${e.first_name}</td>
                        <td><span style="background: rgba(255,255,255,0.05); padding: 3px 10px; border-radius: 8px; font-size: 0.8rem;">${e.network}</span></td>
                        <td>${typeBadge}</td>
                        <td style="text-align: right; font-weight: 700; ${e.payment_type !== 'Cash' ? 'color:#3b82f6;' : 'color: var(--primary);'}">₱${parseFloat(e.amount).toLocaleString()}</td>
                    </tr>`;
                });

                // Totals
                const tithes = (parseFloat(s.total_tithes) || 0) + (parseFloat(s.total_online_tithes) || 0);
                const offering = (parseFloat(s.total_offering) || 0) + (parseFloat(s.total_online_offering) || 0);
                document.getElementById('viewerTithesTotal').innerText = '₱' + tithes.toLocaleString();
                document.getElementById('viewerSumTithes').innerText = '₱' + tithes.toLocaleString();
                document.getElementById('viewerSumOffering').innerText = '₱' + offering.toLocaleString();
                document.getElementById('viewerGrandTotal').innerText = '₱' + (tithes + offering).toLocaleString();

                // Denominations
                const denomContainer = document.getElementById('viewerDenomContainer');
                if (s.denominations_json) {
                    try {
                        const denoms = JSON.parse(s.denominations_json);
                        let html = '';
                        
                        // Handle new split structure
                        if (denoms.tithes || denoms.offering) {
                            // --- Tithes Section ---
                            html += `<div style="font-size: 0.7rem; color: var(--primary); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; opacity: 0.8;">Tithes Breakdown</div>`;
                            html += '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 6px; margin-bottom: 16px;">';
                            let hasTithes = false;
                            if (denoms.tithes) {
                                for (const [val, qty] of Object.entries(denoms.tithes)) {
                                    if (qty > 0) {
                                        hasTithes = true;
                                        html += `<div style="display: flex; justify-content: space-between; padding: 6px 10px; background: rgba(255,255,255,0.03); border-radius: 8px;">
                                            <span style="color: var(--text-dim); font-size: 0.85rem;">₱${parseInt(val).toLocaleString()}</span>
                                            <span style="font-weight: 700; font-size: 0.85rem;">×${qty}</span>
                                        </div>`;
                                    }
                                }
                            }
                            if (!hasTithes) html += `<div style="grid-column: span 2; color: var(--text-dim); font-size: 0.85rem; text-align: center; padding: 10px;">— No Tithe Cash Counted —</div>`;
                            html += '</div>';

                            // --- Offering Section ---
                            html += `<div style="font-size: 0.7rem; color: #3b82f6; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; opacity: 0.8;">Offering Breakdown</div>`;
                            html += '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 6px;">';
                            let hasOffering = false;
                            if (denoms.offering) {
                                for (const [val, qty] of Object.entries(denoms.offering)) {
                                    if (qty > 0) {
                                        hasOffering = true;
                                        html += `<div style="display: flex; justify-content: space-between; padding: 6px 10px; background: rgba(255,255,255,0.03); border-radius: 8px;">
                                            <span style="color: var(--text-dim); font-size: 0.85rem;">₱${parseInt(val).toLocaleString()}</span>
                                            <span style="font-weight: 700; font-size: 0.85rem;">×${qty}</span>
                                        </div>`;
                                    }
                                }
                            }
                            if (!hasOffering) html += `<div style="grid-column: span 2; color: var(--text-dim); font-size: 0.85rem; text-align: center; padding: 10px;">— No Offering Cash Counted —</div>`;
                            html += '</div>';
                            
                        } else {
                            // Backward compatibility for old simple structure
                            html = '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 6px;">';
                            for (const [val, qty] of Object.entries(denoms)) {
                                if (qty > 0) {
                                    html += `<div style="display: flex; justify-content: space-between; padding: 6px 10px; background: rgba(255,255,255,0.03); border-radius: 8px;">
                                        <span style="color: var(--text-dim); font-size: 0.85rem;">₱${parseInt(val).toLocaleString()}</span>
                                        <span style="font-weight: 700; font-size: 0.85rem;">×${qty}</span>
                                    </div>`;
                                }
                            }
                            html += '</div>';
                        }
                        denomContainer.innerHTML = html;
                    } catch (e) {
                        denomContainer.innerHTML = '<p style="color: var(--text-dim); font-size: 0.85rem; text-align: center;">No denomination data</p>';
                    }
                } else {
                    denomContainer.innerHTML = '<p style="color: var(--text-dim); font-size: 0.85rem; text-align: center;">No denomination data</p>';
                }

                // Show modal
                document.getElementById('sessionViewerModal').classList.add('active');
                lucide.createIcons();
            })
            .catch(err => {
                console.error(err);
                alert('Failed to load session details.');
            });
    }
</script>


<?php include 'includes/footer.php'; ?>

<style>
/* Print Styles for Dashboard and Session Viewer */
@media print {
    body * { visibility: hidden; }
    .main-content, .main-content *, .modal-overlay.active .modal-content, .modal-overlay.active .modal-content * { visibility: visible; }
    
    .main-content, .modal-overlay.active .modal-content {
        position: absolute; left: 0; top: 0; width: 100%; margin: 0; padding: 0; border: none !important; box-shadow: none !important; background: white !important;
    }
    
    /* Hide non-report elements */
    .sidebar, .navbar, .btn-pill-green, button, .modal-close, .tool-btn, .modal-header button, .quick-actions, .stat-grid, #growthChart { 
        display: none !important; 
    }
    
    table { border-collapse: collapse; width: 100%; border: 1px solid black !important; }
    table, th, td { border: 1px solid black !important; border-radius: 0 !important; }
    th, td { padding: 8px; text-align: left; color: black !important; background: transparent !important; }
    h1, h3, h4, p, span { color: black !important; }
    .glass-table span, .badge-network { background: none !important; color: black !important; padding: 0; border: none; }
}
</style>