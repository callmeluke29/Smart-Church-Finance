<?php
$page_title = "Official Contribution Receipt";
include 'includes/header.php';
// No sidebar for print-friendly view
?>

<main class="main-content" style="padding-top: 40px; background: transparent;">
    <div
        style="max-width: 600px; margin: 0 auto; background: white; color: #1e293b; padding: 40px; border-radius: 8px; box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1); border: 1px solid #e2e8f0;">
        <!-- Receipt Header -->
        <div style="text-align: center; border-bottom: 2px solid #f1f5f9; padding-bottom: 24px; margin-bottom: 24px;">
            <div
                style="background: #4f46e5; width: 64px; height: 64px; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px; color: white;">
                <i data-lucide="church" style="width: 32px; height: 32px;"></i>
            </div>
            <h1 style="font-size: 1.5rem; font-weight: 800; color: #0f172a; margin-bottom: 4px;">
                JIL Church Bagong Silang/Camarin
            </h1>
            <p style="font-size: 0.85rem; color: #64748b;">2/F Liwayway Building, Capt. Samano St., Camarin Caloocan,
                Caloocan, Philippines, 1428 | https://www.facebook.com/jilbasicam</p>
            <div
                style="margin-top: 16px; font-weight: 700; color: #4f46e5; font-size: 0.9rem; letter-spacing: 1px; text-transform: uppercase;">
                Official Receipt</div>
        </div>

        <!-- Receipt Metadata -->
        <div style="display: flex; justify-content: space-between; margin-bottom: 32px; font-size: 0.85rem;">
            <div>
                <p style="color: #64748b; margin-bottom: 4px;">Contribution For:</p>
                <h3 style="font-size: 1.1rem; color: #0f172a; font-weight: 700;">John Doe</h3>
                <p>Member ID: #MEM-8821</p>
            </div>
            <div style="text-align: right;">
                <p style="color: #64748b; margin-bottom: 4px;">Receipt Details:</p>
                <p><strong>No:</strong> #TXN-20260331-01</p>
                <p><strong>Date:</strong> Mar 31, 2026</p>
            </div>
        </div>

        <!-- Receipt Table -->
        <table style="width: 100%; border-collapse: collapse; margin-bottom: 32px; font-size: 0.95rem;">
            <thead>
                <tr
                    style="border-bottom: 1px solid #f1f5f9; color: #64748b; font-size: 0.75rem; text-transform: uppercase;">
                    <th style="padding: 12px 0; text-align: left;">Fund Category / Description</th>
                    <th style="padding: 12px 0; text-align: right;">Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td style="padding: 16px 0; border-bottom: 1px solid #f8fafc;">
                        <strong>Tithes</strong><br>
                        <span style="font-size: 0.75rem; color: #94a3b8;">General Fund contribution</span>
                    </td>
                    <td style="padding: 16px 0; text-align: right; border-bottom: 1px solid #f8fafc; font-weight: 600;">
                        ₱1,000.00</td>
                </tr>
                <tr>
                    <td style="padding: 16px 0; border-bottom: 1px solid #f8fafc;">
                        <strong>Love Offering</strong><br>
                        <span style="font-size: 0.75rem; color: #94a3b8;">Voluntary seeds</span>
                    </td>
                    <td style="padding: 16px 0; text-align: right; border-bottom: 1px solid #f8fafc; font-weight: 600;">
                        ₱200.00</td>
                </tr>
            </tbody>
            <tfoot>
                <tr style="font-size: 1.25rem; font-weight: 800; color: #0f172a;">
                    <td style="padding: 24px 0 0;">Total Amount Paid</td>
                    <td style="padding: 24px 0 0; text-align: right; color: #4f46e5;">₱1,200.00</td>
                </tr>
            </tfoot>
        </table>

        <!-- Receipt Footer Info -->
        <div
            style="background: #f8fafc; padding: 24px; border-radius: 12px; margin-bottom: 32px; border: 1px dashed #cbd5e1;">
            <div style="display: flex; gap: 40px; font-size: 0.85rem;">
                <div>
                    <p style="color: #64748b; margin-bottom: 4px;">Payment Method</p>
                    <p><strong>CASH</strong></p>
                </div>
                <div>
                    <p style="color: #64748b; margin-bottom: 4px;">Reference No.</p>
                    <p><strong>N/A (CASH)</strong></p>
                </div>
            </div>
        </div>

        <!-- Signatures & Thank You -->
        <div style="text-align: center;">
            <p style="margin-bottom: 40px; color: #64748b; font-size: 0.9rem;">"God loves a cheerful giver." (2
                Corinthians 9:7)</p>

            <div style="display: flex; justify-content: space-between; align-items: flex-end; padding: 0 20px;">
                <div style="text-align: center; width: 200px;">
                    <div style="border-bottom: 1px solid #94a3b8; height: 32px; margin-bottom: 8px;"></div>
                    <p style="font-size: 0.75rem; color: #64748b;">Authorized Signatory</p>
                </div>
                <div style="text-align: center; width: 200px;">
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=TXN-123-VALIDATED"
                        alt="Validation QR" style="width: 80px; height: 80px; opacity: 0.7;">
                </div>
            </div>
        </div>

        <!-- Print Action -->
        <div style="margin-top: 40px; text-align: center;" class="no-print">
            <button onclick="window.print()"
                style="background: #4f46e5; color: white; padding: 12px 32px; border-radius: 8px; border: none; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;">
                <i data-lucide="printer"></i> PRINT RECEIPT
            </button>
            <a href="index.php"
                style="display: block; margin-top: 16px; font-size: 0.85rem; color: #64748b; text-decoration: none;">Return
                to Dashboard</a>
        </div>
    </div>
</main>

<style>
    @media print {

        .no-print,
        .sidebar-overlay,
        .sidebar,
        .top-header,
        .dashboard-container {
            display: none !important;
        }

        body,
        main {
            background: white !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        .main-content {
            padding-top: 0 !important;
        }

        .glass {
            box-shadow: none !important;
            border: none !important;
        }
    }
</style>

<?php include 'includes/footer.php'; ?>