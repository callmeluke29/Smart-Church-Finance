<?php
session_start();
require_once 'database/function.php';
require_once 'database/db.php';
$db = new Database();
$conn = $db->connect();

// Auto-Purge Archived Sessions (Older than 30 days)
$conn->exec("DELETE FROM collection_sessions WHERE status = 'archived' AND archived_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");

// Fetch all collection sessions (Active only for main lists)
$sessions_query = "
    SELECT 
        cs.*,
        CONCAT(u1.first_name, ' ', u1.last_name) AS recorded_by_name
    FROM collection_sessions cs
    LEFT JOIN users u1 ON cs.recorded_by = u1.id
    WHERE cs.status = 'active'
    ORDER BY cs.service_date DESC, cs.created_at DESC
";
$sessions = $conn->query($sessions_query)->fetchAll(PDO::FETCH_ASSOC);

// Fetch names for checkers in a separate pass to handle comma-separated IDs
$all_checker_ids = [];
foreach($sessions as $s) {
    if(!empty($s['counter_checked_by'])) {
        $ids = explode(',', $s['counter_checked_by']);
        $all_checker_ids = array_merge($all_checker_ids, $ids);
    }
}
$all_checker_ids = array_unique(array_filter($all_checker_ids));
$checker_names_map = [];
if(!empty($all_checker_ids)) {
    $placeholders = implode(',', array_fill(0, count($all_checker_ids), '?'));
    $chk_stmt = $conn->prepare("SELECT id, CONCAT(first_name, ' ', last_name) as name FROM users WHERE id IN ($placeholders)");
    $chk_stmt->execute($all_checker_ids);
    while($row = $chk_stmt->fetch(PDO::FETCH_ASSOC)) {
        $checker_names_map[$row['id']] = $row['name'];
    }
}

// Fetch Archived Sessions
$archived_query = "
    SELECT cs.*, CONCAT(u1.first_name, ' ', u1.last_name) AS recorded_by_name 
    FROM collection_sessions cs
    LEFT JOIN users u1 ON cs.recorded_by = u1.id
    WHERE cs.status = 'archived'
    ORDER BY cs.archived_at DESC
";
$archived_sessions = $conn->query($archived_query)->fetchAll(PDO::FETCH_ASSOC);

// --- Analytics Data ---
$current_month = date('m');
$current_year = date('Y');

// 1. Month-to-Date (MTD) Total
$mtd_query = "SELECT SUM(total_tithes + total_offering + total_online_tithes + total_online_offering) as total FROM collection_sessions WHERE MONTH(service_date) = ? AND YEAR(service_date) = ? AND status='active'";
$mtd_stmt = $conn->prepare($mtd_query);
$mtd_stmt->execute([$current_month, $current_year]);
$mtd_total = $mtd_stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

// 2. Last Month Total (for Growth calculating)
$last_month = date('m', strtotime("-1 month"));
$last_year = date('Y', strtotime("-1 month"));
$last_mtd_stmt = $conn->prepare($mtd_query);
$last_mtd_stmt->execute([$last_month, $last_year]);
$last_mtd_total = $last_mtd_stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

$growth_pct = ($last_mtd_total > 0) ? (($mtd_total - $last_mtd_total) / $last_mtd_total) * 100 : 0;

// 3. Monthly Chart Data (Current Year)
$chart_query = "
    SELECT 
        MONTH(service_date) as month,
        SUM(total_tithes + total_offering + total_online_tithes + total_online_offering) as total
    FROM collection_sessions
    WHERE YEAR(service_date) = ? AND status='active'
    GROUP BY MONTH(service_date)
    ORDER BY month ASC
";
$chart_stmt = $conn->prepare($chart_query);
$chart_stmt->execute([$current_year]);
$raw_chart_data = $chart_stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Fill missing months with 0
$chart_labels = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
$chart_values = [];
for($i=1; $i<=12; $i++) {
    $chart_values[] = $raw_chart_data[$i] ?? 0;
}

// Fetch all individual entries with member info (UNION Cash + Online)
$entries_query = "
    (SELECT 
        ce.id,
        ce.session_id,
        ce.amount,
        ce.created_at,
        u.first_name,
        u.last_name,
        u.network,
        u.email,
        u.phone,
        cs.service_type,
        cs.service_date,
        'Cash' as entry_type
    FROM collection_entries ce
    JOIN users u ON ce.member_id = u.id
    JOIN collection_sessions cs ON ce.session_id = cs.id)
    
    UNION ALL
    
    (SELECT 
        op.id,
        op.session_id,
        op.amount,
        op.created_at,
        u.first_name,
        u.last_name,
        u.network,
        u.email,
        u.phone,
        cs.service_type,
        cs.service_date,
        UPPER(op.payment_method) as entry_type
    FROM online_payments op
    JOIN users u ON op.member_id = u.id
    JOIN collection_sessions cs ON op.session_id = cs.id
    WHERE op.status = 'processed')

    ORDER BY service_date DESC, created_at DESC
";
$entries_stmt = $conn->prepare($entries_query);
$entries_stmt->execute();
$entries = $entries_stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Contribution History";
include 'includes/header.php';
include 'includes/sidebar.php';
?>
<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
    .chart-container {
        position: relative;
        height: 300px;
        width: 100%;
        margin-bottom: 32px;
    }

    .tab-pill-container {
        display: inline-flex;
        background: rgba(255, 255, 255, 0.05);
        padding: 6px;
        border-radius: 100px;
        gap: 4px;
        border: 1px solid var(--glass-border);
        margin-bottom: 32px;
    }

    .tab-pill {
        padding: 10px 24px;
        border-radius: 100px;
        color: var(--text-dim);
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        border: none;
        background: transparent;
        font-size: 0.9rem;
    }

    .tab-pill.active {
        background: var(--primary);
        color: white;
        box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
    }

    .growth-badge {
        font-size: 0.75rem;
        padding: 4px 10px;
        border-radius: 20px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    .growth-up {
        background: rgba(16, 185, 129, 0.1);
        color: var(--success);
    }

    .growth-down {
        background: rgba(239, 68, 68, 0.1);
        color: #f87171;
    }
</style>

<main class="main-content">
    <?php include 'includes/navbar.php'; ?>

    <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 40px;">
        <div>
            <h1 style="font-size: 2.2rem; font-weight: 800; color: var(--text-white); margin-bottom: 8px;">Financial Insights</h1>
            <p style="color: var(--text-dim); font-size: 1rem;">Comprehensive history and performance tracking.</p>
        </div>
        <button class="btn-pill-green" onclick="window.location.href='collections.php'" style="height: 48px;">
            <i data-lucide="plus-circle"></i> New Collection
        </button>
    </div>

    <!-- Analytics Section -->
    <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 32px; margin-bottom: 48px;">
        <!-- Stat Cards -->
        <div style="display: flex; flex-direction: column; gap: 20px;">
            <div class="stat-card glass glow">
                <p class="label">Month-to-Date (<?php echo date('M'); ?>)</p>
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <h3 style="font-size: 2rem;">₱<?php echo number_format($mtd_total, 2); ?></h3>
                    <span class="growth-badge <?php echo $growth_pct >= 0 ? 'growth-up' : 'growth-down'; ?>">
                        <i data-lucide="<?php echo $growth_pct >= 0 ? 'trending-up' : 'trending-down'; ?>" style="width: 14px;"></i>
                        <?php echo abs(round($growth_pct, 1)); ?>%
                    </span>
                </div>
            </div>
            <div class="stat-card glass">
                <p class="label">Active Sessions (YTD)</p>
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <h3 style="font-size: 2rem;"><?php echo count($sessions); ?></h3>
                    <i data-lucide="activity" style="color: var(--primary); opacity: 0.5;"></i>
                </div>
            </div>
        </div>

        <!-- Line Chart -->
        <div class="glass" style="padding: 24px; position: relative;">
            <h4 style="font-size: 0.85rem; text-transform: uppercase; letter-spacing: 1px; color: var(--text-dim); margin-bottom: 20px;">Monthly Revenue Growth (<?php echo date('Y'); ?>)</h4>
            <div class="chart-container">
                <canvas id="growthChart"></canvas>
            </div>
        </div>
    </div>    <!-- Tabbed Content Section -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
        <div class="tab-pill-container" id="reportTabs" style="margin-bottom: 0;">
            <button class="tab-pill active" onclick="switchTab('sessions', this)">Service Sessions</button>
            <button class="tab-pill" onclick="switchTab('entries', this)">Individual Records</button>
            <button class="tab-pill" onclick="switchTab('archive', this)">Archive <span style="font-size: 0.7rem; opacity: 0.6; padding-left: 4px;">(30d)</span></button>
        </div>
        <div style="display: flex; gap: 10px;">
            <button onclick="window.print()" class="btn-pill-green outline" style="height: 40px; padding: 0 20px; font-size: 0.85rem; background: rgba(255,255,255,0.05); border: 1px solid var(--text-white);">
                <i data-lucide="printer" style="width: 16px;"></i> Print
            </button>
            <button onclick="exportCurrentTable()" class="btn-pill-green outline" style="height: 40px; padding: 0 20px; font-size: 0.85rem; background: rgba(255,255,255,0.05); border: 1px solid var(--text-white);">
                <i data-lucide="download" style="width: 16px;"></i> Export
            </button>
        </div>
    </div>

    <!-- SESSIONS TABLE -->
    <section id="panelSessions" class="table-container" style="display: block;">
        <div class="glass" style="padding: 24px; border-radius: 24px;">
            <table class="datatable">
                <thead>
                    <tr>
                        <th>Service Information</th>
                        <th style="text-align: right;">Total Tithes</th>
                        <th style="text-align: right;">Total Offering</th>
                        <th style="text-align: right;">Grand Total</th>
                        <th>Recorded By</th>
                        <th>Verification Status</th>
                        <th style="text-align: center;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($sessions as $s): ?>
                        <tr>
                            <td>
                                <div style="font-weight: 700; color: var(--text-white);"><?php echo $s['service_type']; ?></div>
                                <div style="font-size: 0.75rem; color: var(--text-dim);"><?php echo date('F j, Y', strtotime($s['service_date'])); ?></div>
                            </td>
                            <td style="text-align: right; font-weight: 600;">₱<?php echo number_format($s['total_tithes'] + $s['total_online_tithes'], 2); ?></td>
                            <td style="text-align: right; font-weight: 600;">₱<?php echo number_format($s['total_offering'] + $s['total_online_offering'], 2); ?></td>
                            <td style="text-align: right; font-weight: 700; color: var(--primary);">₱<?php echo number_format($s['total_tithes'] + $s['total_offering'] + $s['total_online_tithes'] + $s['total_online_offering'], 2); ?></td>
                            <td>
                                <div style="font-size: 0.85rem;"><?php echo htmlspecialchars($s['recorded_by_name'] ?? 'System'); ?></div>
                                <div style="font-size: 0.7rem; color: var(--text-dim);"><?php echo date('g:ia', strtotime($s['created_at'])); ?></div>
                            </td>
                            <td>
                                <?php 
                                    $names = [];
                                    if(!empty($s['counter_checked_by'])) {
                                        $ids = explode(',', $s['counter_checked_by']);
                                        foreach($ids as $cid) {
                                            if(isset($checker_names_map[$cid])) $names[] = explode(' ', $checker_names_map[$cid])[0];
                                        }
                                    }
                                    if(!empty($names)): 
                                ?>
                                    <span class="badge-network badge-kkb" style="font-size: 0.7rem; padding: 4px 8px;">
                                        <i data-lucide="shield-check" style="width: 10px; margin-right: 2px;"></i> Verified by <?php echo implode(', ', $names); ?>
                                    </span>
                                <?php else: ?>
                                    <span style="color: var(--text-dim); font-size: 0.75rem;">Pending Check</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="display: flex; gap: 8px; justify-content: center;">
                                    <button class="tool-btn" title="View Report"><i data-lucide="eye" style="width: 16px;"></i></button>
                                    <button class="tool-btn" onclick="archiveSession(<?php echo $s['id']; ?>)" title="Archive" style="color: #f87171;"><i data-lucide="archive" style="width: 16px;"></i></button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- ENTRIES TABLE (HIDDEN BY DEFAULT) -->
    <section id="panelEntries" class="table-container" style="display: none;">
        <div class="glass" style="padding: 24px; border-radius: 24px;">
            <table class="datatable">
                <thead>
                    <tr>
                        <th>Tither Name</th>
                        <th>Network</th>
                        <th style="text-align: center;">Type</th>
                        <th>Service Session</th>
                        <th style="text-align: right;">Amount</th>
                        <th>Created At</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($entries as $e): ?>
                        <tr>
                            <td>
                                <div style="font-weight: 700; color: ${e['entry_type'] !== 'Cash' ? '#3b82f6' : 'var(--text-white)'};"><?php echo $e['last_name'] . ', ' . $e['first_name']; ?></div>
                            </td>
                            <td><span class="badge-network badge-<?php echo strtolower($e['network']); ?>"><?php echo $e['network']; ?></span></td>
                            <td style="text-align: center;">
                                <?php if($e['entry_type'] === 'Cash'): ?>
                                    <span style="color: var(--text-dim); font-size: 0.75rem;"><i data-lucide="banknote" style="width: 12px; vertical-align: bottom;"></i> Cash</span>
                                <?php else: ?>
                                    <span style="color: #3b82f6; font-size: 0.75rem; font-weight: 700;"><i data-lucide="smartphone" style="width: 12px; vertical-align: bottom;"></i> <?php echo $e['entry_type']; ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="font-size: 0.85rem;"><?php echo $e['service_type']; ?></div>
                                <div style="font-size: 0.7rem; color: var(--text-dim);"><?php echo date('M j, Y', strtotime($e['service_date'])); ?></div>
                            </td>
                            <td style="text-align: right; font-weight: 800; color: ${e['entry_type'] !== 'Cash' ? '#3b82f6' : 'var(--primary)'};">₱<?php echo number_format($e['amount'], 2); ?></td>
                            <td><?php echo date('M j, g:ia', strtotime($e['created_at'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- ARCHIVE TABLE (HIDDEN BY DEFAULT) -->
    <section id="panelArchive" class="table-container" style="display: none;">
        <div class="glass" style="padding: 24px; border-radius: 24px; border-color: rgba(239, 68, 68, 0.2);">
            <div style="background: rgba(239, 68, 68, 0.05); padding: 16px; border-radius: 12px; margin-bottom: 24px; border: 1px solid rgba(239, 68, 68, 0.1);">
                <p style="color: #f87171; font-size: 0.9rem; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                    <i data-lucide="alert-triangle" style="width: 16px;"></i>
                    Archived items are permanently deleted after 30 days.
                </p>
            </div>
            <table class="datatable">
                <thead>
                    <tr>
                        <th>Service</th>
                        <th>Original Date</th>
                        <th style="text-align: right;">Grand Total</th>
                        <th>Archived At</th>
                        <th style="text-align: center;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($archived_sessions as $as): ?>
                        <tr>
                            <td style="font-weight: 700;"><?php echo $as['service_type']; ?></td>
                            <td><?php echo date('M j, Y', strtotime($as['service_date'])); ?></td>
                            <td style="text-align: right; font-weight: 700;">₱<?php echo number_format($as['total_tithes'] + $as['total_offering'] + $as['total_online_tithes'] + $as['total_online_offering'], 2); ?></td>
                            <td style="color: #f87171; font-weight: 600;"><?php echo date('M j, Y', strtotime($as['archived_at'])); ?></td>
                            <td style="text-align: center;">
                                <button class="btn-pill-green" onclick="restoreSession(<?php echo $as['id']; ?>)" style="padding: 6px 16px; font-size: 0.8rem; height: 32px;">
                                    <i data-lucide="rotate-ccw" style="width: 14px;"></i> Recover
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>

<script>
    // Tab Switching Logic
    function switchTab(tab, btn) {
        document.querySelectorAll('.table-container').forEach(p => p.style.display = 'none');
        document.querySelectorAll('.tab-pill').forEach(b => b.classList.remove('active'));
        
        document.getElementById('panel' + tab.charAt(0).toUpperCase() + tab.slice(1)).style.display = 'block';
        btn.classList.add('active');
        lucide.createIcons();
    }

    // Chart initialization
    const ctx = document.getElementById('growthChart').getContext('2d');
    const growthChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($chart_labels); ?>,
            datasets: [{
                label: 'Total Contributions (₱)',
                data: <?php echo json_encode($chart_values); ?>,
                borderColor: '#10b981',
                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#10b981',
                pointBorderColor: 'rgba(255,255,255,0.5)',
                pointRadius: 4,
                pointHoverRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: 'rgba(0,0,0,0.8)',
                    titleColor: '#10b981',
                    bodyColor: '#fff',
                    padding: 12,
                    displayColors: false,
                    callbacks: {
                        label: function(context) {
                            return '₱' + context.parsed.y.toLocaleString();
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: 'rgba(255,255,255,0.05)' },
                    ticks: { color: 'rgba(255,255,255,0.5)', font: { size: 10 } }
                },
                x: {
                    grid: { display: false },
                    ticks: { color: 'rgba(255,255,255,0.5)', font: { size: 10 } }
                }
            }
        }
    });

    // Archiving Logic
    function archiveSession(id) {
        if(!confirm("Are you sure you want to archive this session? It will be permanently deleted after 30 days.")) return;
        
        fetch('archive_session.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: id })
        })
        .then(res => res.json())
        .then(data => {
            if(data.success) {
                location.reload();
            } else {
                alert("Error: " + data.message);
            }
        });
    }

    function restoreSession(id) {
        fetch('restore_session.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: id })
        })
        .then(res => res.json())
        .then(data => {
            if(data.success) {
                location.reload();
            } else {
                alert("Error: " + data.message);
            }
        });
    }

    function exportCurrentTable() {
        let activeTab = document.querySelector('.tab-pill.active').innerText.split(' ')[0].toLowerCase();
        let tableId = '';
        if(activeTab === 'service') tableId = 'panelSessions';
        if(activeTab === 'individual') tableId = 'panelEntries';
        if(activeTab === 'archive') tableId = 'panelArchive';
        
        let table = document.querySelector(`#${tableId} table`);
        if(!table) return;

        let csv = [];
        let rows = table.querySelectorAll("tr");
        for (let i = 0; i < rows.length; i++) {
            let row = [], cols = rows[i].querySelectorAll("td, th");
            for (let j = 0; j < cols.length; j++) {
                let text = cols[j].innerText.replace(/(\r\n|\n|\r)/gm, " ").trim();
                row.push('"' + text.replace(/"/g, '""') + '"');
            }
            csv.push(row.join(","));
        }

        let csvFile = new Blob([csv.join("\n")], {type: "text/csv"});
        let downloadLink = document.createElement("a");
        downloadLink.download = `report_${activeTab}_${new Date().toISOString().slice(0,10)}.csv`;
        downloadLink.href = window.URL.createObjectURL(csvFile);
        downloadLink.style.display = "none";
        document.body.appendChild(downloadLink);
        downloadLink.click();
    }
</script>

<style>
@media print {
    body * { visibility: hidden; }
    .main-content, .main-content * { visibility: visible; }
    .main-content {
        position: absolute; left: 0; top: 0; width: 100%; margin: 0; padding: 0; background: white !important;
    }
    .btn-pill-green, .tab-pill-container, .navbar, .sidebar, .sidebar-overlay, .tool-btn { display: none !important; }
    .table-container { max-height: none !important; overflow: visible !important; }
    table { width: 100%; border-collapse: collapse; border: 1px solid #000; }
    th, td { border: 1px solid #000; padding: 8px; color: #000 !important; background: transparent !important; }
    h1, h3, p, span { color: #000 !important; }
    .glass { background: transparent !important; border: none !important; box-shadow: none !important; }
}
</style>

<?php include 'includes/footer.php'; ?>