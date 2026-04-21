<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../../../config/db.php';
require_once __DIR__ . '/../../../config/helpers.php';
require_once __DIR__ . '/../../../includes/rbac.php';
require_once __DIR__ . '/../../../app/Core/Autoloader.php';

use App\Services\NotificationService;
use App\Services\OperationsIntegrationService;
use App\Services\OrderService;

require_login();
require_page_permission_key('orders.view');

$can_manage_orders = has_permission_key('orders.manage');

$order_transitions = [
    'pending' => ['confirmed', 'processing', 'cancelled'],
    'confirmed' => ['processing', 'ready_for_pickup', 'cancelled'],
    'processing' => ['ready_for_pickup', 'completed', 'cancelled'],
    'ready_for_pickup' => ['completed', 'cancelled'],
    'completed' => [],
    'cancelled' => [],
];

$action = $_GET['action'] ?? 'list';

// Handle JSON request for order items (for Edit Modal)
if ($action === 'get_items_json' && isset($_GET['id'])) {
    $order_id = intval($_GET['id']);
    $stmt = $conn->prepare("SELECT * FROM order_items WHERE order_id = ?");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    echo json_encode($items);
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? ($_GET['action'] ?? 'list');

    if ($action === 'add' || $action === 'edit') {
        require_permission_key('orders.manage');
    }

    // Create or Edit Order
    if ($action === 'add' || $action === 'edit') {
        $order_id = intval($_POST['order_id'] ?? 0);
        $customer_id = intval($_POST['customer_id']);
        $shop_id = intval($_POST['shop_id']);
        $order_date = sanitize_input($_POST['order_date']);
        $delivery_date = sanitize_input($_POST['delivery_date'] ?? '');
        $total_amount = floatval($_POST['total_amount'] ?? 0);
        $status = sanitize_input($_POST['status']);
        $notes = sanitize_input($_POST['notes'] ?? '');

        // Validate CSRF
        validate_csrf_token();

        // Generate order number
        if ($action === 'add') {
            $order_number = generate_order_number();
        } else {
            // For edit, fetch existing number or keep it
            $stmt_num = $conn->prepare("SELECT order_number FROM orders WHERE id = ?");
            $stmt_num->bind_param("i", $order_id);
            $stmt_num->execute();
            $res_num = $stmt_num->get_result()->fetch_assoc();
            $order_number = $res_num['order_number'];
        }

        // START TRANSACTION
        $conn->begin_transaction();

        try {
            if ($action === 'add') {
                $stmt = $conn->prepare("
                INSERT INTO orders (order_number, customer_id, shop_id, order_date, delivery_date, total_amount, status, notes)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
                $stmt->bind_param("siissdss", $order_number, $customer_id, $shop_id, $order_date, $delivery_date, $total_amount, $status, $notes);
            } else {
                // Edit Header Only for now (safest)
                $stmt = $conn->prepare("
                UPDATE orders 
                SET customer_id = ?, shop_id = ?, order_date = ?, delivery_date = ?, total_amount = ?, status = ?, notes = ?
                WHERE id = ?
            ");
                $stmt->bind_param("iissdssi", $customer_id, $shop_id, $order_date, $delivery_date, $total_amount, $status, $notes, $order_id);
            }

            if (!$stmt->execute()) {
                throw new Exception("Error creating order header: " . $stmt->error);
            }

            if ($action === 'add') {
                $order_id = $stmt->insert_id;
                log_audit('create', 'orders', $order_id, null, ['order_number' => $order_number]);
            } else {
                log_audit('update', 'orders', $order_id, null, ['order_number' => $order_number]);

                // Delete existing items to replace them (Simple Edit Strategy)
                $del_items = $conn->prepare("DELETE FROM order_items WHERE order_id = ?");
                $del_items->bind_param("i", $order_id);
                $del_items->execute();
            }

            // Proceed with adding items
            $supplies_input = $_POST['supplies'] ?? [];
            $quantities = $_POST['quantities'] ?? [];
            $unit_prices = $_POST['unit_prices'] ?? [];

            foreach ($supplies_input as $idx => $supply_id) {
                if (!empty($supply_id)) {
                    $qty = intval($quantities[$idx]);
                    $price = floatval($unit_prices[$idx]);
                    $subtotal = $qty * $price;

                    // Check stock specifically if order is completed
                    if ($status === 'completed') {
                        $check_stmt = $conn->prepare("SELECT quantity, part_name FROM auto_supplies WHERE id = ? FOR UPDATE"); // Lock row
                        $check_stmt->bind_param("i", $supply_id);
                        $check_stmt->execute();
                        $check_res = $check_stmt->get_result()->fetch_assoc();
                        $check_stmt->close();

                        if ($check_res && $check_res['quantity'] < $qty) {
                            throw new Exception("Insufficient stock for {$check_res['part_name']}. Available: {$check_res['quantity']}");
                        }
                    }

                    $item_stmt = $conn->prepare("
                    INSERT INTO order_items (order_id, supply_id, quantity, unit_price, subtotal)
                    VALUES (?, ?, ?, ?, ?)
                ");
                    $item_stmt->bind_param("iiidd", $order_id, $supply_id, $qty, $price, $subtotal);
                    if (!$item_stmt->execute()) {
                        throw new Exception("Error adding item: " . $item_stmt->error);
                    }

                    // Deduct from inventory if order is complete
                    if ($status === 'completed') {
                        // Update Stock
                        $deduct_stmt = $conn->prepare("UPDATE auto_supplies SET quantity = quantity - ? WHERE id = ?");
                        $deduct_stmt->bind_param("ii", $qty, $supply_id);
                        $deduct_stmt->execute();
                        $deduct_stmt->close();

                        // Log log_inventory_transaction
                        // Note: Ideally we calculate old/new from the earlier select, but for simplicity we assume success 
                        // or we could fetch again. Since we locked row, it's safe.
                        log_inventory_transaction($supply_id, 'sold', -$qty, 'Order #' . $order_number, $check_res['quantity'], $check_res['quantity'] - $qty, $order_id);
                        check_and_create_inventory_alert($supply_id);
                    }
                }
            }

            $conn->commit();
            $_SESSION['toast'] = ['type' => 'success', 'message' => 'Order created successfully'];

        } catch (Exception $e) {
            $conn->rollback();
            $_SESSION['toast'] = ['type' => 'error', 'message' => $e->getMessage()];
        }
    }
}

// Update order status
if (isset($_POST['update_status'])) {
    require_permission_key('orders.manage');
    if (!$can_manage_orders) {
        $_SESSION['toast'] = ['type' => 'error', 'message' => 'You do not have permission to update order status.'];
        header('Location: ?action=list');
        exit;
    }

    $order_id = intval($_POST['order_id']);
    $new_status = sanitize_input($_POST['new_status']);
    $old_status = sanitize_input($_POST['old_status']);

    try {
        $orderService = new OrderService();
        $updatedOrder = $orderService->updateOrderStatus($order_id, strtolower($new_status));

        try {
            $notificationService = new NotificationService();
            $notificationService->notifyOrderStatusChanged($updatedOrder, strtolower($new_status));
        } catch (\Throwable $ignored) {
            // Keep status update successful even if notification fails.
        }

        try {
            $integrationService = new OperationsIntegrationService();
            $integrationService->onOrderStatusChanged($updatedOrder, strtolower($new_status));
        } catch (\Throwable $ignored) {
            // Keep status update successful even if integration sync fails.
        }

        log_audit('update', 'orders', $order_id, ['status' => $old_status], ['status' => $new_status]);
        $_SESSION['toast'] = ['type' => 'success', 'message' => 'Order status updated'];
    } catch (\Throwable $e) {
        $_SESSION['toast'] = ['type' => 'error', 'message' => 'Status update failed: ' . $e->getMessage()];
    }

    header('Location: ?action=view&id=' . $order_id);
    exit;
}

// Delete order
if (isset($_POST['delete_order'])) {
    require_permission_key('orders.manage');
    $order_id = intval($_POST['order_id']);

    // Delete order items first
    $del_items_stmt = $conn->prepare("DELETE FROM order_items WHERE order_id = ?");
    $del_items_stmt->bind_param("i", $order_id);
    $del_items_stmt->execute();
    $del_items_stmt->close();

    // Delete order
    $stmt = $conn->prepare("DELETE FROM orders WHERE id = ?");
    $stmt->bind_param("i", $order_id);

    if ($stmt->execute()) {
        log_audit('delete', 'orders', $order_id, null, ['action' => 'deleted']);
        $_SESSION['toast'] = ['type' => 'success', 'message' => 'Order deleted successfully'];
    }

    header('Location: ?action=list');
    exit;
}

// Get all orders
$stmt = $conn->prepare("
    SELECT o.*, c.customer_name, s.shop_name
    FROM orders o
    LEFT JOIN customers c ON o.customer_id = c.id
    LEFT JOIN shops s ON o.shop_id = s.id
    ORDER BY o.order_date DESC
");
$stmt->execute();
$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
// Defensive: some installs may not have orders.shop_id column
$col_check = $conn->prepare("SHOW COLUMNS FROM orders LIKE 'shop_id'");
$col_check->execute();
$col_exists = $col_check->get_result()->num_rows > 0;
$col_check->close();

if ($col_exists) {
    $sql = "SELECT o.*, c.customer_name, s.shop_name
        FROM orders o
        LEFT JOIN customers c ON o.customer_id = c.id
        LEFT JOIN shops s ON o.shop_id = s.id
        ORDER BY o.order_date DESC";
} else {
    // Fallback: use customer's shop_id if orders.shop_id is missing
    $sql = "SELECT o.*, c.customer_name, s.shop_name
        FROM orders o
        LEFT JOIN customers c ON o.customer_id = c.id
        LEFT JOIN shops s ON c.shop_id = s.id
        ORDER BY o.order_date DESC";
}

$stmt = $conn->prepare($sql);
$stmt->execute();
$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get specific order for view
$order_details = null;
$order_items = [];
if ($action === 'view' && isset($_GET['id'])) {
    $order_id = intval($_GET['id']);
    $stmt = $conn->prepare("
        SELECT o.*, c.customer_name, s.shop_name
        FROM orders o
        LEFT JOIN customers c ON o.customer_id = c.id
        LEFT JOIN shops s ON o.shop_id = s.id
        WHERE o.id = ?
    ");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $order_details = $stmt->get_result()->fetch_assoc();

    $items_stmt = $conn->prepare("
        SELECT oi.*, s.part_name, s.sku
        FROM order_items oi
        JOIN auto_supplies s ON oi.supply_id = s.id
        WHERE oi.order_id = ?
    ");
    $items_stmt->bind_param("i", $order_id);
    $items_stmt->execute();
    $order_items = $items_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Get all customers and supplies for form
$customers_stmt = $conn->prepare("SELECT id, customer_name, shop_id FROM customers ORDER BY customer_name");
$customers_stmt->execute();
$customers = $customers_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$supplies_stmt = $conn->prepare("SELECT id, part_name, unit_price, quantity, sku FROM auto_supplies WHERE status = 'active' ORDER BY part_name");
$supplies_stmt->execute();
$supplies = $supplies_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$shops_stmt = $conn->prepare("SELECT id, shop_name FROM shops WHERE status = 'active' ORDER BY shop_name");
$shops_stmt->execute();
$shops = $shops_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<?php

    // Reuse column-existence check to build a safe query
    $col_check = $conn->prepare("SHOW COLUMNS FROM orders LIKE 'shop_id'");
    $col_check->execute();
    $col_exists = $col_check->get_result()->num_rows > 0;
    $col_check->close();

    if ($col_exists) {
        $view_sql = "SELECT o.*, c.customer_name, s.shop_name
            FROM orders o
            LEFT JOIN customers c ON o.customer_id = c.id
            LEFT JOIN shops s ON o.shop_id = s.id
            WHERE o.id = ?";
    } else {
        $view_sql = "SELECT o.*, c.customer_name, s.shop_name
            FROM orders o
            LEFT JOIN customers c ON o.customer_id = c.id
            LEFT JOIN shops s ON c.shop_id = s.id
            WHERE o.id = ?";
    }

$page_title = "Orders - Cavite Auto Supplies & Services";
include __DIR__ . '/../../../includes/header.php';
include __DIR__ . '/../../../includes/sidebar.php';
?>

<div class="main-content">
    <?php include __DIR__ . '/../../../includes/topbar.php'; ?>
    <div class="page-content">

        <!-- Main Content -->

        <div class="page-header">
            <h1><i class="fas fa-shopping-cart" style="color:#1a3a5c;"></i> Orders Management</h1>
        </div>

        <?php if ($action === 'list') { ?>
            <div class="controls">
                <button class="btn" onclick="openAddModal()" <?php echo $can_manage_orders ? '' : 'disabled title="Insufficient permission"'; ?>><i class="fas fa-plus"></i> Create Order</button>
            </div>

            <div class="orders-grid">
                <?php foreach ($orders as $order) {
                    $status_class = 'status-pending';
                    if ($order['status'] === 'completed')
                        $status_class = 'status-completed';
                    elseif ($order['status'] === 'cancelled')
                        $status_class = 'status-cancelled';
                    elseif ($order['status'] === 'confirmed' || $order['status'] === 'processing' || $order['status'] === 'ready_for_pickup')
                        $status_class = 'status-processing';
                    ?>
                    <div class="order-card <?php echo $order['status']; ?>">
                        <div class="order-number">#<?php echo htmlspecialchars($order['order_number']); ?></div>
                        <div class="order-customer"><?php echo htmlspecialchars($order['customer_name'] ?? 'Guest'); ?>
                        </div>
                        <div class="order-info"><i class="fas fa-store"></i> <?php echo htmlspecialchars($order['shop_name'] ?? 'N/A'); ?></div>
                        <div class="order-info"><i class="fas fa-calendar-alt"></i> <?php echo $order['order_date']; ?></div>
                        <div class="order-info"><i class="fas fa-truck"></i> <?php echo $order['delivery_date'] ?: 'TBD'; ?></div>
                        <div class="order-amount">₱<?php echo number_format($order['total_amount'], 2); ?></div>
                        <span class="order-status <?php echo $status_class; ?>"><?php echo ucfirst($order['status']); ?></span>
                        <div class="order-actions">
                            <a href="?action=view&id=<?php echo $order['id']; ?>" class="btn btn-sm" style="flex: 1;">View</a>
                            <button class="btn btn-sm btn-secondary" style="flex: 1;"
                                onclick="editOrder(<?php echo $order['id']; ?>)" <?php echo $can_manage_orders ? '' : 'disabled title="Insufficient permission"'; ?>>Edit</button>
                        </div>
                    </div>
                <?php } ?>
            </div>

        <?php } elseif ($action === 'view' && $order_details) { ?>
            <div class="order-details">
                <div style="margin-bottom: 20px;">
                    <a href="?action=list" class="btn btn-secondary">← Back to Orders</a>
                </div>

                <h2 style="margin-bottom: 20px;">Order
                    #<?php echo htmlspecialchars($order_details['order_number']); ?></h2>

                <div class="detail-section">
                    <h3><i class="fas fa-info-circle"></i> Order Information</h3>
                    <div class="detail-row">
                        <span class="detail-label">Customer:</span>
                        <span><?php echo htmlspecialchars($order_details['customer_name'] ?? 'Guest'); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Shop:</span>
                        <span><?php echo htmlspecialchars($order_details['shop_name'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Order Date:</span>
                        <span><?php echo $order_details['order_date']; ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Delivery Date:</span>
                        <span><?php echo $order_details['delivery_date'] ?: 'TBD'; ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Status:</span>
                        <span
                            class="order-status <?php echo 'status-' . $order_details['status']; ?>"><?php echo ucfirst($order_details['status']); ?></span>
                    </div>
                </div>

                <div class="detail-section">
                    <h3><i class="fas fa-box"></i> Order Items</h3>
                    <table>
                        <thead>
                            <tr>
                                <th>Part Name</th>
                                <th>SKU</th>
                                <th>Quantity</th>
                                <th>Unit Price</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($order_items as $item) { ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($item['part_name']); ?></td>
                                    <td><?php echo htmlspecialchars($item['sku'] ?? 'N/A'); ?></td>
                                    <td><?php echo $item['quantity']; ?></td>
                                    <td>₱<?php echo number_format($item['unit_price'], 2); ?></td>
                                    <td>₱<?php echo number_format($item['subtotal'], 2); ?></td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>

                <div class="detail-section">
                    <div class="detail-row total">
                        <span>Total Amount:</span>
                        <span>₱<?php echo number_format($order_details['total_amount'], 2); ?></span>
                    </div>
                    <?php if (!empty($order_details['notes'])) { ?>
                        <div class="detail-row">
                            <span class="detail-label">Notes:</span>
                            <span><?php echo htmlspecialchars($order_details['notes']); ?></span>
                        </div>
                    <?php } ?>
                </div>

                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <?php if ($order_details['status'] !== 'completed' && $order_details['status'] !== 'cancelled') { ?>
                        <form method="POST" style="flex: 1; display: flex; gap: 8px;">
                            <input type="hidden" name="order_id" value="<?php echo $order_details['id']; ?>">
                            <input type="hidden" name="old_status" value="<?php echo $order_details['status']; ?>">
                            <input type="hidden" name="update_status" value="1">
                            <select name="new_status" style="flex: 1; padding: 10px; border-radius: 6px; border: 1px solid #ddd;">
                                <?php
                                    $current_status = strtolower((string) ($order_details['status'] ?? 'pending'));
                                    $next_statuses = $order_transitions[$current_status] ?? [];
                                ?>
                                <?php foreach ($next_statuses as $next_status): ?>
                                    <option value="<?php echo htmlspecialchars($next_status); ?>"><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $next_status))); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn" style="white-space: nowrap;" <?php echo $can_manage_orders ? '' : 'disabled title="Insufficient permission"'; ?>>Update Status</button>
                        </form>
                    <?php } ?>

                    <form method="POST" style="flex: 1;">
                        <input type="hidden" name="order_id" value="<?php echo $order_details['id']; ?>">
                        <input type="hidden" name="delete_order" value="1">
                        <button type="submit" class="btn btn-danger" style="width: 100%;"
                            onclick="return confirm('Delete this order?');" <?php echo $can_manage_orders ? '' : 'disabled title="Insufficient permission"'; ?>><i class="fas fa-trash"></i> Delete</button>
                    </form>
                </div>
            </div>

        <?php } ?>
    </div>

    <!-- Add Order Modal -->
    <div id="orderModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h2 style="margin-bottom: 20px;">Create New Order</h2>

            <form id="orderForm" method="POST">
                <input type="hidden" name="action" id="form_action" value="add">
                <input type="hidden" name="order_id" id="order_id">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">

                <div class="form-group">
                    <label for="customer_id">Customer *</label>
                    <select id="customer_id" name="customer_id" required>
                        <option value="">Select Customer</option>
                        <?php foreach ($customers as $customer) { ?>
                            <option value="<?php echo $customer['id']; ?>">
                                <?php echo htmlspecialchars($customer['customer_name']); ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="shop_id">Shop *</label>
                    <select id="shop_id" name="shop_id" required>
                        <option value="">Select Shop</option>
                        <?php foreach ($shops as $shop) { ?>
                            <option value="<?php echo $shop['id']; ?>">
                                <?php echo htmlspecialchars($shop['shop_name']); ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="order_date">Order Date *</label>
                    <input type="date" id="order_date" name="order_date" value="<?php echo date('Y-m-d'); ?>" required>
                </div>

                <div class="form-group">
                    <label for="delivery_date">Delivery Date</label>
                    <input type="date" id="delivery_date" name="delivery_date">
                </div>

                <div class="form-group">
                    <label>Order Items</label>
                    <div id="itemsContainer">
                        <div class="item-row" style="margin-bottom: 15px;">
                            <select name="supplies[]" class="item-supply" onchange="updatePrice(this)">
                                <option value="">Select Supply</option>
                                <?php foreach ($supplies as $supply) { ?>
                                    <option value="<?php echo $supply['id']; ?>"
                                        data-price="<?php echo $supply['unit_price']; ?>">
                                        <?php echo htmlspecialchars($supply['part_name']); ?>
                                        (₱<?php echo number_format($supply['unit_price'], 2); ?>)
                                    </option>
                                <?php } ?>
                            </select>
                            <input type="number" name="quantities[]" placeholder="Qty" min="1"
                                style="width: 80px; margin-left: 10px;">
                            <input type="number" name="unit_prices[]" placeholder="Price" step="0.01"
                                style="width: 100px; margin-left: 10px;">
                            <button type="button" class="btn btn-danger btn-sm" onclick="removeItem(this)"
                                style="margin-left: 10px;">Remove</button>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm" onclick="addItem()">+ Add Item</button>
                </div>

                <div class="form-group">
                    <label for="total_amount">Total Amount *</label>
                    <input type="number" id="total_amount" name="total_amount" step="0.01" value="0" required>
                </div>

                <div class="form-group">
                    <label for="status">Status *</label>
                    <select id="status" name="status" required>
                        <option value="pending">Pending</option>
                        <option value="confirmed">Confirmed</option>
                        <option value="processing">Processing</option>
                        <option value="ready_for_pickup">Ready for Pickup/Delivery</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="notes">Notes</label>
                    <textarea id="notes" name="notes" rows="3"></textarea>
                </div>

                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn" style="flex: 1;" <?php echo $can_manage_orders ? '' : 'disabled title="Insufficient permission"'; ?>><i class="fas fa-save"></i> Create Order</button>
                    <button type="button" class="btn btn-secondary" style="flex: 1;"
                        onclick="closeModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <div id="loadingData" style="display:none;">Loading order items...</div>
    <script>
        const ordersData = <?php echo json_encode($orders); ?>;

        function openAddModal() {
            document.getElementById('form_action').value = 'add';
            document.getElementById('orderForm').reset();
            document.getElementById('itemsContainer').innerHTML = '';
            addItem(); 
            document.getElementById('orderModal').classList.add('active');
        }

        function closeModal() {
            document.getElementById('orderModal').classList.remove('active');
        }

        function addItem() {
            const container = document.getElementById('itemsContainer');
            const itemRow = document.createElement('div');
            itemRow.className = 'item-row';
            itemRow.style.marginBottom = '15px';
            itemRow.innerHTML = `
            <select name="supplies[]" class="item-supply" onchange="updatePrice(this)">
                <option value="">Select Supply</option>
                <?php foreach ($supplies as $supply) { ?>
                    <option value="<?php echo $supply['id']; ?>" data-price="<?php echo $supply['unit_price']; ?>"><?php echo htmlspecialchars($supply['part_name']); ?> (₱<?php echo number_format($supply['unit_price'], 2); ?>)
                    </option>
                <?php } ?>
            </select>
            <input type="number" name="quantities[]" placeholder="Qty" min="1" style="width: 80px; margin-left: 10px;">
            <input type="number" name="unit_prices[]" placeholder="Price" step="0.01" style="width: 100px; margin-left: 10px;">
            <button type="button" class="btn btn-danger btn-sm" onclick="removeItem(this)" style="margin-left: 10px;">Remove</button>
        `;
            container.appendChild(itemRow);
        }

        function removeItem(btn) {
            btn.parentElement.remove();
        }

        function updatePrice(select) {
            const price = select.options[select.selectedIndex].dataset.price;
            const row = select.parentElement;
            const priceInput = row.querySelector('input[name="unit_prices[]"]');
            if (price && priceInput) {
                priceInput.value = price;
            }
        }



        async function editOrder(orderId) {
            const order = ordersData.find(o => o.id == orderId);
            if (!order) return;

            document.getElementById('form_action').value = 'edit';
            document.getElementById('order_id').value = order.id;
            document.getElementById('customer_id').value = order.customer_id;
            document.getElementById('shop_id').value = order.shop_id;
            document.getElementById('order_date').value = order.order_date;
            document.getElementById('delivery_date').value = order.delivery_date;
            document.getElementById('total_amount').value = order.total_amount;
            document.getElementById('status').value = order.status;
            document.getElementById('notes').value = order.notes;

            
            const container = document.getElementById('itemsContainer');
            container.innerHTML = 'Loading items...';

            try {
                
            } catch (e) { }

           
            const response = await fetch('?action=get_items_json&id=' + orderId);
            if (!response.ok) { container.innerHTML = 'Failed to load items'; return; }
            const items = await response.json();

            container.innerHTML = '';
            if (items.length > 0) {
                items.forEach(item => {
                    addItemWithData(item);
                });
            } else {
                addItem();
            }

            document.getElementById('orderModal').classList.add('active');
        }

        function addItemWithData(item) {
            const container = document.getElementById('itemsContainer');
            const itemRow = document.createElement('div');
            itemRow.className = 'item-row';
            itemRow.style.marginBottom = '15px';
            itemRow.innerHTML = `
            <select name="supplies[]" class="item-supply" onchange="updatePrice(this)">
                <option value="">Select Supply</option>
                <?php foreach ($supplies as $supply) { ?>
                    <option value="<?php echo $supply['id']; ?>" data-price="<?php echo $supply['unit_price']; ?>" 
                        ${item.supply_id == <?php echo $supply['id']; ?> ? 'selected' : ''}>
                        <?php echo htmlspecialchars($supply['part_name']); ?> (₱<?php echo number_format($supply['unit_price'], 2); ?>)
                    </option>
                <?php } ?>
            </select>
            <input type="number" name="quantities[]" placeholder="Qty" min="1" value="${item.quantity}" style="width: 80px; margin-left: 10px;">
            <input type="number" name="unit_prices[]" placeholder="Price" step="0.01" value="${item.unit_price}" style="width: 100px; margin-left: 10px;">
            <button type="button" class="btn btn-danger btn-sm" onclick="removeItem(this)" style="margin-left: 10px;">Remove</button>
        `;
            container.appendChild(itemRow);
        }

        window.onclick = function (event) {
            const modal = document.getElementById('orderModal');
            if (event.target === modal) {
                modal.classList.remove('active');
            }
        }
    </script>



</div> 
</div> 
<?php include __DIR__ . '/../../../includes/footer.php'; ?>

<Directory "C:/xampp/htdocs">
    Require all granted
</Directory>
