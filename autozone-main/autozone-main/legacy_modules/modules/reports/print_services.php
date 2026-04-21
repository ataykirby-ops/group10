<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../../../config/db.php';
require_once __DIR__ . '/../../../config/helpers.php';
require_once __DIR__ . '/../../../includes/rbac.php';

require_login();
require_page_permission_key('reports.view');

$stmt = $conn->prepare("
    SELECT sh.*, s.shop_name, c.customer_name, asvc.service_type
    FROM service_history sh
    LEFT JOIN shops s ON sh.shop_id = s.id
    LEFT JOIN customers c ON sh.customer_id = c.id
    LEFT JOIN auto_services asvc ON sh.service_id = asvc.id
    ORDER BY sh.service_date DESC
    LIMIT 100
");
$stmt->execute();
$services = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Official Service Log</title>
    <style>
        body {
            font-family: "Times New Roman", serif;
            font-size: 11pt;
            line-height: 1.3;
            color: #000;
            padding: 20px;
        }

        .header {
            text-align: center;
            margin-bottom: 25px;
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
            font-size: 10pt;
        }

        th,
        td {
            border: 1px solid #000;
            padding: 5px 6px;
            text-align: left;
            vertical-align: top;
        }

        th {
            background: #f0f0f0;
            font-weight: bold;
            text-transform: uppercase;
        }

        .num {
            text-align: right;
        }

        .signatures {
            display: flex;
            justify-content: space-between;
            margin-top: 50px;
        }

        .sig-block {
            text-align: center;
            width: 250px;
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
                margin: 1cm;
                size: landscape;
            }

        }
    </style>
</head>

<body onload="window.print()">

    <div class="no-print" style="margin-bottom: 20px; text-align: right;">
        <button onclick="window.print()" style="padding: 10px 20px; font-weight: bold;">Print Service Log</button>
    </div>

    <div class="header">
        <div class="company-name">Cavite Auto Supplies & Services</div>
        <div class="report-title">SERVICE TRANSACTION AUDIT LOG</div>
        <div style="font-size: 10pt; margin-top: 5px;">Showing Last 100 Records</div>
    </div>

    <div class="meta-info">
        <strong>Date Generated:</strong>
        <?php echo date('Y-m-d H:i'); ?><br>
        <strong>Auditor:</strong>
        <?php echo $_SESSION['username'] ?? 'System'; ?>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 10%;">Date</th>
                <th style="width: 15%;">Service Type</th>
                <th style="width: 15%;">Technician</th>
                <th style="width: 15%;">Shop / Customer</th>
                <th style="width: 30%;">Description / Parts</th>
                <th style="width: 15%;" class="num">Total Cost</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($services as $svc): ?>
                <tr>
                    <td>
                        <?php echo $svc['service_date']; ?>
                    </td>
                    <td>
                        <?php echo htmlspecialchars($svc['service_type']); ?>
                    </td>
                    <td>
                        <?php echo htmlspecialchars($svc['technician']); ?>
                    </td>
                    <td>
                        <?php echo htmlspecialchars($svc['shop_name'] ?? '-'); ?><br>
                        <small>Client:
                            <?php echo htmlspecialchars($svc['customer_name'] ?? 'Walk-in'); ?>
                        </small>
                    </td>
                    <td style="font-size: 9pt;">
                        <?php echo nl2br(htmlspecialchars($svc['description'])); ?>
                    </td>
                    <td class="num">Php
                        <?php echo number_format($svc['cost'], 2); ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="signatures">
        <div class="sig-block">
            Service Supervisor
            <div class="sig-line"></div>
        </div>
        <div class="sig-block">
            Operations Audit
            <div class="sig-line"></div>
        </div>
    </div>

</body>

</html>
