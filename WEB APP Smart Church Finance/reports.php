<?php
session_start();
require_once 'database/db.php';
require_once 'includes/ai_logic.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

$db = (new Database())->connect();
$analyzer = new AIAnalyzer($db);

// Fetch Trends for Analysis
$financeTrend = $analyzer->getFinanceTrends();
$memberTrend = $analyzer->getMemberTrends();

// Predictions
$nextCollection = $analyzer->forecast($financeTrend['collections']);
$nextExpense = $analyzer->forecast($financeTrend['expenses']);
$nextMembers = $analyzer->forecast($memberTrend['new_members']);

// Anomaly Detection
$anomalies = array_merge(
    $analyzer->findAnomalies($financeTrend['collections'], 'Collections'),
    $analyzer->findAnomalies($financeTrend['expenses'], 'Expenses')
    // $analyzer->findAnomalies($memberTrend['new_members'], 'Member Growth')
);

$page_title = "Unified Reports Hub";
include 'includes/header.php';
include 'includes/sidebar.php';

// Prepare data for JS
$monthsJson = json_encode($financeTrend['months']);
$collectionsJson = json_encode($financeTrend['collections']);
$expensesJson = json_encode($financeTrend['expenses']);
$memberGrowthJson = json_encode($memberTrend['new_members']);
$memberTotalJson = json_encode($memberTrend['total_cumulative']);
?>

<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<main class="main-content">
    <?php include 'includes/navbar.php'; ?>

    <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 32px;">
        <div>
            <h2 style="font-size: 1.8rem; font-weight: 700;">Unified Reports Hub</h2>
            <p style="color: var(--text-dim);">Consolidated system analytics with AI-driven insights.</p>
        </div>
        <div class="tabs-navigation glass" style="display: flex; gap: 8px; padding: 6px; border-radius: 12px;">
            <button class="tab-btn active" onclick="switchTab('overview')">Overview</button>
            <button class="tab-btn" onclick="switchTab('finance')">Financials</button>
            <button class="tab-btn" onclick="switchTab('members')">Members</button>
            <button class="tab-btn ai-tab" onclick="switchTab('ai')">
                <i data-lucide="sparkles" style="width: 14px; margin-right: 4px;"></i>AI Analyzer
            </button>
        </div>
    </div>

    <!-- Tab: Overview -->
    <div id="overview" class="tab-content active">
        <section class="grid-stats">
            <div class="stat-card glass">
                <div style="display: flex; justify-content: space-between; align-items: start;">
                    <div>
                        <p class="label">Monthly Collections</p>
                        <h3>₱<?php echo number_format(end($financeTrend['collections']), 2); ?></h3>
                    </div>
                    <div class="icon-box" style="background: rgba(16, 185, 129, 0.1); color: var(--success);">
                        <i data-lucide="trending-up"></i>
                    </div>
                </div>
            </div>
            <div class="stat-card glass">
                <div style="display: flex; justify-content: space-between; align-items: start;">
                    <div>
                        <p class="label">Monthly Expenses</p>
                        <h3>₱<?php echo number_format(end($financeTrend['expenses']), 2); ?></h3>
                    </div>
                    <div class="icon-box" style="background: rgba(239, 68, 68, 0.1); color: var(--danger);">
                        <i data-lucide="receipt"></i>
                    </div>
                </div>
            </div>
            <div class="stat-card glass">
                <div style="display: flex; justify-content: space-between; align-items: start;">
                    <div>
                        <p class="label">New Members</p>
                        <h3><?php echo number_format(end($memberTrend['new_members'])); ?></h3>
                    </div>
                    <div class="icon-box" style="background: rgba(59, 130, 246, 0.1); color: #3b82f6;">
                        <i data-lucide="user-plus"></i>
                    </div>
                </div>
            </div>
        </section>

        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 24px; margin-top: 24px;">
            <section class="glass" style="padding: 24px;">
                <h3 style="font-size: 1.1rem; margin-bottom: 20px;">System Activity Trend</h3>
                <canvas id="overviewChart" height="150"></canvas>
            </section>
            
            <section class="glass" style="padding: 24px;">
                <h3 style="font-size: 1.1rem; margin-bottom: 20px;">AI Quick Forecast</h3>
                <div class="forecast-item" style="margin-bottom: 16px;">
                    <p style="font-size: 0.8rem; color: var(--text-dim);">Next Month Collections</p>
                    <h4 style="font-size: 1.2rem; font-weight: 700; color: var(--primary);">
                        ₱<?php echo number_format($nextCollection, 2); ?>
                    </h4>
                </div>
                <div class="forecast-item">
                    <p style="font-size: 0.8rem; color: var(--text-dim);">Membership Trend</p>
                    <h4 style="font-size: 1.2rem; font-weight: 700; color: #3b82f6;">
                        +<?php echo round($nextMembers); ?> Projected
                    </h4>
                </div>
            </section>
        </div>
    </div>

    <!-- Tab: Finance -->
    <div id="finance" class="tab-content">
        <section class="glass" style="padding: 24px; margin-bottom: 24px;">
            <h3 style="font-size: 1.1rem; margin-bottom: 20px;">Detailed Financial Comparison</h3>
            <canvas id="financeChart" height="120"></canvas>
        </section>
        
        <div class="grid-stats">
            <div class="stat-card glass">
                <p class="label">Projected Burn Rate</p>
                <h4><?php echo round((end($financeTrend['expenses']) / max(1, end($financeTrend['collections']))) * 100); ?>%</h4>
                <p style="font-size: 0.7rem; color: var(--text-dim);">Expense to Income ratio</p>
            </div>
            <div class="stat-card glass">
                <p class="label">Forecast Balance</p>
                <h4>₱<?php echo number_format($nextCollection - $nextExpense, 2); ?></h4>
                <p style="font-size: 0.7rem; color: var(--text-dim);">Est. for next month</p>
            </div>
        </div>
    </div>

    <!-- Tab: Members -->
    <div id="members" class="tab-content">
        <section class="glass" style="padding: 24px;">
            <h3 style="font-size: 1.1rem; margin-bottom: 20px;">Cumulative Member Growth</h3>
            <canvas id="memberChart" height="120"></canvas>
        </section>
    </div>

    <!-- Tab: AI Analyzer -->
    <div id="ai" class="tab-content">
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">
            <!-- Predictive Section -->
            <section class="glass ai-glass" style="padding: 24px;">
                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 24px;">
                    <div style="padding: 8px; background: var(--primary); border-radius: 8px; color: white;">
                        <i data-lucide="cpu"></i>
                    </div>
                    <h3 style="font-size: 1.2rem; font-weight: 700;">Predictive Analysis</h3>
                </div>
                
                <div class="ai-insight-card">
                    <p>Financial Trajectory</p>
                    <div class="progress-container">
                        <div class="progress-bar" style="width: 75%; background: var(--success);"></div>
                    </div>
                    <p class="insight-text">Collections are trending **upward** by **<?php echo round((($nextCollection - end($financeTrend['collections'])) / max(1, end($financeTrend['collections']))) * 100); ?>%**. Recommendation: Sustain current engagement programs.</p>
                </div>

                <div class="ai-insight-card">
                    <p>Operational Efficiency</p>
                    <div class="progress-container">
                        <div class="progress-bar" style="width: 30%; background: var(--warning);"></div>
                    </div>
                    <p class="insight-text">Expenses are projected to be **₱<?php echo number_format($nextExpense, 2); ?>**. Maintain reserve for utility fluctuations.</p>
                </div>
            </section>

            <!-- Alerts Section -->
            <section class="glass" style="padding: 24px;">
                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 24px;">
                    <div style="padding: 8px; background: var(--danger); border-radius: 8px; color: white;">
                        <i data-lucide="bell"></i>
                    </div>
                    <h3 style="font-size: 1.2rem; font-weight: 700;">Anomaly Alerts</h3>
                </div>

                <div style="display: flex; flex-direction: column; gap: 16px;">
                    <?php if (empty($anomalies)): ?>
                        <div class="alert-empty glass">
                            <i data-lucide="check-circle" style="color: var(--success);"></i>
                            <p>No anomalies detected in the last 6 months.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($anomalies as $alert): ?>
                            <div class="alert-card <?php echo $alert['severity']; ?>">
                                <div style="display: flex; gap: 12px; align-items: center;">
                                    <i data-lucide="<?php echo $alert['icon']; ?>"></i>
                                    <div>
                                        <p style="font-weight: 700; font-size: 0.95rem;"><?php echo $alert['title']; ?></p>
                                        <p style="font-size: 0.8rem; opacity: 0.9;"><?php echo $alert['message']; ?></p>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </div>

</main>

<style>
    .tab-content { display: none; animation: fadeIn 0.3s ease; }
    .tab-content.active { display: block; }
    
    .tab-btn {
        background: transparent; border: none; padding: 8px 16px; 
        border-radius: 8px; color: var(--text-dim); cursor: pointer;
        font-weight: 600; font-size: 0.9rem; transition: 0.3s;
    }
    .tab-btn:hover { background: rgba(0,0,0,0.05); }
    .tab-btn.active { background: var(--primary); color: white; }
    
    .tab-btn.ai-tab.active {
        background: linear-gradient(135deg, #6366f1 0%, #a855f7 100%);
        color: white;
    }
    
    @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
    
    .icon-box {
        width: 40px; height: 40px; border-radius: 10px;
        display: flex; align-items: center; justify-content: center;
    }
    
    .ai-insight-card { margin-bottom: 24px; }
    .ai-insight-card p { font-size: 0.85rem; font-weight: 600; margin-bottom: 8px; }
    .progress-container { height: 8px; background: rgba(0,0,0,0.1); border-radius: 4px; overflow: hidden; margin-bottom: 12px; }
    .progress-bar { height: 100%; }
    .insight-text { font-size: 0.8rem; line-height: 1.5; color: var(--text-dim); font-weight: 400 !important; }

    .ai-glass { border: 1px solid rgba(168, 85, 247, 0.3) !important; box-shadow: 0 0 20px rgba(168, 85, 247, 0.1) !important; }

    .alert-card { padding: 16px; border-radius: 12px; }
    .alert-card.warning { background: rgba(245, 158, 11, 0.1); color: #f59e0b; border: 1px solid rgba(245, 158, 11, 0.2); }
    .alert-card.critical { background: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.2); }
    .alert-empty { padding: 20px; text-align: center; border: 1px dashed var(--glass-border); color: var(--text-dim); font-size: 0.9rem; }
</style>

<script>
    function switchTab(tabId) {
        document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        
        document.getElementById(tabId).classList.add('active');
        event.currentTarget.classList.add('active');
    }

    // Charting Configuration
    const labels = <?php echo $monthsJson; ?>;
    
    // Overview Chart
    new Chart(document.getElementById('overviewChart'), {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Collections',
                data: <?php echo $collectionsJson; ?>,
                borderColor: '#10b981',
                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                fill: true, tension: 0.4
            }, {
                label: 'Expenses',
                data: <?php echo $expensesJson; ?>,
                borderColor: '#ef4444',
                backgroundColor: 'rgba(239, 68, 68, 0.1)',
                fill: true, tension: 0.4
            }]
        },
        options: { responsive: true, plugins: { legend: { display: false } } }
    });

    // Detailed Finance Chart
    new Chart(document.getElementById('financeChart'), {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Collections',
                data: <?php echo $collectionsJson; ?>,
                backgroundColor: '#10b981',
                borderRadius: 6
            }, {
                label: 'Expenses',
                data: <?php echo $expensesJson; ?>,
                backgroundColor: '#ef4444',
                borderRadius: 6
            }]
        },
        options: { responsive: true }
    });

    // Member Growth Chart
    new Chart(document.getElementById('memberChart'), {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Cumulative Members',
                data: <?php echo $memberTotalJson; ?>,
                borderColor: '#3b82f6',
                borderWidth: 3,
                tension: 0.4,
                pointBackgroundColor: '#3b82f6'
            }]
        },
        options: { responsive: true }
    });
</script>

<?php include 'includes/footer.php'; ?>
