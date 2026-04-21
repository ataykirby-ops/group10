<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../../../config/db.php';
require_once __DIR__ . '/../../../config/helpers.php';
require_once __DIR__ . '/../../../includes/rbac.php';

require_login();
require_page_permission_key('customers.view');

$action = $_GET['action'] ?? 'list';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? ($_GET['action'] ?? 'list');

    if ($action === 'add' || $action === 'edit') {
        require_permission_key('customers.manage');
    }

    if ($action === 'add' || $action === 'edit') {
        $customer_id = $_POST['customer_id'] ?? null;
        $customer_name = sanitize_input($_POST['customer_name']);
        $email = sanitize_input($_POST['email']);
        $phone = sanitize_input($_POST['phone']);
        $shop_id = intval($_POST['shop_id'] ?? 0);
        $address = sanitize_input($_POST['address'] ?? '');
        $city = sanitize_input($_POST['city']);
        $notes = sanitize_input($_POST['notes'] ?? '');

        if ($action === 'add') {
            $stmt = $conn->prepare("
                INSERT INTO customers (customer_name, email, phone, shop_id, address, city, total_orders, total_spent, status)
                VALUES (?, ?, ?, ?, ?, ?, 0, 0, 'active')
            ");
            $stmt->bind_param("sssiss", $customer_name, $email, $phone, $shop_id, $address, $city);

            if ($stmt->execute()) {
                log_audit('create', 'customers', $stmt->insert_id, null, ['customer_name' => $customer_name, 'email' => $email]);
                $_SESSION['toast'] = ['type' => 'success', 'message' => 'Customer added successfully'];
                header('Location: ?action=list');
                exit;
            } else {
                $_SESSION['toast'] = ['type' => 'error', 'message' => 'Error adding customer: ' . $stmt->error];
            }
        } else if ($action === 'edit' && $customer_id) {
            $stmt = $conn->prepare("
                UPDATE customers 
                SET customer_name = ?, email = ?, phone = ?, shop_id = ?, address = ?, city = ?
                WHERE id = ?
            ");
            $stmt->bind_param("sssissi", $customer_name, $email, $phone, $shop_id, $address, $city, $customer_id);

            if ($stmt->execute()) {
                log_audit('update', 'customers', $customer_id, null, ['customer_name' => $customer_name, 'email' => $email]);
                $_SESSION['toast'] = ['type' => 'success', 'message' => 'Customer updated successfully'];
                header('Location: ?action=list');
                exit;
            } else {
                $_SESSION['toast'] = ['type' => 'error', 'message' => 'Error updating customer: ' . $stmt->error];
            }
        }
    }
}

if (isset($_POST['delete_id'])) {
    require_permission_key('customers.manage');
    $delete_id = intval($_POST['delete_id']);

    $conn->begin_transaction();
    try {
        $stmt1 = $conn->prepare("UPDATE orders SET customer_id = NULL WHERE customer_id = ?");
        $stmt1->bind_param("i", $delete_id);
        $stmt1->execute();
        $stmt1->close();

        $stmt2 = $conn->prepare("UPDATE service_history SET customer_id = NULL WHERE customer_id = ?");
        $stmt2->bind_param("i", $delete_id);
        $stmt2->execute();
        $stmt2->close();

        $stmt = $conn->prepare("DELETE FROM customers WHERE id = ?");
        $stmt->bind_param("i", $delete_id);

        if ($stmt->execute()) {
            log_audit('delete', 'customers', $delete_id, null, ['action' => 'deleted']);
            $conn->commit();
            $_SESSION['toast'] = ['type' => 'success', 'message' => 'Customer deleted successfully. Linked records have been preserved (unlinked).'];
        } else {
            throw new Exception($stmt->error);
        }
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['toast'] = ['type' => 'error', 'message' => 'Error deleting customer: ' . $e->getMessage()];
    }
    header('Location: ?action=list');
    exit;
}

$stmt = $conn->prepare("
    SELECT c.*, s.shop_name
    FROM customers c
    LEFT JOIN shops s ON c.shop_id = s.id
    ORDER BY c.customer_name
");
$stmt->execute();
$customers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$edit_customer = null;
$customer_orders = [];
if (($action === 'edit' || $action === 'view') && isset($_GET['id'])) {
    $customer_id = intval($_GET['id']);
    $stmt = $conn->prepare("SELECT c.*, s.shop_name FROM customers c LEFT JOIN shops s ON c.shop_id = s.id WHERE c.id = ?");
    $stmt->bind_param("i", $customer_id);
    $stmt->execute();
    $edit_customer = $stmt->get_result()->fetch_assoc();

    $orders_stmt = $conn->prepare("SELECT * FROM orders WHERE customer_id = ? ORDER BY order_date DESC");
    $orders_stmt->bind_param("i", $customer_id);
    $orders_stmt->execute();
    $customer_orders = $orders_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

$shops_stmt = $conn->prepare("SELECT id, shop_name FROM shops WHERE status = 'active' ORDER BY shop_name");
$shops_stmt->execute();
$shops = $shops_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<?php
$page_title = "Customers - Cavite Auto Supplies & Services";
include __DIR__ . '/../../../includes/header.php';
include __DIR__ . '/../../../includes/sidebar.php';
?>

<style>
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
    }

    .customers-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    .customer-card {
        background: white;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        border-left: 4px solid #1a3a5c;
        transition: all 0.3s;
    }

    .customer-card:hover {
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        transform: translateY(-2px);
    }

    .customer-name {
        font-size: 16px;
        font-weight: 600;
        color: var(--text-primary, #1a2332);
        margin-bottom: 8px;
    }

    .customer-info {
        font-size: 13px;
        color: var(--text-secondary, #a0aec0);
        margin: 5px 0;
    }

    .customer-stats {
        display: flex;
        gap: 15px;
        margin: 12px 0;
        padding: 12px 0;
        border-top: 1px solid #e2e8f0;
        border-bottom: 1px solid #e2e8f0;
    }

    .stat {
        text-align: center;
        flex: 1;
    }

    .stat-value {
        font-size: 16px;
        font-weight: 700;
        color: #1a3a5c;
    }

    .stat-label {
        font-size: 11px;
        color: var(--text-secondary, #a0aec0);
        text-transform: uppercase;
    }

    .customer-actions {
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
        max-width: 500px;
        width: 90%;
        max-height: 80vh;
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

    .customer-detail {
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

    .detail-label {
        color: var(--text-secondary, #a0aec0);
        font-weight: 600;
    }

    table {
        width: 100%;
        border-collapse: collapse;
    }

    th {
        background: #f5f7fa;
        padding: 12px;
        text-align: left;
        font-weight: 600;
        color: var(--text-primary, #1a2332);
        border-bottom: 2px solid #e2e8f0;
    }

    td {
        padding: 12px;
        border-bottom: 1px solid #e2e8f0;
    }

    @media (max-width: 768px) {
        .customers-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="main-content">
    <?php include __DIR__ . '/../../../includes/topbar.php'; ?>

    <div class="page-content">
        <div class="page-header">
            <h1><i class="fas fa-users" style="color:#1a3a5c;"></i> Customer Database</h1>
        </div>

        <?php if ($action === 'list') { ?>
            <div class="controls">
                <button class="btn" onclick="openAddModal()"><i class="fas fa-plus"></i> Add Customer</button>
            </div>

            <div class="customers-grid">
                <?php foreach ($customers as $customer) { ?>
                    <div class="customer-card">
                        <div class="customer-name"><i class="fas fa-user"></i> <?php echo htmlspecialchars($customer['customer_name']); ?></div>
                        <div class="customer-info"><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($customer['email'] ?? 'N/A'); ?></div>
                        <div class="customer-info"><i class="fas fa-phone"></i> <?php echo htmlspecialchars($customer['phone'] ?? 'N/A'); ?></div>
                        <div class="customer-info"><i class="fas fa-store"></i> <?php echo htmlspecialchars($customer['shop_name'] ?? 'No Shop'); ?></div>
                        <div class="customer-info"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($customer['city'] ?? 'N/A'); ?></div>

                        <div class="customer-stats">
                            <div class="stat">
                                <div class="stat-value"><?php echo $customer['total_orders']; ?></div>
                                <div class="stat-label">Orders</div>
                            </div>
                            <div class="stat">
                                <div class="stat-value">₱<?php echo number_format($customer['total_spent'], 0); ?></div>
                                <div class="stat-label">Spent</div>
                            </div>
                        </div>

                        <div class="customer-actions">
                            <a href="?action=view&id=<?php echo $customer['id']; ?>" class="btn btn-sm"
                                style="flex: 1;">View</a>
                            <button class="btn btn-sm btn-secondary" style="flex: 1;"
                                onclick="editCustomer(<?php echo $customer['id']; ?>)">Edit</button>
                            <button class="btn btn-sm btn-danger"
                                onclick="deleteCustomer(<?php echo $customer['id']; ?>)">Delete</button>
                        </div>
                    </div>
                <?php } ?>
            </div>

        <?php } elseif ($action === 'view' && $edit_customer) { ?>
            <div class="customer-detail">
                <div style="margin-bottom: 20px;">
                    <a href="?action=list" class="btn btn-secondary">← Back to Customers</a>
                </div>

                <h2 style="margin-bottom: 20px;"><i class="fas fa-user"></i> <?php echo htmlspecialchars($edit_customer['customer_name']); ?></h2>

                <div class="detail-section">
                    <h3><i class="fas fa-id-card"></i> Personal Information</h3>
                    <div class="detail-row">
                        <span class="detail-label">Email:</span>
                        <span><?php echo htmlspecialchars($edit_customer['email'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Phone:</span>
                        <span><?php echo htmlspecialchars($edit_customer['phone'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Address:</span>
                        <span><?php echo htmlspecialchars($edit_customer['address'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">City:</span>
                        <span><?php echo htmlspecialchars($edit_customer['city'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Shop:</span>
                        <span><?php echo htmlspecialchars($edit_customer['shop_name'] ?? 'Not assigned'); ?></span>
                    </div>
                </div>

                <div class="detail-section">
                    <h3><i class="fas fa-chart-bar"></i> Statistics</h3>
                    <div class="detail-row">
                        <span class="detail-label">Total Orders:</span>
                        <span><?php echo $edit_customer['total_orders']; ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Total Spent:</span>
                        <span
                            style="color: #28a745; font-weight: 700;">₱<?php echo number_format($edit_customer['total_spent'], 2); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Status:</span>
                        <span
                            style="background: #d4edda; color: #155724; padding: 4px 8px; border-radius: 4px;">Active</span>
                    </div>
                </div>

                <?php if (!empty($edit_customer['notes'])) { ?>
                    <div class="detail-section">
                        <h3><i class="fas fa-sticky-note"></i> Notes</h3>
                        <div class="detail-row">
                            <span><?php echo htmlspecialchars($edit_customer['notes']); ?></span>
                        </div>
                    </div>
                <?php } ?>

                <?php if (count($customer_orders) > 0) { ?>
                    <div class="detail-section">
                        <h3><i class="fas fa-shopping-cart"></i> Order History</h3>
                        <table>
                            <thead>
                                <tr>
                                    <th>Order #</th>
                                    <th>Date</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($customer_orders as $order) { ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($order['order_number']); ?></td>
                                        <td><?php echo $order['order_date']; ?></td>
                                        <td style="color: #28a745; font-weight: 600;">
                                            ₱<?php echo number_format($order['total_amount'], 2); ?></td>
                                        <td><span
                                                style="background: <?php echo ($order['status'] === 'completed' ? '#d4edda' : '#fff3cd'); ?>; color: <?php echo ($order['status'] === 'completed' ? '#155724' : '#856404'); ?>; padding: 4px 8px; border-radius: 4px;"><?php echo ucfirst($order['status']); ?></span>
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                <?php } else { ?>
                    <div class="detail-section">
                        <h3><i class="fas fa-shopping-cart"></i> Order History</h3>
                        <p style="text-align: center; color: #a0aec0; padding: 20px;">No orders yet</p>
                    </div>
                <?php } ?>

                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <button class="btn" style="flex: 1;" onclick="editCustomer(<?php echo $edit_customer['id']; ?>)"><i class="fas fa-edit"></i> Edit
                        Customer</button>
                    <form method="POST" style="flex: 1;">
                        <input type="hidden" name="delete_id" value="<?php echo $edit_customer['id']; ?>">
                        <button type="submit" class="btn btn-danger" style="width: 100%;"
                            onclick="return confirm('Delete this customer?');"><i class="fas fa-trash"></i> Delete</button>
                    </form>
                </div>
            </div>

        <?php } ?>
    </div>

    <div id="customerModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h2 class="modal-title">Customer Information</h2>

            <form id="customerForm" method="POST">
                <input type="hidden" name="customer_id" id="customer_id">
                <input type="hidden" name="action" id="form_action" value="add">

                <div class="form-group">
                    <label for="customer_name">Customer Name *</label>
                    <input type="text" id="customer_name" name="customer_name" required>
                </div>

                <div class="form-group">
                    <label for="email">Email Address *</label>
                    <input type="email" id="email" name="email" required>
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number *</label>
                    <input type="text" id="phone" name="phone" required>
                </div>

                <div class="form-group">
                    <label for="shop_id">Associated Shop</label>
                    <select id="shop_id" name="shop_id">
                        <option value="">Select Shop</option>
                        <?php foreach ($shops as $shop) { ?>
                            <option value="<?php echo $shop['id']; ?>"><?php echo htmlspecialchars($shop['shop_name']); ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="address">Address</label>
                    <input type="text" id="address" name="address">
                </div>

                <div class="form-group">
                    <label for="city">City *</label>
                    <input type="text" id="city" name="city" value="Cavite" required>
                </div>

                <div class="form-group">
                    <label for="notes">Notes</label>
                    <textarea id="notes" name="notes" rows="3"></textarea>
                </div>

                <div class="modal-buttons">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Customer</button>
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const customersData = <?php echo json_encode($customers); ?>;

        function openAddModal() {
            document.getElementById('form_action').value = 'add';
            document.getElementById('customerForm').reset();
            document.getElementById('customerModal').classList.add('active');
        }

        function editCustomer(customerId) {
            const customer = customersData.find(c => c.id == customerId);
            if (customer) {
                document.getElementById('form_action').value = 'edit';
                document.getElementById('customer_id').value = customer.id;
                document.getElementById('customer_name').value = customer.customer_name;
                document.getElementById('email').value = customer.email;
                document.getElementById('phone').value = customer.phone;
                document.getElementById('shop_id').value = customer.shop_id || '';
                document.getElementById('address').value = customer.address || '';
                document.getElementById('city').value = customer.city;
                document.getElementById('notes').value = customer.notes || '';
                document.getElementById('customerModal').classList.add('active');
            }
        }

        function closeModal() {
            document.getElementById('customerModal').classList.remove('active');
        }

        function deleteCustomer(customerId) {
            if (confirm('Are you sure you want to delete this customer?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = '<input type="hidden" name="delete_id" value="' + customerId + '">';
                document.body.appendChild(form);
                form.submit();
            }
        }

        window.onclick = function (event) {
            const modal = document.getElementById('customerModal');
            if (event.target === modal) {
                modal.classList.remove('active');
        }
        }
    </script>

</div>

<?php include __DIR__ . '/../../../includes/footer.php'; ?>
