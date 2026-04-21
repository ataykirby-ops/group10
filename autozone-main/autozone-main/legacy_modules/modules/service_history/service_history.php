<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../../../config/db.php';
require_once __DIR__ . '/../../../config/helpers.php';
require_once __DIR__ . '/../../../includes/rbac.php';

require_login();
require_page_permission_key('service_history.view');

$action = $_GET['action'] ?? 'list';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? ($_GET['action'] ?? 'list');

    if ($action === 'add' || $action === 'edit') {
        require_permission_key('service_history.manage');
    }

    if ($action === 'add' || $action === 'edit') {
        $service_id = $_POST['service_id'] ?? null;
        $shop_id = intval($_POST['shop_id']);
        $customer_id = intval($_POST['customer_id'] ?? 0);
        $customer_id = intval($_POST['customer_id'] ?? 0);
        $fk_service_id = intval($_POST['selected_service_id']); // Foreign Key to auto_services
        $service_date = sanitize_input($_POST['service_date']);
        $technician = sanitize_input($_POST['technician']);
        $description = sanitize_input($_POST['description']);
        $entered_cost = floatval($_POST['cost'] ?? 0); 
        $notes = sanitize_input($_POST['notes'] ?? '');
        $vehicle_info = sanitize_input($_POST['vehicle_info'] ?? '');

        validate_csrf_token();

        $parts_used = $_POST['parts'] ?? []; 
        $parts_qty = $_POST['parts_qty'] ?? []; 

        $parts_cost = 0;
        $parts_summary = [];
        $stock_error = false;

       
        if ($action === 'add') { 
            foreach ($parts_used as $idx => $supply_id) {
                if (!empty($supply_id)) {
                    $qty = intval($parts_qty[$idx]);
                    if ($qty > 0) {
                        $p_stmt = $conn->prepare("SELECT part_name, unit_price, quantity FROM auto_supplies WHERE id = ?");
                        $p_stmt->bind_param("i", $supply_id);
                        $p_stmt->execute();
                        $part = $p_stmt->get_result()->fetch_assoc();
                        $p_stmt->close();

                        if ($part) {
                            if ($part['quantity'] < $qty) {
                                $stock_error = true;
                                $_SESSION['toast'] = ['type' => 'error', 'message' => "Insufficient stock for {$part['part_name']}. Available: {$part['quantity']}"];
                                break;
                            }
                            $parts_cost += ($part['unit_price'] * $qty);
                            $parts_summary[] = [
                                'id' => $supply_id,
                                'name' => $part['part_name'],
                                'qty' => $qty,
                                'price' => $part['unit_price'],
                                'old_qty' => $part['quantity']
                            ];
                        }
                    }
                }
            }
        }

        if (!$stock_error) {
            $total_cost = $entered_cost + $parts_cost;
            $full_description = $description;

            if (!empty($parts_summary)) {
                $full_description .= "\n\n[Parts Used]:";
                foreach ($parts_summary as $p) {
                    $full_description .= "\n- {$p['name']} x{$p['qty']} (@ ₱" . number_format($p['price'], 2) . ")";
                }
                $full_description .= "\n[Parts Total]: ₱" . number_format($parts_cost, 2);
            }

            if ($action === 'add') {
                $conn->begin_transaction();
                try {
                    $stmt = $conn->prepare("
                        INSERT INTO service_history (shop_id, customer_id, service_id, service_date, technician, description, cost, notes, vehicle_info)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->bind_param("iiisssdss", $shop_id, $customer_id, $fk_service_id, $service_date, $technician, $full_description, $total_cost, $notes, $vehicle_info);

                    if (!$stmt->execute()) {
                        throw new Exception($stmt->error);
                    }

                    $new_service_id = $stmt->insert_id;

                    foreach ($parts_summary as $p) {
                        $lock_stmt = $conn->prepare("SELECT quantity FROM auto_supplies WHERE id = ? FOR UPDATE");
                        $lock_stmt->bind_param("i", $p['id']);
                        $lock_stmt->execute();
                        $lock_res = $lock_stmt->get_result()->fetch_assoc();
                        $current_qty = $lock_res['quantity'];
                        $lock_stmt->close();

                        if ($current_qty < $p['qty']) {
                            throw new Exception("Insufficient stock for {$p['name']} during processing.");
                        }

                        $new_qty = $current_qty - $p['qty'];
                        $upd_stmt = $conn->prepare("UPDATE auto_supplies SET quantity = ? WHERE id = ?");
                        $upd_stmt->bind_param("ii", $new_qty, $p['id']);
                        $upd_stmt->execute();
                        $upd_stmt->close();

                        if (function_exists('log_inventory_transaction')) {
                            log_inventory_transaction($p['id'], 'USAGE', -$p['qty'], "Used in Service #{$new_service_id}", $current_qty, $new_qty);
                        }
                    }

                    log_audit('create', 'service_history', $new_service_id, null, ['service_id' => $fk_service_id, 'shop_id' => $shop_id]);
                    $conn->commit();
                    $_SESSION['toast'] = ['type' => 'success', 'message' => 'Service record created and inventory updated.'];
                    header('Location: ?action=list');
                    exit;
                } catch (Exception $e) {
                    $conn->rollback();
                    $_SESSION['toast'] = ['type' => 'error', 'message' => 'Error processed service: ' . $e->getMessage()];
                }
            } else if ($action === 'edit' && $service_id) {
                
                $stmt = $conn->prepare("
                    UPDATE service_history 
                    SET shop_id = ?, customer_id = ?, service_id = ?, service_date = ?, technician = ?, 
                        description = ?, cost = ?, notes = ?, vehicle_info = ?
                    WHERE id = ?
                ");
                $stmt->bind_param("iiisssdssi", $shop_id, $customer_id, $fk_service_id, $service_date, $technician, $description, $entered_cost, $notes, $vehicle_info, $service_id);

                if ($stmt->execute()) {
                    log_audit('update', 'service_history', $service_id, null, ['service_id' => $fk_service_id]);
                    $_SESSION['toast'] = ['type' => 'success', 'message' => 'Service record updated successfully'];
                    header('Location: ?action=list');
                    exit;
                } else {
                    $_SESSION['toast'] = ['type' => 'error', 'message' => 'Error updating service record: ' . $stmt->error];
                }
            }
        }
    }
}

if (isset($_POST['delete_id'])) {
    require_permission_key('service_history.manage');
    $delete_id = intval($_POST['delete_id']);
    $stmt = $conn->prepare("DELETE FROM service_history WHERE id = ?");
    $stmt->bind_param("i", $delete_id);

    if ($stmt->execute()) {
        log_audit('delete', 'service_history', $delete_id, null, ['action' => 'deleted']);
        $_SESSION['toast'] = ['type' => 'success', 'message' => 'Service record deleted successfully'];
    }
    header('Location: ?action=list');
    exit;
}

$stmt = $conn->prepare("
    SELECT sh.*, s.shop_name, asvc.service_type
    FROM service_history sh
    LEFT JOIN shops s ON sh.shop_id = s.id
    LEFT JOIN auto_services asvc ON sh.service_id = asvc.id
    ORDER BY sh.service_date DESC
");
$stmt->execute();
$services = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$edit_service = null;
if (($action === 'edit' || $action === 'view') && isset($_GET['id'])) {
    $service_id = intval($_GET['id']);
    $stmt = $conn->prepare("
        SELECT sh.*, s.shop_name, c.customer_name, asvc.service_type
        FROM service_history sh
        LEFT JOIN shops s ON sh.shop_id = s.id
        LEFT JOIN customers c ON sh.customer_id = c.id
        LEFT JOIN auto_services asvc ON sh.service_id = asvc.id
        WHERE sh.id = ?
    ");
    $stmt->bind_param("i", $service_id);
    $stmt->execute();
    $edit_service = $stmt->get_result()->fetch_assoc();
}

$shops_stmt = $conn->prepare("SELECT id, shop_name FROM shops WHERE status = 'active' ORDER BY shop_name");
$shops_stmt->execute();
$shops = $shops_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$customers_stmt = $conn->prepare("SELECT id, customer_name FROM customers ORDER BY customer_name");
$customers_stmt->execute();
$customers = $customers_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$auto_services_stmt = $conn->prepare("SELECT id, service_type, price FROM auto_services ORDER BY service_type");
$auto_services_stmt->execute();
$auto_services = $auto_services_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$supplies_stmt = $conn->prepare("SELECT id, part_name, unit_price, quantity FROM auto_supplies WHERE status = 'active' AND quantity > 0 ORDER BY part_name");
$supplies_stmt->execute();
$supplies = $supplies_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$total_services = count($services);
$total_revenue = array_sum(array_column($services, 'cost'));
$avg_cost = $total_services > 0 ? $total_revenue / $total_services : 0;
?>

<?php
$page_title = "Service History - Cavite Auto Supplies & Services";
include __DIR__ . '/../../../includes/header.php';
include __DIR__ . '/../../../includes/sidebar.php';
?>

<style>
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
        margin-bottom: 30px;
    }

    .stat-card {
        background: white;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        border-left: 4px solid #1a3a5c;
    }

    .stat-label {
        font-size: 12px;
        color: var(--text-secondary, #a0aec0);
        text-transform: uppercase;
        margin-bottom: 8px;
        font-weight: 600;
    }

    .stat-value {
        font-size: 24px;
        font-weight: 700;
        color: var(--text-primary, #1a2332);
    }

    .controls {
        margin-bottom: 30px;
    }

    .btn {
        padding: 10px 20px;
        background: #1a3a5c;
        color: white;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        font-weight: 600;
        transition: all 0.3s;
    }

    .btn:hover {
        background: #2d5a8c;
        transform: translateY(-2px);
    }

    .btn-secondary {
        background: #6c757d;
        flex: 1;
    }

    .btn-secondary:hover {
        background: #5a6268;
    }

    .btn-danger {
        background: #dc3545;
    }

    .btn-danger:hover {
        background: #c82333;
    }

    .btn-sm {
        padding: 6px 12px;
        font-size: 12px;
        width: 100%;
    }

    .services-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    .service-card {
        background: white;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        border-left: 4px solid #17a2b8;
        transition: all 0.3s;
    }

    .service-card:hover {
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        transform: translateY(-2px);
    }

    .service-type {
        font-size: 16px;
        font-weight: 600;
        color: var(--text-primary, #1a2332);
        margin-bottom: 8px;
    }

    .service-info {
        font-size: 13px;
        color: var(--text-secondary, #a0aec0);
        margin: 5px 0;
    }

    .service-cost {
        font-size: 18px;
        font-weight: 700;
        color: #28a745;
        margin: 10px 0;
    }

    .service-actions {
        display: flex;
        gap: 8px;
        margin-top: 12px;
    }

    .modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.5);
        z-index: 1000;
        align-items: center;
        justify-content: center;
    }

    .modal.active {
        display: flex;
    }

    .modal-content {
        background: white;
        padding: 30px;
        border-radius: 10px;
        max-width: 700px;
        width: 90%;
        max-height: 85vh;
        overflow-y: auto;
    }

    .form-group {
        margin-bottom: 20px;
    }

    label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: var(--text-primary, #1a2332);
        font-size: 14px;
    }

    input,
    select,
    textarea {
        width: 100%;
        padding: 10px;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        font-family: inherit;
        font-size: 14px;
    }

    input:focus,
    select:focus,
    textarea:focus {
        outline: none;
        border-color: #1a3a5c;
        box-shadow: 0 0 0 3px rgba(26, 58, 92, 0.1);
    }

    .modal-buttons {
        display: flex;
        gap: 10px;
        margin-top: 20px;
    }

    .btn-primary {
        background: #1a3a5c;
        flex: 1;
    }

    .close {
        float: right;
        font-size: 28px;
        font-weight: bold;
        cursor: pointer;
        color: #a0aec0;
    }

    .close:hover {
        color: #1a2332;
    }

    .modal-title {
        margin-bottom: 20px;
        color: var(--text-primary, #1a2332);
    }

    .service-detail {
        background: white;
        padding: 30px;
        border-radius: 10px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    }

    .detail-section {
        margin-bottom: 25px;
    }

    .detail-section h3 {
        color: var(--text-primary, #1a2332);
        margin-bottom: 15px;
        border-bottom: 2px solid #e2e8f0;
        padding-bottom: 10px;
    }

    .detail-row {
        display: flex;
        justify-content: space-between;
        padding: 8px 0;
        border-bottom: 1px solid #f0f0f0;
    }

    .detail-desc {
        white-space: pre-wrap;
        line-height: 1.6;
        color: #4a5568;
    }

    .detail-label {
        color: var(--text-secondary, #a0aec0);
        font-weight: 600;
    }

    .parts-container {
        border: 1px solid #e2e8f0;
        padding: 15px;
        border-radius: 6px;
        background: #f8fafc;
    }

    .part-row {
        display: flex;
        gap: 10px;
        margin-bottom: 10px;
    }

    @media (max-width: 768px) {
        .services-grid {
            grid-template-columns: 1fr;
        }

        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }

        .part-row {
            flex-direction: column;
        }
    }
</style>

<!-- Main Content -->
<div class="main-content">
    <?php include __DIR__ . '/../../../includes/topbar.php'; ?>

    <!-- Page Content -->
    <div class="page-content">
        <div class="page-header">
            <h1><i class="fas fa-history" style="color:#1a3a5c;"></i> Service History Tracking</h1>
        </div>

        <?php if (isset($_SESSION['toast'])): ?>
            <div style="background: <?php echo $_SESSION['toast']['type'] === 'success' ? '#d4edda' : '#f8d7da'; ?>; 
                    color: <?php echo $_SESSION['toast']['type'] === 'success' ? '#155724' : '#721c24'; ?>; 
                    padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                <?php echo $_SESSION['toast']['message']; ?>
            </div>
            <?php unset($_SESSION['toast']); endif; ?>

        <?php if ($action === 'list') { ?>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-label">Total Services</div>
                    <div class="stat-value"><?php echo $total_services; ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Total Revenue</div>
                    <div class="stat-value">₱<?php echo number_format($total_revenue, 0); ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Average Cost</div>
                    <div class="stat-value">₱<?php echo number_format($avg_cost, 0); ?></div>
                </div>
            </div>

            <div class="controls">
                <button class="btn" onclick="openAddModal()"><i class="fas fa-plus"></i> Record Service</button>
            </div>

            <div class="services-grid">
                <?php foreach ($services as $service) { ?>
                    <div class="service-card">
                        <div class="service-type"><i class="fas fa-wrench"></i> <?php echo htmlspecialchars($service['service_type']); ?></div>
                        <div class="service-info"><i class="fas fa-store"></i> <?php echo htmlspecialchars($service['shop_name'] ?? 'N/A'); ?></div>
                        <div class="service-info"><i class="fas fa-user"></i> <?php echo htmlspecialchars($service['customer_name'] ?? 'N/A'); ?></div>
                        <div class="service-info"><i class="fas fa-hard-hat"></i> <?php echo htmlspecialchars($service['technician']); ?></div>
                        <div class="service-info"><i class="fas fa-calendar-alt"></i> <?php echo $service['service_date']; ?></div>
                        <div class="service-info"><i class="fas fa-car"></i> <?php echo htmlspecialchars($service['vehicle_info'] ?? 'N/A'); ?></div>
                        <div class="service-cost">₱<?php echo number_format($service['cost'], 2); ?></div>
                        <div class="service-actions">
                            <a href="?action=view&id=<?php echo $service['id']; ?>" class="btn btn-sm" style="flex: 1;">View</a>
                            <button class="btn btn-sm btn-secondary" style="flex: 1;"
                                onclick="editService(<?php echo $service['id']; ?>)">Edit</button>
                            <button class="btn btn-sm btn-danger"
                                onclick="deleteService(<?php echo $service['id']; ?>)">Delete</button>
                        </div>
                    </div>
                <?php } ?>
            </div>

        <?php } elseif ($action === 'view' && $edit_service) { ?>
            <div class="service-detail">
                <div style="margin-bottom: 20px;">
                    <a href="?action=list" class="btn btn-secondary">← Back to Services</a>
                </div>

                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
                    <h2 style="margin:0;"><i class="fas fa-wrench"></i> <?php echo htmlspecialchars($edit_service['service_type']); ?></h2>
                    <span
                        style="font-size:24px; font-weight:700; color:#28a745;">₱<?php echo number_format($edit_service['cost'], 2); ?></span>
                </div>

                <div class="detail-section">
                    <h3><i class="fas fa-info-circle"></i> Service Information</h3>
                    <div class="detail-row">
                        <span class="detail-label">Service Date:</span>
                        <span><?php echo $edit_service['service_date']; ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Shop:</span>
                        <span><?php echo htmlspecialchars($edit_service['shop_name'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Customer:</span>
                        <span><?php echo htmlspecialchars($edit_service['customer_name'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Technician:</span>
                        <span><?php echo htmlspecialchars($edit_service['technician']); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Vehicle:</span>
                        <span><?php echo htmlspecialchars($edit_service['vehicle_info'] ?? 'N/A'); ?></span>
                    </div>
                </div>

                <div class="detail-section">
                    <h3><i class="fas fa-clipboard"></i> Description & Parts</h3>
                    <div class="detail-desc"><?php echo htmlspecialchars($edit_service['description']); ?></div>
                </div>

                <?php if (!empty($edit_service['notes'])) { ?>
                    <div class="detail-section">
                        <h3><i class="fas fa-thumbtack"></i> Notes</h3>
                        <div class="detail-desc"><?php echo htmlspecialchars($edit_service['notes']); ?></div>
                    </div>
                <?php } ?>

                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <button class="btn" style="flex: 1;" onclick="editService(<?php echo $edit_service['id']; ?>)"><i class="fas fa-edit"></i> Edit
                        Service</button>
                    <form method="POST" style="flex: 1;">
                        <input type="hidden" name="delete_id" value="<?php echo $edit_service['id']; ?>">
                        <button type="submit" class="btn btn-danger" style="width: 100%;"
                            onclick="return confirm('Delete this service record?');"><i class="fas fa-trash"></i> Delete</button>
                    </form>
                </div>
            </div>

        <?php } ?>
    </div>

    <!-- Add/Edit Modal -->
    <div id="serviceModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h2 class="modal-title">Service Record</h2>

            <form id="serviceForm" method="POST">
                <input type="hidden" name="service_id" id="service_id">
                <input type="hidden" name="action" id="form_action" value="add">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">

                <div class="form-group">
                    <label for="shop_id">Shop *</label>
                    <select id="shop_id" name="shop_id" required>
                        <option value="">Select Shop</option>
                        <?php foreach ($shops as $shop) { ?>
                            <option value="<?php echo $shop['id']; ?>"><?php echo htmlspecialchars($shop['shop_name']); ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="customer_id">Customer</label>
                    <select id="customer_id" name="customer_id">
                        <option value="">Select Customer</option>
                        <?php foreach ($customers as $customer) { ?>
                            <option value="<?php echo $customer['id']; ?>">
                                <?php echo htmlspecialchars($customer['customer_name']); ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="selected_service_id">Service Type *</label>
                    <select id="selected_service_id" name="selected_service_id" required>
                        <option value="">Select Service Type</option>
                        <?php foreach ($auto_services as $svc) { ?>
                            <option value="<?php echo $svc['id']; ?>" data-price="<?php echo $svc['price'] ?? 0; ?>">
                                <?php echo htmlspecialchars($svc['service_type']); ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="service_date">Service Date *</label>
                    <input type="date" id="service_date" name="service_date" value="<?php echo date('Y-m-d'); ?>"
                        required>
                </div>

                <div class="form-group">
                    <label for="technician">Technician Name *</label>
                    <input type="text" id="technician" name="technician" required>
                </div>

                <div class="form-group">
                    <label for="vehicle_info">Vehicle Information</label>
                    <input type="text" id="vehicle_info" name="vehicle_info"
                        placeholder="e.g., 2020 Honda Civic - Plate ABC1234">
                </div>

                <div class="form-group">
                    <label for="description">Service Description *</label>
                    <textarea id="description" name="description" rows="3" required></textarea>
                </div>

                <div class="form-group" id="parts-section">
                    <label>Parts Used (Deducted from Inventory)</label>
                    <div class="parts-container">
                        <div id="parts-list">
                            <p style="font-size:12px; color:#666; margin-top:0;">Select parts used in this service.
                                Costs will be added automatically.</p>
                        </div>
                        <button type="button" class="btn btn-sm" onclick="addPartRow()"
                            style="margin-top:10px; width:auto; background:#6c757d;">+ Add Part</button>
                    </div>
                </div>

                <div class="form-group">
                    <label for="cost">Labor Cost (Service Fee) *</label>
                    <input type="number" id="cost" name="cost" step="0.01" value="0" required
                        onchange="updateTotalEstimate()">
                    <p id="total-estimate"
                        style="font-size:14px; color:#28a745; font-weight:bold; margin-top:5px; text-align:right;">Total
                        Estimated Bill: ₱0.00</p>
                </div>

                <div class="form-group">
                    <label for="notes">Additional Notes</label>
                    <textarea id="notes" name="notes" rows="2"></textarea>
                </div>

                <div class="modal-buttons">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Service Record</button>
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const servicesData = <?php echo json_encode($services); ?>;
        const suppliesData = <?php echo json_encode($supplies); ?>;

        function openAddModal() {
            document.getElementById('form_action').value = 'add';
            document.getElementById('serviceForm').reset();
            document.getElementById('service_date').value = new Date().toISOString().split('T')[0];
            document.getElementById('parts-section').style.display = 'block';
            document.getElementById('parts-list').innerHTML = ''; // Clear parts
            document.getElementById('total-estimate').innerText = 'Total Estimated Bill: ₱0.00';
            document.getElementById('serviceModal').classList.add('active');
        }

        function editService(serviceId) {
            const service = servicesData.find(s => s.id == serviceId);
            if (service) {
                document.getElementById('form_action').value = 'edit';
                document.getElementById('service_id').value = service.id;
                document.getElementById('shop_id').value = service.shop_id;
                document.getElementById('customer_id').value = service.customer_id || '';
                document.getElementById('selected_service_id').value = service.service_id;
                document.getElementById('service_date').value = service.service_date;
                document.getElementById('technician').value = service.technician;
                document.getElementById('vehicle_info').value = service.vehicle_info || '';
                document.getElementById('description').value = service.description;
                document.getElementById('cost').value = service.cost;
                document.getElementById('notes').value = service.notes || '';

                document.getElementById('parts-section').style.display = 'none';
                document.getElementById('total-estimate').innerText = 'Total Bill: ₱' + parseFloat(service.cost).toFixed(2);

                document.getElementById('serviceModal').classList.add('active');
            }
        }

        function closeModal() {
            document.getElementById('serviceModal').classList.remove('active');
        }

        function deleteService(serviceId) {
            if (confirm('Are you sure you want to delete this service record?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = '<input type="hidden" name="delete_id" value="' + serviceId + '">';
                document.body.appendChild(form);
                form.submit();
            }
        }

        function addPartRow() {
            const div = document.createElement('div');
            div.className = 'part-row';

            let options = '<option value="">Select Part...</option>';
            suppliesData.forEach(p => {
                options += `<option value="${p.id}" data-price="${p.unit_price}">
                    ${p.part_name} (₱${p.unit_price}) - Stock: ${p.quantity}
                </option>`;
            });

            div.innerHTML = `
                <select name="parts[]" class="item-part" style="flex:2;" onchange="updateTotalEstimate()">
                    ${options}
                </select>
                <input type="number" name="parts_qty[]" placeholder="Qty" min="1" value="1" style="flex:1;" onchange="updateTotalEstimate()">
                <button type="button" class="btn btn-danger btn-sm" onclick="this.parentElement.remove(); updateTotalEstimate();" style="flex:0.5;">X</button>
            `;

            document.getElementById('parts-list').appendChild(div);
        }

        function updateTotalEstimate() {
            let total = parseFloat(document.getElementById('cost').value) || 0;

            const partSelects = document.querySelectorAll('.item-part');
            const qtyInputs = document.querySelectorAll('input[name="parts_qty[]"]');

            partSelects.forEach((select, index) => {
                if (select.value) {
                    const price = parseFloat(select.options[select.selectedIndex].dataset.price) || 0;
                    const qty = parseFloat(qtyInputs[index].value) || 0;
                    total += (price * qty);
                }
            });

            document.getElementById('total-estimate').innerText = 'Total Estimated Bill: ₱' + total.toFixed(2);
        }

        window.onclick = function (event) {
            const modal = document.getElementById('serviceModal');
            if (event.target === modal) {
                modal.classList.remove('active');
            }
        }
    </script>
</div>

<?php include __DIR__ . '/../../../includes/footer.php'; ?>
