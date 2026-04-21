<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../../../config/db.php';
require_once __DIR__ . '/../../../config/helpers.php';
require_once __DIR__ . '/../../../includes/rbac.php';

require_login();
require_page_permission_key('reports.view');

$month = $_GET['month'] ?? date('Y-m');
$start_date = $month . '-01';
$end_date = date('Y-m-t', strtotime($start_date));

$stmt = $conn->prepare("
    SELECT o.*, c.customer_name 
    FROM orders o 
    LEFT JOIN customers c ON o.customer_id = c.id
    WHERE o.status = 'completed' 
    AND o.order_date BETWEEN ? AND ?
    ORDER BY o.order_date ASC
");
$stmt->bind_param("ss", $start_date, $end_date);
$stmt->execute();
$sales = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$total_revenue = 0;
foreach ($sales as $sale) {
    $total_revenue += $sale['total_amount'];
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Official Sales Report</title>
    <style>
        body {
            font-family: "Times New Roman", serif;
            font-size: 12pt;
            line-height: 1.4;
            color: #000;
            padding: 20px;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #000;
            padding-bottom: 10px;
        }

        .company-name {
            font-size: 16pt;
            font-weight: bold;
            text-transform: uppercase;
        }

        .report-title {
            font-size: 14pt;
            font-weight: bold;
            margin-top: 5px;
        }

        .meta-info {
            font-size: 10pt;
            text-align: right;
            margin-bottom: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            font-size: 11pt;
        }

        th,
        td {
            border: 1px solid #000;
            padding: 6px 8px;
            text-align: left;
        }

        th {
            background: #f0f0f0;
            font-weight: bold;
            text-transform: uppercase;
        }

        .num {
            text-align: right;
        }

        .footer {
            margin-top: 50px;
            font-size: 10pt;
        }

        .signatures {
            display: flex;
            justify-content: space-between;
            margin-top: 50px;
        }

        .sig-block {
            text-align: center;
            width: 200px;
        }

        .sig-line {
            border-top: 1px solid #000;
            margin-top: 40px;
        }

        @media print {
            .no-print {
                display: none;
            }

            @page {
                margin: 1.5cm;
            }

            tr {
                page-break-inside: avoid;
            }
        }
    </style>
</head>

<body onload="window.print()">

    <div class="no-print" style="margin-bottom: 20px; text-align: right;">
        <button onclick="window.print()" style="padding: 10px 20px; font-weight: bold;">Print Sales Report</button>
    </div>

    <div class="header">
        <div class="company-name">Cavite Auto Supplies & Services</div>
        <div class="report-title">MONTHLY SALES PERFORMANCE REPORT</div>
        <div style="font-size: 10pt; margin-top: 5px;">Period: <?php echo date('F Y', strtotime($start_date)); ?></div>
    </div>

    <div class="meta-info">
        <strong>Report Date:</strong> <?php echo date('F d, Y'); ?><br>
        <strong>Total Transactions:</strong> <?php echo count($sales); ?>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 15%;">Order Date</th>
                <th style="width: 20%;">Order #</th>
                <th style="width: 30%;">Customer</th>
                <th style="width: 15%;">Delivery Date</th>
                <th style="width: 20%;" class="num">Amount</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($sales) > 0): ?>
                <?php foreach ($sales as $sale): ?>
                    <tr>
                        <td><?php echo date('M d, Y', strtotime($sale['order_date'])); ?></td>
                        <td><?php echo htmlspecialchars($sale['order_number']); ?></td>
                        <td><?php echo htmlspecialchars($sale['customer_name'] ?? 'Walk-in'); ?></td>
                        <td><?php echo $sale['delivery_date'] ? date('M d', strtotime($sale['delivery_date'])) : '-'; ?></td>
                        <td class="num">Php <?php echo number_format($sale['total_amount'], 2); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" style="text-align: center; font-style: italic;">No sales records found for this period.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
        <tfoot>
            <tr style="font-weight: bold; background: #f0f0f0;">
                <td colspan="4" style="text-align: right;">TOTAL REVENUE:</td>
                <td class="num">Php <?php echo number_format($total_revenue, 2); ?></td>
            </tr>
        </tfoot>
    </table>

    <div class="footer">
        <div class="signatures">
            <div class="sig-block">
                Data Verified by:
                <div class="sig-line">
                    Finance Officer
                </div>
            </div>
            <div class="sig-block">
                Noted by:
                <div class="sig-line">
                    General Manager
                </div>
            </div>
        </div>
        <div style="margin-top: 40px; text-align: center; font-size: 9pt; color: #666;">
            CONFIDENTIAL - FOR INTERNAL USE ONLY
        </div>
    </div>

</body>

</html>
