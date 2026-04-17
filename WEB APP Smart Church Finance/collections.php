<?php
// Initialize session and DB
session_start();
require_once 'database/function.php';
require_once 'database/db.php';
$db = new Database();
$conn = $db->connect();

// Fetch all members for the search feature (from unified users table)
$members_query = "SELECT * FROM users WHERE role = 'member' ORDER BY last_name ASC";
$stmt = $conn->prepare($members_query);
$stmt->execute();
$members = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch Admin/Staff for Counter-Checking
$staff_query = "SELECT id, CONCAT(first_name, ' ', last_name) AS full_name FROM users WHERE role IN ('admin', 'staff') ORDER BY full_name ASC";
$staff_stmt = $conn->prepare($staff_query);
$staff_stmt->execute();
$finance_staff = $staff_stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Tithes and Offerings Encoding";
include 'includes/header.php';
include 'includes/sidebar.php';
?>
<main class="main-content">
    <?php include 'includes/navbar.php'; ?>
    <style>
        /* Premium Wizard Styling */
        .wizard-container {
            max-width: 900px;
            margin: 40px auto;
            padding: 20px;
        }

        .step-card {
            display: none;
            background: var(--glass-bg);
            backdrop-filter: blur(25px);
            border: 1px solid var(--glass-border);
            border-radius: 32px;
            padding: 48px;
            box-shadow: 0 40px 100px -20px rgba(0, 0, 0, 0.4);
            animation: slideUpFade 0.5s cubic-bezier(0.4, 0, 0.2, 1);
        }

        @keyframes slideUpFade {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .step-card.active {
            display: block;
        }

        .header-tray {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 40px;
        }

        .nav-back {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--glass-border);
            color: var(--primary);
            width: 48px;
            height: 48px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s;
        }

        .nav-back:hover {
            background: var(--primary);
            color: white;
            transform: translateX(-4px);
        }

        /* Glass Table Styling */
        .glass-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 10px;
            margin-top: 20px;
        }

        .glass-table th {
            padding: 12px 20px;
            text-align: left;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: var(--text-dim);
            font-weight: 700;
        }

        .glass-table tr {
            background: rgba(255, 255, 255, 0.03);
            transition: 0.3s;
        }

        .glass-table tr:hover {
            background: rgba(255, 255, 255, 0.06);
            transform: translateY(-2px);
        }

        .glass-table td {
            padding: 16px 20px;
            color: var(--text-white);
            border: none;
        }

        .glass-table tr td:first-child {
            border-radius: 16px 0 0 16px;
        }

        .glass-table tr td:last-child {
            border-radius: 0 16px 16px 0;
        }

        /* Anti-Scroll Container */
        .table-container {
            max-height: 380px;
            overflow-y: auto;
            padding-right: 8px;
            margin-bottom: 24px;
        }

        /* Tally Dash */
        .tally-dash {
            background: rgba(16, 185, 129, 0.05);
            border: 1px solid rgba(16, 185, 129, 0.2);
            border-radius: 20px;
            padding: 24px;
            text-align: center;
        }

        .tally-stat {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        .tally-stat:last-child {
            border-bottom: none;
        }

        .tally-stat .label {
            font-size: 0.9rem;
            color: var(--text-dim);
        }

        .tally-stat .value {
            font-weight: 700;
            font-size: 1.1rem;
        }

        .proceed-btn {
            width: 100%;
            margin-top: 24px;
            padding: 18px;
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            font-weight: 700;
            font-size: 1.1rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .proceed-btn.locked {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: var(--danger);
            cursor: not-allowed;
        }

        .proceed-btn.ready {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            border: none;
            box-shadow: 0 10px 25px -5px rgba(16, 185, 129, 0.4);
        }

        .proceed-btn.ready:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 30px -5px rgba(16, 185, 129, 0.5);
        }

        /* Report Style Signatures */
        .signature-box {
            display: grid;
            grid-template-columns: 140px 1fr;
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            overflow: hidden;
            margin-bottom: 12px;
        }

        .signature-label {
            background: rgba(255, 255, 255, 0.05);
            padding: 12px;
            font-size: 0.85rem;
            color: var(--text-dim);
            font-weight: 700;
            display: flex;
            align-items: center;
            border-right: 1px solid var(--glass-border);
        }

        .signature-value {
            padding: 12px;
            font-weight: 700;
            color: var(--text-white);
            background: transparent;
            border: none;
            width: 100%;
            outline: none;
        }

        .signature-value select {
            background: transparent;
            border: none;
            color: var(--primary);
            width: 100%;
            cursor: pointer;
            font-weight: 800;
            padding: 0;
            outline: none;
        }

        .signature-value select option {
            background: var(--bg-dark);
            color: white;
        }

        .report-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
        }

        .report-table th,
        .report-table td {
            border: 1px solid var(--glass-border);
            padding: 12px;
            text-align: left;
        }

        .report-table th {
            background: rgba(255, 255, 255, 0.03);
            color: var(--primary);
            font-weight: 800;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 1px;
        }
        .report-table tr:hover {
            transform: translateY(-2px);
            filter: brightness(1.1);
        }

        /* Custom scrollbar for glass */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: transparent;
        }

        ::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.2);
        }
    </style>

    <div class="wizard-container">

        <!-- STEP 1: INITIAL SETUP -->
        <div id="step1" class="step-card active" style="max-width: 500px; margin: 60px auto;">
            <div style="text-align: center; margin-bottom: 32px;">
                <div
                    style="background: rgba(16, 185, 129, 0.1); width: 80px; height: 80px; border-radius: 24px; display: flex; align-items: center; justify-content: center; margin: 0 auto 24px;">
                    <i data-lucide="sparkles" style="color: var(--primary); width: 40px; height: 40px;"></i>
                </div>
                <h1 style="color: var(--text-white); font-size: 2rem; font-weight: 800; letter-spacing: -0.5px;">New
                    Collection</h1>
                <p style="color: var(--text-dim); margin-top: 8px;">Select a service to begin encoding.</p>
            </div>

            <div style="display: grid; gap: 20px;">
                <div class="input-group">
                    <label>Select Service</label>
                    <select id="serviceSelect" class="pill-input">
                        <option value="" disabled selected>Choose a service...</option>
                        <option value="First Service">First Service</option>
                        <option value="Second Service">Second Service</option>
                        <option value="Third Service">Third Service</option>
                        <option value="Empowerment">Empowerment</option>
                    </select>
                </div>

                <div class="input-group">
                    <label>Service Date</label>
                    <input type="date" id="dateSelect" class="pill-input" value="<?php echo date('Y-m-d'); ?>">
                </div>

                <button class="btn-pill-green" style="margin-top: 12px; width: 100%; height: 56px;"
                    onclick="goToStep(2)">
                    <i data-lucide="plus-circle"></i> Create Session
                </button>
            </div>
        </div>


        <!-- STEP 2: ENCODING -->
        <div id="step2" class="step-card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 32px;">
                <div class="header-tray" style="margin: 0;">
                    <a href="#" onclick="goToStep(1)" class="nav-back"><i data-lucide="arrow-left"></i></a>
                    <h1 style="color: var(--text-white); font-size: 1.8rem; font-weight: 800;">Encode Data</h1>
                </div>
                <div style="text-align: right;">
                    <div id="lblService" style="font-weight: 700; color: var(--primary); font-size: 1.1rem;">—</div>
                    <div id="lblDate" style="color: var(--text-dim); font-size: 0.9rem;">—</div>
                </div>
            </div>

            <!-- Encoding Input Hub -->
            <div class="glass"
                style="padding: 24px; border-radius: 20px; background: rgba(255,255,255,0.02); margin-bottom: 32px;">
                <div style="display: grid; grid-template-columns: 1fr 1fr auto; gap: 16px; align-items: end;">
                    <div class="input-group">
                        <label>Select Tither</label>
                        <select id="memberSelect" class="pill-input">
                            <option value="" disabled selected>Search member...</option>
                            <?php foreach ($members as $m): ?>
                                <option value="<?php echo $m['id']; ?>"
                                    data-name="<?php echo htmlspecialchars($m['last_name'] . ', ' . $m['first_name']); ?>"
                                    data-network="<?php echo htmlspecialchars($m['network']); ?>">
                                    <?php echo htmlspecialchars($m['last_name'] . ', ' . $m['first_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="input-group">
                        <label>Amount (PHP)</label>
                        <input type="number" id="titheAmount" class="pill-input" placeholder="0.00">
                    </div>
                    <button class="btn-pill-green" style="height: 52px; padding: 0 32px;" onclick="addTither()">
                        <i data-lucide="plus"></i> Add
                    </button>
                </div>

                <div
                    style="margin-top: 16px; padding-top: 16px; border-top: 1px solid rgba(255,255,255,0.05); display: flex; gap: 12px;">
                    <button class="tool-btn" onclick="openModal('addMemberModal')"
                        style="font-size: 0.85rem; background: rgba(255,255,255,0.05); padding: 8px 16px; border-radius: 12px; border: 1px solid var(--glass-border);">
                        <i data-lucide="user-plus" style="width: 14px;"></i> Not in list? Add New Tither
                    </button>
                </div>
            </div>

            <table class="glass-table" id="overviewTable">
                <thead>
                    <tr>
                        <th>Tither Name</th>
                        <th>Network</th>
                        <th style="text-align: right;">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- JS Injected -->
                </tbody>
            </table>
            <div
                style="margin-top: 32px; border-top: 1px solid rgba(255,255,255,0.05); padding-top: 32px; text-align: right;">
                <button class="btn-pill-green" style="height: 56px; padding: 0 40px; width: auto;"
                    onclick="goToStep(3)">
                    Next Step: Count Money <i data-lucide="arrow-right"></i>
                </button>
            </div>
        </div>


        <!-- STEP 3: TITHES CHECK SHEET -->
        <div id="step3" class="step-card" style="max-width: 1000px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 32px;">
                <div class="header-tray" style="margin: 0;">
                    <a href="#" onclick="goToStep(2)" class="nav-back"><i data-lucide="arrow-left"></i></a>
                    <h1 style="color: var(--text-white); font-size: 1.8rem; font-weight: 800;">Currency Count</h1>
                </div>
                <div style="text-align: right;">
                    <div class="lblServiceStr" style="font-weight: 700; color: var(--primary); font-size: 1.1rem;">—
                    </div>
                    <div class="lblDateStr" style="color: var(--text-dim); font-size: 0.9rem;">—</div>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1.5fr 1fr; gap: 48px;">
                <div>
                    <h2 style="color: var(--text-white); font-size: 1.4rem; margin-bottom: 16px; font-weight: 700;">
                        Tithes Breakdowns (Denominations)</h2>
                    <table class="glass-table" id="titheDenomTable" style="margin: 0;">
                        <thead>
                            <tr>
                                <th>Denomination</th>
                                <th style="text-align: center;">Qty</th>
                                <th style="text-align: right;">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- JS Injected -->
                        </tbody>
                    </table>
                </div>

                <div style="display: flex; flex-direction: column;">
                    <div class="tally-dash" style="margin-bottom: 24px;">
                        <h3
                            style="font-size: 1rem; color: var(--text-dim); margin-bottom: 20px; text-transform: uppercase; letter-spacing: 1px;">
                            Live Tally Check</h3>

                        <div class="tally-stat">
                            <span class="label">Encoded (Database)</span>
                            <span class="value" id="tallyTotalInput" style="color: var(--text-white);">0</span>
                        </div>
                        <div class="tally-stat">
                            <span class="label">Counted (Physical)</span>
                            <span class="value" id="tallyTotalTithes" style="color: var(--danger);">0</span>
                        </div>
                    </div>

                    <div class="input-group" style="margin-bottom: 20px;">
                        <label>Offering</label>
                        <input type="number" id="offeringInput" class="pill-input" value="0" onkeyup="computeDenoms()"
                            onchange="computeDenoms()">
                    </div>

                    <div
                        style="margin-top: 10px; padding: 20px; background: rgba(5, 150, 105, 0.1); border-radius: 16px; text-align: center;">
                        <div style="font-size: 0.8rem; color: var(--text-dim);">Total Service Amount</div>
                        <div id="overallTotalDisplay" style="font-size: 2rem; font-weight: 800; color: var(--primary);">
                            0</div>
                    </div>

                    <button id="btnProceedTithe" class="proceed-btn locked" onclick="goToStep(4)"
                        style="margin-top: 24px;">
                        <i data-lucide="lock"></i> Complete Count
                    </button>
                </div>
            </div>
        </div>


        <!-- STEP 4: OVERALL CHECK SHEET -->
        <div id="step4" class="step-card" style="max-width: 1000px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 32px;">
                <div class="header-tray" style="margin: 0;">
                    <a href="#" onclick="goToStep(3)" class="nav-back"><i data-lucide="arrow-left"></i></a>
                    <h1 style="color: var(--text-white); font-size: 1.8rem; font-weight: 800;">Final Review & Tally</h1>
                </div>
                <div style="text-align: right;">
                    <div class="lblServiceStr" style="font-weight: 700; color: var(--primary); font-size: 1.1rem;">—
                    </div>
                    <div class="lblDateStr" style="color: var(--text-dim); font-size: 0.9rem;">—</div>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1.5fr 1fr; gap: 48px;">
                <div>
                    <h2 style="color: var(--text-white); font-size: 1.4rem; margin-bottom: 16px; font-weight: 700;">
                        Denomination Breakdowns</h2>
                    <table class="glass-table" id="overallDenomTable" style="margin: 0;">
                        <thead>
                            <tr>
                                <th>Denomination</th>
                                <th style="text-align: center;">Qty</th>
                                <th style="text-align: right;">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- JS Injected -->
                        </tbody>
                    </table>
                </div>

                <div style="display: flex; flex-direction: column; justify-content: center;">
                    <div class="tally-dash" style="padding: 32px;">
                        <div
                            style="background: rgba(16, 185, 129, 0.1); width: 64px; height: 64px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 24px;">
                            <i data-lucide="clipboard-check"
                                style="color: var(--primary); width: 32px; height: 32px;"></i>
                        </div>
                        <h3 style="font-size: 1.4rem; font-weight: 700; color: var(--text-white); margin-bottom: 24px;">
                            Final Tally</h3>

                        <div class="tally-stat">
                            <span class="label">Expected Total</span>
                            <span class="value" id="finalTotalInput">0</span>
                        </div>
                        <div class="tally-stat">
                            <span class="label">Verified Cash</span>
                            <span class="value" id="finalOverallTotal">0</span>
                        </div>
                    </div>

                    <button class="btn-pill-green" style="margin-top: 32px; height: 64px; font-size: 1.1rem;"
                        onclick="goToStep(5)">
                        <i data-lucide="clipboard-list"></i> Overview Check
                    </button>
                </div>
            </div>
        </div>

        <!-- STEP 5: FINAL OVERVIEW CHECK (MATCHING IMAGE) -->
        <div id="step5" class="step-card" style="max-width: 1100px; padding: 40px; border-radius: 24px;">
            <!-- Header Icons + Print/Export -->
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px;">
                <div style="display: flex; gap: 12px;">
                    <button onclick="goToStep(4)" class="tool-btn"
                        style="width: 44px; height: 44px; border-radius: 50%; background: var(--primary); color: white;">
                        <i data-lucide="arrow-left" style="width: 20px;"></i>
                    </button>
                    <a href="index.php" class="tool-btn"
                        style="width: 44px; height: 44px; border-radius: 50%; background: rgba(255,255,255,0.1); color: white;">
                        <i data-lucide="home" style="width: 20px;"></i>
                    </a>
                </div>

                <div style="text-align: center;">
                    <h1 id="ovServiceTitle"
                        style="font-size: 1.8rem; font-weight: 800; color: var(--primary); margin-bottom: 4px;">Service:
                        —</h1>
                    <p id="ovDateTitle" style="font-size: 1.2rem; color: var(--text-dim); font-weight: 600;">Date: —</p>
                </div>

                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <button onclick="window.print()" class="btn-pill-green outline"
                        style="width: 140px; height: 44px; font-size: 0.9rem; background: rgba(255,255,255,0.05); border: 1px solid var(--text-white);">
                        <i data-lucide="printer" style="width: 16px;"></i> Print
                    </button>
                    <button onclick="exportTableToCSV('collection_export.csv', 'ovTitherTable')" class="btn-pill-green outline"
                        style="width: 140px; height: 44px; font-size: 0.9rem; background: rgba(255,255,255,0.05); border: 1px solid var(--text-white);">
                        <i data-lucide="download" style="width: 16px;"></i> Export
                    </button>
                </div>
            </div>

            <!-- Main Content Grid -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 60px; margin-top: 20px;">
                <!-- Left: Tither List -->
                <div>
                    <table class="report-table" id="ovTitherTable" style="margin-bottom: 40px;">
                        <thead>
                            <tr>
                                <th style="text-align: center; font-size: 1.2rem; letter-spacing: 0;">Name</th>
                                <th style="text-align: center; font-size: 1.2rem; letter-spacing: 0;">Network</th>
                                <th style="text-align: center; font-size: 1.2rem; letter-spacing: 0;">Type</th>
                                <th style="text-align: center; font-size: 1.2rem; letter-spacing: 0;">Amount</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>

                    <!-- Signatures -->
                    <div style="max-width: 400px;">
                        <div class="signature-box">
                            <div class="signature-label">Encoded by</div>
                            <div class="signature-value" id="ovEncodedBy">
                                <?php echo $_SESSION['user_name'] ?? 'Finance System'; ?></div>
                        </div>
                        
                        <div id="checkersContainer">
                            <div class="signature-box" style="border-color: var(--primary);">
                                <div class="signature-label" style="background: rgba(16, 185, 129, 0.1); color: var(--primary);">Counter Check by</div>
                                <div class="signature-value">
                                    <select class="checker-select" required>
                                        <option value="">-- Choose Staff --</option>
                                        <?php foreach ($finance_staff as $s): ?>
                                            <option value="<?php echo $s['id']; ?>">
                                                <?php echo htmlspecialchars($s['full_name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <button onclick="addCheckerRow()" class="tool-btn" style="width: 100%; margin-top: 8px; border-style: dashed; border-color: var(--primary); color: var(--primary); justify-content: center; gap: 8px;">
                            <i data-lucide="plus-circle" style="width: 16px;"></i> Add Another Checker
                        </button>
                    </div>
                </div>

                <!-- Right: Breakdown -->
                <div>
                    <div style="text-align: center; margin-bottom: 20px;">
                        <h2 style="font-size: 2.2rem; font-weight: 800; color: var(--primary);">Overall Total:</h2>
                    </div>

                    <table class="report-table" id="ovDenomTable" style="background: rgba(255,255,255,0.02);">
                        <thead>
                            <tr>
                                <th>Denomination</th>
                                <th style="text-align: center;">Number</th>
                                <th style="text-align: right;">Total Amount</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                        <tfoot>
                            <tr>
                                <th colspan="2" style="text-align: right; color: var(--text-dim); font-size: 0.95rem;">
                                    Physical Cash Enclosed</th>
                                <th id="ovFinalPhysicalTotal"
                                    style="text-align: right; color: var(--text-dim); font-size: 0.95rem;">₱0</th>
                            </tr>
                            <tr>
                                <th colspan="2" style="text-align: right; color: #3b82f6; font-size: 0.95rem;">
                                    Online Payments (GCash/Bank)</th>
                                <th id="ovFinalOnlineTotal"
                                    style="text-align: right; color: #3b82f6; font-size: 0.95rem;">₱0</th>
                            </tr>
                            <tr>
                                <th colspan="2" style="text-align: right; color: var(--primary); font-size: 1.2rem;">
                                    Overall Vault Total</th>
                                <th id="ovFinalGrandTotal"
                                    style="text-align: right; color: var(--primary); font-size: 1.2rem;">₱0</th>
                            </tr>
                        </tfoot>
                    </table>

                    <button onclick="submitCollection()" class="btn-pill-green glow"
                        style="margin-top: 60px; height: 60px; width: 100%; font-size: 1.2rem;">
                        <i data-lucide="check-circle"></i> Confirm & Save to Records
                    </button>
                </div>
            </div>
        </div>

    </div> <!-- End Wizard -->
    <!-- Receipt Preview Modal -->
    <div id="receiptModal" class="modal-overlay" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.8); z-index:2000; align-items:center; justify-content:center;">
        <div style="position:relative; max-width:90%; max-height:90%;">
            <button onclick="document.getElementById('receiptModal').style.display='none'" style="position:absolute; top:-40px; right:0; background:none; border:none; color:white; cursor:pointer; font-weight:bold; font-size:1.2rem;">&times; Close</button>
            <img id="receiptImg" src="" style="max-width:100%; max-height:80vh; border-radius:10px; box-shadow:0 0 20px rgba(0,0,0,0.5);">
        </div>
    </div>
</main>

<!-- Modal: Add New Tither (RE-STYLED) -->
<div class="modal-overlay" id="addMemberModal">
    <div class="modal-content glass" style="max-width: 520px; border: 1px solid var(--primary);">
        <div class="modal-header">
            <h3 style="color: var(--primary); font-size: 1.5rem; font-weight: 700;">Add New Tither</h3>
            <button class="modal-close" onclick="closeModal('addMemberModal')"><i data-lucide="x"></i></button>
        </div>
        <div class="modal-body">
            <div style="display: grid; gap: 20px;">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                    <div class="input-group">
                        <label>First Name</label>
                        <input type="text" id="newFirstName" class="pill-input" placeholder="e.g. John">
                    </div>
                    <div class="input-group">
                        <label>Last Name</label>
                        <input type="text" id="newLastName" class="pill-input" placeholder="e.g. Doe">
                    </div>
                </div>

                <div class="input-group">
                    <label>Network</label>
                    <select id="newNetwork" class="pill-input">
                        <option value="Children">Children</option>
                        <option value="KKB">KKB</option>
                        <option value="YAN">YAN</option>
                        <option value="Men">Men</option>
                        <option value="Women">Women</option>
                    </select>
                </div>

                <div class="input-group">
                    <label>Email Address</label>
                    <input type="email" id="newEmail" class="pill-input" placeholder="member@example.com">
                </div>

                <div class="input-group">
                    <label>Phone Number</label>
                    <input type="text" id="newPhone" class="pill-input" placeholder="09XX XXX XXXX">
                </div>

                <button type="button" class="btn-pill-green" style="width: 100%;" onclick="submitNewTither()">
                    <i data-lucide="user-plus"></i> Register & Selection
                </button>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<!-- Data processing script -->
<script>
    let state = {
        step: 1, // Track current step for draft
        service: '',
        date: '',
        tokes: [],
        titheTotal: 0,
        offeringTotal: 0,
        onlinePayments: { payments: [], total_tithes: 0, total_offering: 0 }
    };

    const denoms = [1000, 500, 200, 100, 50, 20, 10, 5, 1, 0.25];

    // --- Persistence-Ready Navigation ---
    document.addEventListener('DOMContentLoaded', () => {
        // Intercept Sidebar & Navbar clicks
        document.querySelectorAll('.nav-link, .sidebar-logo, .navbar a').forEach(link => {
            link.addEventListener('click', function (e) {
                if (state.tokes.length > 0 && state.step < 5) {
                    e.preventDefault();
                    let targetUrl = this.href;

                    if (confirm("You're leaving the collection! Would you like to save this as a DRAFT so you can resume it later from the Dashboard?")) {
                        saveDraft();
                        window.location.href = targetUrl;
                    } else if (confirm("Discard all progress for this session?")) {
                        clearDraft();
                        window.location.href = targetUrl;
                    }
                }
            });
        });

        // Auto-check for drafts on entry
        loadDraft();
    });

    function saveDraft() {
        if (state.step < 5) { // Don't save draft of completed session
            localStorage.setItem('collection_draft', JSON.stringify(state));
        }
    }

    function clearDraft() {
        localStorage.removeItem('collection_draft');
    }

    function loadDraft() {
        // Only prompt if we're at Step 1 (not already restored via dashboard)
        if (state.step > 1) return;

        const draft = localStorage.getItem('collection_draft');
        if (draft) {
            if (confirm("Resume your previous unsaved session?")) {
                restoreFromData(JSON.parse(draft));
            } else {
                clearDraft();
            }
        }
    }

    function restoreFromData(savedState) {
        state = savedState;

        // Populate inputs
        if (state.service) {
            document.getElementById('serviceSelect').value = state.service;
            document.getElementById('dateSelect').value = state.date || '';
        }

        renderOverviewTable();

        if (state.step > 1) {
            renderStep(state.step);
            if (state.step >= 3) buildDenomTable('titheDenomTable');
            if (state.step >= 4) buildDenomTable('overallDenomTable', true);
        }
    }

    window.addEventListener('beforeunload', function (e) {
        if (state.tokes.length > 0) {
            e.preventDefault();
            e.returnValue = 'You have unsaved collection data. Are you sure you want to leave?';
        }
    });

    // Initialize restoration check
    window.addEventListener('load', loadDraft);

    function renderStep(step) {
        state.step = step;
        saveDraft(); // Sync step to draft

        // Remove active class from all step cards
        document.querySelectorAll('.step-card').forEach(s => {
            s.classList.remove('active');
        });

        // Add active class to target step
        const targetStep = document.getElementById('step' + step);
        if (targetStep) {
            targetStep.classList.add('active');
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        lucide.createIcons();
    }

    function goToStep(step) {
        if (step === 2) {
            state.service = document.getElementById('serviceSelect').value;
            state.date = document.getElementById('dateSelect').value;
            if (!state.service) return alert("Please select a service.");

            document.querySelectorAll('.lblServiceStr').forEach(e => e.innerText = "Service: " + state.service);
            document.querySelectorAll('.lblDateStr').forEach(e => e.innerText = "Date: " + state.date);
        }
        if (step === 3) {
            if (state.tokes.length === 0) return alert("Please enter at least one tither.");
            buildDenomTable('titheDenomTable');
            computeDenoms();
        }
        if (step === 4) {
            buildDenomTable('overallDenomTable', true);
            computeOverallDenoms();
        }
        if (step === 5) {
            document.getElementById('step4').classList.remove('active');
            fetch(`ajax_get_online_payments.php?date=${state.date}&service=${encodeURIComponent(state.service)}`)
                .then(res => res.json())
                .then(data => {
                    if(data.success) {
                        state.onlinePayments = data;
                    } else {
                        state.onlinePayments = { payments: [], total_tithes: 0, total_offering: 0 };
                    }
                    renderStep(step);
                    populateOverviewCheck();
                })
                .catch(err => {
                    state.onlinePayments = { payments: [], total_tithes: 0, total_offering: 0 };
                    renderStep(step);
                    populateOverviewCheck();
                });
            return;
        }

        renderStep(step);
    }

    function populateOverviewCheck() {
        // Headers
        document.getElementById('ovServiceTitle').innerText = 'Service: ' + state.service;
        document.getElementById('ovDateTitle').innerText = 'Date: ' + new Date(state.date).toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' });

        // Tither Table
        let tBody = document.querySelector('#ovTitherTable tbody');
        tBody.innerHTML = '';
        state.tokes.forEach(t => {
            tBody.innerHTML += `
                <tr>
                    <td style="font-weight: 700;">${t.name}</td>
                    <td style="text-align: center;"><span style="background: rgba(255,255,255,0.05); padding: 4px 12px; border-radius: 8px; font-size: 0.8rem;">${t.network}</span></td>
                    <td style="text-align: center;"><span style="color: var(--text-dim); font-size: 0.85rem;"><i data-lucide="banknotes" style="width: 14px; vertical-align: text-bottom;"></i> Cash</span></td>
                    <td style="text-align: right; font-weight: 700; color: var(--primary);">₱${t.amount.toLocaleString()}</td>
                </tr>
            `;
        });

        if(state.onlinePayments && state.onlinePayments.payments) {
            state.onlinePayments.payments.forEach(p => {
                let pName = p.last_name + ', ' + p.first_name;
                let receiptBtn = p.receipt_path 
                    ? `<button onclick="openReceipt('${p.receipt_path}')" class="tool-btn" style="padding: 2px 8px; border-color: #3b82f6; color: #3b82f6; font-size: 0.7rem; margin-left:8px;">
                        <i data-lucide="image" style="width:12px;"></i> Receipt
                       </button>` 
                    : '';
                
                tBody.innerHTML += `
                    <tr>
                        <td style="font-weight: 700; color: #3b82f6;">${pName} ${receiptBtn}</td>
                        <td style="text-align: center;"><span style="background: rgba(255,255,255,0.05); padding: 4px 12px; border-radius: 8px; font-size: 0.8rem;">${p.network}</span></td>
                        <td style="text-align: center;"><span style="color: #3b82f6; font-size: 0.85rem; font-weight: 600;"><i data-lucide="smartphone" style="width: 14px; vertical-align: text-bottom;"></i> ${p.payment_method.toUpperCase()}</span></td>
                        <td style="text-align: right; font-weight: 700; color: #3b82f6;">₱${parseFloat(p.amount).toLocaleString()}</td>
                    </tr>
                `;
            });
        }

        // Denom Table
        let dBody = document.querySelector('#ovDenomTable tbody');
        dBody.innerHTML = '';
        let physicalTotal = 0;
        denoms.forEach(d => {
            let qty = parseInt(document.getElementById(`overall_count_${d}`).value) || 0;
            if (qty > 0) {
                let sub = qty * d;
                physicalTotal += sub;
                dBody.innerHTML += `
                    <tr>
                        <td style="font-weight: 700;">${d.toLocaleString()}</td>
                        <td style="text-align: center;">${qty}</td>
                        <td style="text-align: right; font-weight: 700;">₱${sub.toLocaleString()}</td>
                    </tr>
                `;
            }
        });

        // If there's an offering, add it to the denom table as a row or just update grand total
        if (state.offeringTotal > 0) {
            dBody.innerHTML += `
                <tr style="background: rgba(16, 185, 129, 0.05);">
                    <td colspan="2" style="font-weight: 700; color: var(--primary);">Offering</td>
                    <td style="text-align: right; font-weight: 800; color: var(--primary);">₱${state.offeringTotal.toLocaleString()}</td>
                </tr>
            `;
        }

        // The denominations already include the offering cash if counted together.
        // The Verification logic below compares physicalTotal vs (titheTotal + offeringTotal).
        let grandTotal = physicalTotal; 
        document.getElementById('ovFinalPhysicalTotal').innerText = '₱' + grandTotal.toLocaleString();

        let onlineTotal = (state.onlinePayments.total_tithes || 0) + (state.onlinePayments.total_offering || 0);
        document.getElementById('ovFinalOnlineTotal').innerText = '₱' + onlineTotal.toLocaleString();

        let combinedTotal = grandTotal + onlineTotal;
        document.getElementById('ovFinalGrandTotal').innerText = '₱' + combinedTotal.toLocaleString();

        lucide.createIcons();
    }

    function addTither() {
        let select = document.getElementById('memberSelect');
        let amount = parseFloat(document.getElementById('titheAmount').value) || 0;
        let memberId = select.value;
        let name = select.options[select.selectedIndex].text;

        if (!memberId || amount <= 0) return alert("Please select a member and enter a valid amount.");

        // Duplication check
        let exists = state.tokes.find(t => t.member_id == memberId);
        if (exists) {
            return alert(`${name} is already in the list. Use the 'Edit' button to change their amount.`);
        }

        // Get network from select data attribute
        let network = select.options[select.selectedIndex].getAttribute('data-network') || 'N/A';

        state.tokes.push({
            member_id: memberId,
            name: name,
            network: network,
            amount: amount
        });

        document.getElementById('titheAmount').value = '';
        saveDraft(); // Update draft
        renderOverviewTable();
    }

    function renderOverviewTable() {
        let tbody = document.querySelector('#overviewTable tbody');
        tbody.innerHTML = '';
        state.titheTotal = 0;

        state.tokes.forEach((t, index) => {
            state.titheTotal += t.amount;
            tbody.innerHTML += `
            <tr style="animation: slideIn 0.3s ease forwards;">
                <td style="font-weight: 700;">${t.name}</td>
                <td><span style="background: rgba(255,255,255,0.05); padding: 4px 12px; border-radius: 8px; font-size: 0.8rem;">${t.network}</span></td>
                <td style="text-align: right; font-weight: 700; color: var(--primary);">₱${t.amount.toLocaleString()}</td>
                <td style="text-align: right;">
                    <div style="display: flex; gap: 10px; justify-content: flex-end;">
                        <button onclick="editTithe(${index})" class="tool-btn" style="padding: 4px 8px; border-radius: 6px; color: var(--text-dim);">
                            <i data-lucide="pencil" style="width: 14px;"></i>
                        </button>
                        <button onclick="removeTithe(${index})" class="tool-btn" style="padding: 4px 8px; border-radius: 6px; color: var(--danger); opacity: 0.7;">
                            <i data-lucide="trash-2" style="width: 14px;"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
        });
        lucide.createIcons();
    }

    function editTithe(index) {
        let current = state.tokes[index];
        let newAmount = prompt(`Edit amount for ${current.name}:`, current.amount);
        if (newAmount !== null) {
            let val = parseFloat(newAmount);
            if (!isNaN(val) && val >= 0) {
                state.tokes[index].amount = val;
                saveDraft(); // Sync edit to draft
                renderOverviewTable();
            } else {
                alert("Invalid amount entered.");
            }
        }
    }

    function removeTithe(index) {
        if (confirm(`Remove ${state.tokes[index].name} from this session?`)) {
            state.tokes.splice(index, 1);
            saveDraft(); // Sync removal to draft
            renderOverviewTable();
        }
    }

    function buildDenomTable(tableId, isOverall = false) {
        let tbody = document.querySelector(`#${tableId} tbody`);
        tbody.innerHTML = '';
        denoms.forEach(d => {
            let inputId = isOverall ? `overall_count_${d}` : `count_${d}`;
            let onkey = isOverall ? `computeOverallDenoms()` : `computeDenoms()`;

            tbody.innerHTML += `
            <tr>
                <td style="font-weight: 700; color: var(--text-dim);">₱${d.toLocaleString()}</td>
                <td style="text-align: center;">
                    <input type="number" id="${inputId}" class="pill-input" 
                        style="width: 80px; text-align: center; padding: 8px; background: rgba(255,255,255,0.05);" 
                        value="0" min="0" onkeyup="${onkey}" onchange="${onkey}">
                </td>
                <td id="total_${inputId}" style="text-align: right; font-weight: 700;">₱0</td>
            </tr>
        `;
        });
    }

    function computeDenoms() {
        let physicalTotal = 0;
        denoms.forEach(d => {
            let input = document.getElementById(`count_${d}`);
            let qty = input ? (parseInt(input.value) || 0) : 0;
            let sum = qty * d;
            physicalTotal += sum;
            let subDisplay = document.getElementById(`total_count_${d}`);
            if (subDisplay) subDisplay.innerText = '₱' + sum.toLocaleString();
        });

        state.offeringTotal = parseFloat(document.getElementById('offeringInput').value) || 0;

        let physicalVal = document.getElementById('tallyTotalTithes');
        if (physicalVal) physicalVal.innerText = '₱' + physicalTotal.toLocaleString();

        let encodedVal = document.getElementById('tallyTotalInput');
        if (encodedVal) encodedVal.innerText = '₱' + state.titheTotal.toLocaleString();

        let grandTotal = physicalTotal + state.offeringTotal;
        let overallDisplay = document.getElementById('overallTotalDisplay');
        if (overallDisplay) overallDisplay.innerText = '₱' + grandTotal.toLocaleString();

        let btn = document.getElementById('btnProceedTithe');
        if (btn) {
            if (physicalTotal === state.titheTotal && state.titheTotal > 0) {
                btn.classList.remove('locked');
                btn.classList.add('ready');
                btn.innerHTML = `<i data-lucide="check-circle"></i> Match Found: Proceed`;
                if (physicalVal) physicalVal.style.color = 'var(--primary)';
                if (encodedVal) encodedVal.style.color = 'var(--primary)';
            } else {
                btn.classList.add('locked');
                btn.classList.remove('ready');
                btn.innerHTML = `<i data-lucide="lock"></i> Awaiting Match...`;
                if (physicalVal) physicalVal.style.color = 'var(--danger)';
                if (encodedVal) encodedVal.style.color = 'var(--text-white)';
            }
        }
        lucide.createIcons();
    }

    function computeOverallDenoms() {
        let physicalTotal = 0;
        denoms.forEach(d => {
            let input = document.getElementById(`overall_count_${d}`);
            let qty = input ? (parseInt(input.value) || 0) : 0;
            let sum = qty * d;
            physicalTotal += sum;
            let subDisplay = document.getElementById(`total_overall_count_${d}`);
            if (subDisplay) subDisplay.innerText = '₱' + sum.toLocaleString();
        });

        let checkTotal = document.getElementById('overallCheckTotal');
        if (checkTotal) checkTotal.innerText = '₱' + physicalTotal.toLocaleString();

        let expectedTotal = state.titheTotal + state.offeringTotal;
        let finalOverallTotal = document.getElementById('finalOverallTotal');
        if (finalOverallTotal) finalOverallTotal.innerText = '₱' + physicalTotal.toLocaleString();

        let finalTotalInput = document.getElementById('finalTotalInput');
        if (finalTotalInput) finalTotalInput.innerText = '₱' + expectedTotal.toLocaleString();

        if (finalOverallTotal) {
            if (physicalTotal === expectedTotal && expectedTotal > 0) {
                finalOverallTotal.style.color = 'var(--primary)';
            } else {
                finalOverallTotal.style.color = 'var(--danger)';
            }
        }
    }

    function submitNewTither() {
        // Collect specific fields for the DB script to process via AJAX
        let fn = document.getElementById('newFirstName').value.trim();
        let ln = document.getElementById('newLastName').value.trim();
        let email = document.getElementById('newEmail').value.trim();
        let phone = document.getElementById('newPhone').value.trim();
        let net = document.getElementById('newNetwork').value;

        if (!fn || !ln || !net) return alert("Please provide the First Name, Last Name, and Network.");
        if (!email && !phone) return alert("Please provide at least an Email Address OR a Phone Number for the Tither!");

        // Send to backend via AJAX
        fetch('add_member.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                first_name: fn,
                last_name: ln,
                network: net,
                email: email,
                phone: phone
            })
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Success: Add to the selection dropdown
                    let select = document.getElementById('memberSelect');
                    let opt = document.createElement("option");
                    opt.value = data.id;
                    opt.dataset.name = ln + ", " + fn;
                    opt.dataset.network = net;
                    opt.text = ln + ", " + fn;

                    select.add(opt);
                    select.value = data.id; // Auto-select the newly added member

                    closeModal('addMemberModal');
                    alert(data.message); // "New tither added successfully!"
                } else {
                    // Failure: Display the error message (e.g., Duplicate entry)
                    alert(data.message);
                }
            })
            .catch(error => {
                console.error('Error adding tither:', error);
                alert("An unexpected error occurred while saving the tither. Please try again.");
            });
    }

    function addCheckerRow() {
        const container = document.getElementById('checkersContainer');
        const firstRow = container.querySelector('.signature-box');
        const newRow = firstRow.cloneNode(true);
        
        // Reset select value
        const select = newRow.querySelector('select');
        select.value = '';
        
        // Add remove button
        const valueDiv = newRow.querySelector('.signature-value');
        valueDiv.style.display = 'flex';
        valueDiv.style.alignItems = 'center';
        valueDiv.style.gap = '8px';
        
        const removeBtn = document.createElement('button');
        removeBtn.className = 'tool-btn';
        removeBtn.style.color = 'var(--danger)';
        removeBtn.style.padding = '4px';
        removeBtn.innerHTML = '<i data-lucide="trash-2" style="width: 16px;"></i>';
        removeBtn.onclick = function() {
            newRow.remove();
        };
        
        valueDiv.appendChild(removeBtn);
        container.appendChild(newRow);
        lucide.createIcons();
    }

    function submitCollection() {
        // REQUIRED: Counter Check
        let checkerSelects = document.querySelectorAll('.checker-select');
        let counterCheckers = [];
        checkerSelects.forEach(s => { if(s.value) counterCheckers.push(s.value); });

        if (counterCheckers.length === 0) {
            alert("Accountability Check Required: Please select at least one Staff or Admin to Counter-Check this collection before saving.");
            if(checkerSelects[0]) checkerSelects[0].focus();
            return;
        }

        let expectedTotal = state.titheTotal + state.offeringTotal;
        // Use the physical total from Step 5, since online payments are completely separate
        let physicalString = document.getElementById('ovFinalPhysicalTotal').innerText.replace('₱', '').replace(/,/g, '');
        let physicalTotal = parseFloat(physicalString) || 0;

        // Tolerance for floating point
        if (Math.abs(physicalTotal - expectedTotal) > 0.01 || expectedTotal === 0) {
            return alert("Verification Error: The encoded amount (₱" + expectedTotal + ") does not match the physical count (₱" + physicalTotal + "). Please go back and correct it.");
        }

        // Collect denomination counts
        let finalDenoms = {};
        denoms.forEach(d => {
            finalDenoms[d] = parseInt(document.getElementById(`overall_count_${d}`).value) || 0;
        });

        const payload = {
            service: state.service,
            date: state.date,
            tokes: state.tokes,
            offering: state.offeringTotal,
            denominations: finalDenoms,
            counter_checker_ids: counterCheckers,
            online_tithes: state.onlinePayments.total_tithes || 0,
            online_offering: state.onlinePayments.total_offering || 0,
            online_payment_ids: state.onlinePayments.payments ? state.onlinePayments.payments.map(p => p.id) : []
        };

        const saveBtn = event.currentTarget;
        const originalHtml = saveBtn.innerHTML;
        saveBtn.disabled = true;
        saveBtn.style.opacity = '0.7';
        saveBtn.innerHTML = `<i data-lucide="loader-2" class="animate-spin"></i> Finalizing Records...`;
        lucide.createIcons();

        fetch('save_collection.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    clearDraft();
                    alert("Collection Session Successfully Verified and Saved!");
                    window.location.href = 'index.php'; // Success redirection
                } else {
                    alert("Database Error: " + data.message);
                    saveBtn.disabled = false;
                    saveBtn.style.opacity = '1';
                    saveBtn.innerHTML = originalHtml;
                    lucide.createIcons();
                }
            })
            .catch(err => {
                console.error("Save failed:", err);
                alert("A network error occurred. Your connection might be unstable.");
                saveBtn.disabled = false;
                saveBtn.style.opacity = '1';
                saveBtn.innerHTML = originalHtml;
                lucide.createIcons();
            });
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
    function openReceipt(url) {
        document.getElementById('receiptImg').src = url;
        document.getElementById('receiptModal').style.display = 'flex';
        lucide.createIcons();
    }
</script>

<style>
/* Print Styles for Collections Step 5 */
@media print {
    body * { visibility: hidden; }
    #step5, #step5 * { visibility: visible; }
    #step5 {
        position: absolute; left: 0; top: 0; width: 100%; margin: 0; padding: 0;
    }
    #step5 button, .tool-btn { display: none !important; }
    #ovTitherTable, #ovTitherTable th, #ovTitherTable td, 
    #ovDenomTable, #ovDenomTable th, #ovDenomTable td {
        border-collapse: collapse; border: 1px solid black !important; color: black !important;
    }
    #step5 h1, #step5 p, .signature-label, .signature-value { color: black !important; }
    .signature-box { border: 1px solid black !important; }
    #ovTitherTable span { background: none !important; color: black !important; padding: 0; border: none; }
}
</style>