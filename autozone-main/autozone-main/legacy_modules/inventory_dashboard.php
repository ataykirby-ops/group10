<?php
require_once __DIR__ . '/../includes/admin_auth.php';
require_admin('inventory.view');

$page_title = 'Inventory Dashboard';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>
<div class="main-content">
    <?php include __DIR__ . '/../includes/topbar.php'; ?>
    <div class="page-content">
        <div class="page-header">
            <h1>Inventory Dashboard</h1>
        </div>

        <div class="card" style="max-width: 720px;">
            <ul style="margin-left: 18px; line-height: 1.8;">
                <li><a href="supplies/index.php">Products</a></li>
                <li><a href="inventory_requests.php">Stock Requests</a></li>
                <li><a href="inventory_transactions.php">Transactions</a></li>
            </ul>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

