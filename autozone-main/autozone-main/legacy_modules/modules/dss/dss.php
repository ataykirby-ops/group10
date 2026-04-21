<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../../../config/db.php';
require_once __DIR__ . '/../../../config/helpers.php';
require_once __DIR__ . '/../../../includes/rbac.php';

require_login();
require_page_permission_key('dashboard.view');

$DAYS_FOR_VELOCITY = 30; 
$DEFAULT_LEAD_TIME = 7; 
$SAFETY_STOCK_MULTIPLIER = 1.5; 

$product_quality_top = [];
$product_quality_low = [];
$product_quality_trusted = [];
$pending_review_reports = 0;

try {
    
    $total_supplies = $conn->query("SELECT COUNT(*) as count FROM auto_supplies WHERE status='active'")->fetch_assoc()['count'] ?? 0;
    $total_value = $conn->query("SELECT SUM(quantity * unit_price) as total FROM auto_supplies WHERE status='active'")->fetch_assoc()['total'] ?? 0;
    $low_stock_items = $conn->query("SELECT COUNT(*) as count FROM auto_supplies WHERE quantity <= min_stock AND status='active'")->fetch_assoc()['count'] ?? 0;
    $pending_orders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status='pending'")->fetch_assoc()['count'] ?? 0;

    $revenue_30d = $conn->query("
        SELECT SUM(subtotal) as total 
        FROM order_items oi
        JOIN orders o ON oi.order_id = o.id
        WHERE o.order_date >= DATE_SUB(NOW(), INTERVAL $DAYS_FOR_VELOCITY DAY)
    ")->fetch_assoc()['total'] ?? 0;
    
    $projected_revenue = ($revenue_30d / $DAYS_FOR_VELOCITY) * 30; 

   
    $velocity_query = "
        SELECT 
            s.part_name, 
            s.quantity as current_stock,
            s.min_stock,
            ABS(SUM(it.quantity_change)) as total_usage,
            AVG(ABS(it.quantity_change)) as avg_transaction_size
        FROM inventory_transactions it
        JOIN auto_supplies s ON it.supply_id = s.id
        WHERE it.transaction_type IN ('sold', 'usage') 
        AND it.created_at >= DATE_SUB(NOW(), INTERVAL $DAYS_FOR_VELOCITY DAY)
        GROUP BY s.id
        ORDER BY total_usage DESC
        LIMIT 5
    ";
    $top_movers = $conn->query($velocity_query);

    
    $reorder_query = "
        SELECT 
            s.id, s.part_name, s.quantity, s.min_stock, s.unit_price,
            COALESCE(ABS(SUM(it.quantity_change)), 0) as usage_30d
        FROM auto_supplies s
        LEFT JOIN inventory_transactions it ON s.id = it.supply_id 
            AND it.transaction_type IN ('sold', 'usage') 
            AND it.created_at >= DATE_SUB(NOW(), INTERVAL $DAYS_FOR_VELOCITY DAY)
        WHERE s.status = 'active'
        GROUP BY s.id
        HAVING s.quantity <= (usage_30d / $DAYS_FOR_VELOCITY * $DEFAULT_LEAD_TIME) + s.min_stock
        ORDER BY usage_30d DESC, s.quantity ASC
        LIMIT 10
    ";
    $smart_reorders = $conn->query($reorder_query);

    $hasAvgRating = false;
    $hasTotalReviews = false;
    $hasDssScore = false;
    $hasDssBand = false;
    $hasLowRatingFlag = false;

    $columnChecks = [
        'avg_rating' => &$hasAvgRating,
        'total_reviews' => &$hasTotalReviews,
        'dss_score' => &$hasDssScore,
        'dss_band' => &$hasDssBand,
        'low_rating_flag' => &$hasLowRatingFlag,
    ];

    foreach ($columnChecks as $columnName => &$columnExists) {
        $columnResult = $conn->query("SHOW COLUMNS FROM auto_supplies LIKE '" . $conn->real_escape_string($columnName) . "'");
        $columnExists = $columnResult && $columnResult->num_rows > 0;
        if ($columnResult) {
            $columnResult->close();
        }
    }
    unset($columnExists);

    if ($hasAvgRating && $hasTotalReviews) {
        $scoreExpr = $hasDssScore ? 'COALESCE(dss_score, 0)' : '0';
        $bandExpr = $hasDssBand ? "COALESCE(dss_band, 'neutral')" : "'neutral'";

        $product_quality_top = $conn->query(
            "SELECT id, part_name, COALESCE(avg_rating, 0) AS avg_rating,
                    COALESCE(total_reviews, 0) AS total_reviews,
                    {$scoreExpr} AS dss_score,
                    {$bandExpr} AS dss_band
             FROM auto_supplies
             WHERE status = 'active' AND COALESCE(total_reviews, 0) > 0
             ORDER BY dss_score DESC, avg_rating DESC, total_reviews DESC
             LIMIT 8"
        )->fetch_all(MYSQLI_ASSOC);

        if ($hasLowRatingFlag) {
            $product_quality_low = $conn->query(
                "SELECT id, part_name, COALESCE(avg_rating, 0) AS avg_rating,
                        COALESCE(total_reviews, 0) AS total_reviews,
                        {$scoreExpr} AS dss_score,
                        {$bandExpr} AS dss_band
                 FROM auto_supplies
                 WHERE status = 'active' AND low_rating_flag = 1
                 ORDER BY avg_rating ASC, total_reviews DESC
                 LIMIT 8"
            )->fetch_all(MYSQLI_ASSOC);
        } else {
            $product_quality_low = $conn->query(
                "SELECT id, part_name, COALESCE(avg_rating, 0) AS avg_rating,
                        COALESCE(total_reviews, 0) AS total_reviews,
                        {$scoreExpr} AS dss_score,
                        {$bandExpr} AS dss_band
                 FROM auto_supplies
                 WHERE status = 'active'
                   AND COALESCE(total_reviews, 0) >= 5
                   AND COALESCE(avg_rating, 0) < 3
                 ORDER BY avg_rating ASC, total_reviews DESC
                 LIMIT 8"
            )->fetch_all(MYSQLI_ASSOC);
        }

        $product_quality_trusted = $conn->query(
            "SELECT id, part_name, COALESCE(avg_rating, 0) AS avg_rating,
                    COALESCE(total_reviews, 0) AS total_reviews,
                    {$scoreExpr} AS dss_score,
                    {$bandExpr} AS dss_band
             FROM auto_supplies
             WHERE status = 'active'
               AND COALESCE(total_reviews, 0) >= 3
               AND COALESCE(avg_rating, 0) >= 4.2
             ORDER BY avg_rating DESC, total_reviews DESC
             LIMIT 8"
        )->fetch_all(MYSQLI_ASSOC);
    }

    $reportTableCheck = $conn->query("SHOW TABLES LIKE 'review_reports'");
    if ($reportTableCheck && $reportTableCheck->num_rows > 0) {
        $pending_review_reports = (int) ($conn->query(
            "SELECT COUNT(*) AS count FROM review_reports WHERE status IN ('open', 'under_review')"
        )->fetch_assoc()['count'] ?? 0);
    }
    if ($reportTableCheck) {
        $reportTableCheck->close();
    }

} catch (Exception $e) {
    error_log("DSS Analytics Error: " . $e->getMessage());
}
?>

<?php
$page_title = "Decision Support System - Cavite Auto Supplies & Services";
include __DIR__ . '/../../../includes/header.php';
include __DIR__ . '/../../../includes/sidebar.php';
?>

<style>
    
    .dss-metrics {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    .metric-card {
        padding: 20px;
        border-radius: 10px;
        color: white;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        position: relative;
        overflow: hidden;
    }

    .metric-card.blue { background: linear-gradient(135deg, #1a3a5c 0%, #2d5a8c 100%); }
    .metric-card.green { background: linear-gradient(135deg, #28a745 0%, #20c997 100%); }
    .metric-card.red { background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); }
    .metric-card.purple { background: linear-gradient(135deg, #6f42c1 0%, #a885d8 100%); }

    .metric-title {
        font-size: 14px;
        font-weight: 600;
        margin-bottom: 10px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        opacity: 0.9;
    }

    .metric-value {
        font-size: 28px;
        font-weight: 700;
        margin-bottom: 5px;
    }

    .metric-subtitle {
        font-size: 12px;
        opacity: 0.8;
    }

    .dss-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    .dss-card {
        background: white;
        padding: 25px;
        border-radius: 10px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        height: 100%;
    }

    .card-title {
        font-size: 18px;
        color: var(--text-primary, #1a2332);
        margin-bottom: 20px;
        padding-bottom: 10px;
        border-bottom: 2px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .table-responsive {
        overflow-x: auto;
    }

    table {
        width: 100%;
        border-collapse: collapse;
    }

    th {
        background: #f8fafc;
        padding: 12px;
        text-align: left;
        font-size: 12px;
        font-weight: 600;
        color: #64748b;
        text-transform: uppercase;
    }

    td {
        padding: 12px;
        border-bottom: 1px solid #e2e8f0;
        font-size: 14px;
    }

    .badge {
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 11px;
        font-weight: 600;
    }
    .badge-danger { background: #fee2e2; color: #dc2626; }
    .badge-warning { background: #fef3c7; color: #d97706; }
    .badge-success { background: #dcfce7; color: #166534; }

    .trend-indicator {
        font-size: 12px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }
    .trend-up { color: #166534; }
    .trend-neutral { color: #64748b; }
</style>


<div class="main-content">
    <?php include __DIR__ . '/../../../includes/topbar.php'; ?>

   
    <div class="page-content">
        <div class="page-header">
            <h1><i class="fas fa-chart-pie" style="color:#1a3a5c;"></i> Smart Analytics & DSS</h1>
            <p style="color: #64748b;">Intelligent insights based on live data analysis (Last 30 Days)</p>
        </div>

       
        <div class="dss-metrics">
            <div class="metric-card blue">
                <div class="metric-title">Inventory Health</div>
                <div class="metric-value"><?php echo $low_stock_items > 0 ? 'Action Needed' : 'Healthy'; ?></div>
                <div class="metric-subtitle"><?php echo $low_stock_items; ?> items below safety threshold</div>
            </div>
            <div class="metric-card green">
                <div class="metric-title">Projected Revenue</div>
                <div class="metric-value">₱<?php echo number_format($projected_revenue, 0); ?></div>
                <div class="metric-subtitle">Forecast for next 30 days</div>
            </div>
            <div class="metric-card purple">
                <div class="metric-title">Stock Valuation</div>
                <div class="metric-value">₱<?php echo number_format($total_value, 0); ?></div>
                <div class="metric-subtitle"><?php echo $total_supplies; ?> unique active SKUs</div>
            </div>
            <div class="metric-card red">
                <div class="metric-title">Risk Level</div>
                <div class="metric-value">
                    <?php 
                        if($low_stock_items > 5) echo "High"; 
                        elseif($low_stock_items > 0) echo "Moderate"; 
                        else echo "Low"; 
                    ?>
                </div>
                <div class="metric-subtitle">Based on stockout probability</div>
            </div>
            <div class="metric-card" style="background: linear-gradient(135deg, #9333ea 0%, #6d28d9 100%);">
                <div class="metric-title">Review Moderation</div>
                <div class="metric-value"><?php echo number_format($pending_review_reports); ?></div>
                <div class="metric-subtitle">Open or under-review reports</div>
            </div>
        </div>

        <div class="dss-grid">
            <div class="dss-card">
                <div class="card-title">
                    <span>⚡ Smart Reorder Recommendations</span>
                    <span style="font-size: 12px; font-weight: normal; color: #666;">
                        Based on velocity & lead time (<?php echo $DEFAULT_LEAD_TIME; ?> days)
                    </span>
                </div>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Item Name</th>
                                <th>Current Stock</th>
                                <th>30-Day Usage</th>
                                <th>Rec. Order Qty</th>
                                <th>Urgency</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($smart_reorders && $smart_reorders->num_rows > 0): ?>
                                <?php while($row = $smart_reorders->fetch_assoc()): 
                                    $daily_usage = $row['usage_30d'] / 30;
                                    $reorder_point = ceil(($daily_usage * $DEFAULT_LEAD_TIME) + $row['min_stock']);
                                    $shortage = $reorder_point - $row['quantity'];
                                    $eoq_recommendation = max($shortage, ceil($daily_usage * 15)); // Order at least 15 days worth
                                ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($row['part_name']); ?></strong></td>
                                    <td><?php echo $row['quantity']; ?></td>
                                    <td><?php echo number_format($row['usage_30d']); ?></td>
                                    <td style="color: #2563eb; font-weight: bold;"><?php echo number_format($eoq_recommendation); ?> units</td>
                                    <td>
                                        <?php if($row['quantity'] == 0): ?>
                                            <span class="badge badge-danger">CRITICAL</span>
                                        <?php elseif($row['quantity'] <= $row['min_stock']): ?>
                                            <span class="badge badge-danger">HIGH</span>
                                        <?php else: ?>
                                            <span class="badge badge-warning">MODERATE</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="5" style="text-align:center; padding:20px; color:#64748b;"><i class="fas fa-check-circle" style="color:#16a34a;"></i> All inventory levels are optimal based on current usage.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="dss-card">
                <div class="card-title">
                    <span><i class="fas fa-tachometer-alt"></i> Top Moving Items (Velocity)</span>
                </div>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Total Sold/Used</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($top_movers && $top_movers->num_rows > 0): ?>
                                <?php while($row = $top_movers->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($row['part_name']); ?></strong><br>
                                        <small style="color:#64748b;">Stock: <?php echo $row['current_stock']; ?></small>
                                    </td>
                                    <td>
                                        <div style="display:flex; align-items:center; gap:5px;">
                                            <span style="font-size:16px; font-weight:700;"><?php echo number_format($row['total_usage']); ?></span>
                                            <span class="trend-indicator trend-up">units</span>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if($row['current_stock'] > $row['total_usage']): ?>
                                            <span class="badge badge-success">Good Supply</span>
                                        <?php else: ?>
                                            <span class="badge badge-warning">High Turnover</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="3" style="text-align:center; padding:20px; color:#64748b;">Insufficient data for velocity analysis.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="dss-card">
            <div class="card-title"><i class="fas fa-lightbulb" style="color:#f59e0b;"></i> Strategic Insights</div>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 15px;">
                <div style="padding: 15px; background: #f0f9ff; border-left: 4px solid #0ea5e9; border-radius: 4px;">
                    <strong>Inventory Optimization</strong>
                    <p style="margin: 5px 0 0 0; font-size: 13px; color: #0c4a6e;">
                        <?php if($low_stock_items > 0): ?>
                            You have <?php echo $low_stock_items; ?> items requiring immediate restock. Prioritize "Smart Reorder" list to prevent stockouts.
                        <?php else: ?>
                            Inventory levels are healthy. Consider renegotiating costs for "Top Moving Items" to increase margin.
                        <?php endif; ?>
                    </p>
                </div>
                <div style="padding: 15px; background: #f0fdf4; border-left: 4px solid #22c55e; border-radius: 4px;">
                    <strong>Revenue Opportunity</strong>
                    <p style="margin: 5px 0 0 0; font-size: 13px; color: #14532d;">
                        Your projected 30-day revenue is <strong>₱<?php echo number_format($projected_revenue, 0); ?></strong>.
                        Focus on upselling services correlated with high-velocity parts.
                    </p>
                </div>
            </div>
        </div>

        <div class="dss-card" style="margin-top: 20px;">
            <div class="card-title">
                <span><i class="fas fa-star" style="color:#eab308;"></i> Product Review Quality Insights</span>
                <a href="<?php echo base_url('admin/reviews/moderation'); ?>" style="font-size:12px; color:#1a3a5c; text-decoration:none;">Open Moderation Queue →</a>
            </div>

            <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap:14px;">
                <div>
                    <h4 style="margin:0 0 8px 0; color:#0f172a;">Top Rated</h4>
                    <?php if (!empty($product_quality_top)): ?>
                        <ul style="list-style:none; margin:0; padding:0; display:flex; flex-direction:column; gap:8px;">
                            <?php foreach ($product_quality_top as $item): ?>
                                <li style="padding:8px; border:1px solid #e2e8f0; border-radius:8px;">
                                    <div style="font-weight:600;"><?php echo htmlspecialchars((string) ($item['part_name'] ?? 'Product')); ?></div>
                                    <div style="font-size:12px; color:#475569; margin-top:4px;"><?php echo number_format((float) ($item['avg_rating'] ?? 0), 1); ?>/5 · <?php echo number_format((int) ($item['total_reviews'] ?? 0)); ?> reviews</div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p style="margin:0; color:#64748b; font-size:13px;">No rated products yet.</p>
                    <?php endif; ?>
                </div>

                <div>
                    <h4 style="margin:0 0 8px 0; color:#166534;">Trusted Products</h4>
                    <?php if (!empty($product_quality_trusted)): ?>
                        <ul style="list-style:none; margin:0; padding:0; display:flex; flex-direction:column; gap:8px;">
                            <?php foreach ($product_quality_trusted as $item): ?>
                                <li style="padding:8px; border:1px solid #dcfce7; border-radius:8px; background:#f0fdf4;">
                                    <div style="font-weight:600;"><?php echo htmlspecialchars((string) ($item['part_name'] ?? 'Product')); ?></div>
                                    <div style="font-size:12px; color:#166534; margin-top:4px;"><?php echo number_format((float) ($item['avg_rating'] ?? 0), 1); ?>/5 · <?php echo number_format((int) ($item['total_reviews'] ?? 0)); ?> reviews</div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p style="margin:0; color:#64748b; font-size:13px;">Trusted products will appear after consistent positive reviews.</p>
                    <?php endif; ?>
                </div>

                <div>
                    <h4 style="margin:0 0 8px 0; color:#991b1b;">Low Performing</h4>
                    <?php if (!empty($product_quality_low)): ?>
                        <ul style="list-style:none; margin:0; padding:0; display:flex; flex-direction:column; gap:8px;">
                            <?php foreach ($product_quality_low as $item): ?>
                                <li style="padding:8px; border:1px solid #fee2e2; border-radius:8px; background:#fff1f2;">
                                    <div style="font-weight:600;"><?php echo htmlspecialchars((string) ($item['part_name'] ?? 'Product')); ?></div>
                                    <div style="font-size:12px; color:#991b1b; margin-top:4px;"><?php echo number_format((float) ($item['avg_rating'] ?? 0), 1); ?>/5 · <?php echo number_format((int) ($item['total_reviews'] ?? 0)); ?> reviews</div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p style="margin:0; color:#64748b; font-size:13px;">No low-performing product flags at this time.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div>
</div>

<?php include __DIR__ . '/../../../includes/footer.php'; ?>
