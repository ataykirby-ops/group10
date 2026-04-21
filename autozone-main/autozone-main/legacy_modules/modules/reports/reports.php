<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../../../config/db.php';
require_once __DIR__ . '/../../../config/helpers.php';
require_once __DIR__ . '/../../../includes/rbac.php';

require_login();
require_page_permission_key('reports.view');

$page_title = "Enterprise Reports - Cavite Auto Supplies & Services";
include __DIR__ . '/../../../includes/header.php';
include __DIR__ . '/../../../includes/sidebar.php';
?>

<div class="main-content">
    <?php include __DIR__ . '/../../../includes/topbar.php'; ?>

    <div class="page-content">
        <div class="page-header">
            <h1><i class="fas fa-file-alt" style="color:#1a3a5c;"></i> Enterprise Reports</h1>
            <p style="color: #64748b;">Generate printable official documents for audit and management review.</p>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px;">

            <div class="card"
                style="background:white; padding:25px; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,0.05);">
                <h3 style="margin-bottom:15px; color:#1a3a5c;"><i class="fas fa-boxes"></i> Inventory Valuation Summary</h3>
                <p style="color:#64748b; font-size:14px; margin-bottom:20px;">
                    Official summary of current stock assets only including active items. Includes total variation and
                    valuation.
                </p>
                <a href="print_inventory.php" target="_blank" class="btn"
                    style="display:block; text-align:center; text-decoration:none; background:#1a3a5c; color:white; padding:10px; border-radius:6px;">
                    <i class="fas fa-print"></i> Generate Report
                </a>
            </div>

            <div class="card"
                style="background:white; padding:25px; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,0.05);">
                <h3 style="margin-bottom:15px; color:#0ea5e9;"><i class="fas fa-chart-line"></i> Monthly Sales Report</h3>
                <p style="color:#64748b; font-size:14px; margin-bottom:20px;">
                    Detailed breakdown of completed sales orders for the current month, including revenue analysis.
                </p>
                <form action="print_sales.php" method="GET" target="_blank">
                    <div style="margin-bottom:10px;">
                        <label style="font-size:12px; font-weight:bold;">Select Month:</label>
                        <input type="month" name="month" value="<?php echo date('Y-m'); ?>"
                            style="width:100%; padding:8px; border:1px solid #e2e8f0; border-radius:4px;">
                    </div>
                    <button type="submit" class="btn"
                        style="width:100%; background:#0ea5e9; color:white; padding:10px; border:none; border-radius:6px; cursor:pointer;">
                        <i class="fas fa-print"></i> Generate Report
                    </button>
                </form>
            </div>

            <div class="card"
                style="background:white; padding:25px; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,0.05);">
                <h3 style="margin-bottom:15px; color:#16a34a;"><i class="fas fa-tools"></i> Service Transaction Log</h3>
                <p style="color:#64748b; font-size:14px; margin-bottom:20px;">
                    Audit trail of all services performed, parts used, and technicians assigned.
                </p>
                <a href="print_services.php" target="_blank" class="btn"
                    style="display:block; text-align:center; text-decoration:none; background:#16a34a; color:white; padding:10px; border-radius:6px;">
                    <i class="fas fa-print"></i> Generate Report
                </a>
            </div>

        </div>
    </div>
</div>

<?php include __DIR__ . '/../../../includes/footer.php'; ?>
