<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../../../config/db.php';
require_once __DIR__ . '/../../../config/helpers.php';
require_once __DIR__ . '/../../../includes/rbac.php';

// Check if user is logged in
require_login();
require_page_permission_key('suppliers.view');

$success_message = '';
$error_message = '';

// Handle Add Supplier
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_supplier'])) {
    require_permission_key('suppliers.manage');
    $supplier_name = sanitize_input($_POST['supplier_name'] ?? '');
    $contact_person = sanitize_input($_POST['contact_person'] ?? '');
    $email = sanitize_input($_POST['email'] ?? '');
    $phone = sanitize_input($_POST['phone'] ?? '');
    $address = sanitize_input($_POST['address'] ?? '');
    $city = sanitize_input($_POST['city'] ?? '');
    $province = sanitize_input($_POST['province'] ?? '');
    $payment_terms = sanitize_input($_POST['payment_terms'] ?? '');

    if (empty($supplier_name) || empty($phone)) {
        $error_message = ' Supplier name and phone are required.';
    } elseif (!empty($email) && !validate_email($email)) {
        $error_message = ' Invalid email format.';
    } else {
        $stmt = $conn->prepare("
            INSERT INTO suppliers (supplier_name, contact_person, email, phone, address, city, province, payment_terms) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->bind_param("ssssssss", $supplier_name, $contact_person, $email, $phone, $address, $city, $province, $payment_terms);

        if ($stmt->execute()) {
            $success_message = "Supplier added successfully!";
            log_audit('CREATE', 'suppliers', $conn->insert_id, null, [
                'supplier_name' => $supplier_name,
                'contact_person' => $contact_person,
                'phone' => $phone
            ]);
        } else {
            $error_message = " Error adding supplier: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Handle Update Supplier
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_supplier'])) {
    require_permission_key('suppliers.manage');
    $supplier_id = intval($_POST['supplier_id']);
    $supplier_name = sanitize_input($_POST['supplier_name'] ?? '');
    $contact_person = sanitize_input($_POST['contact_person'] ?? '');
    $email = sanitize_input($_POST['email'] ?? '');
    $phone = sanitize_input($_POST['phone'] ?? '');
    $address = sanitize_input($_POST['address'] ?? '');
    $city = sanitize_input($_POST['city'] ?? '');
    $province = sanitize_input($_POST['province'] ?? '');
    $payment_terms = sanitize_input($_POST['payment_terms'] ?? '');

    if (empty($supplier_name) || empty($phone)) {
        $error_message = ' Supplier name and phone are required.';
    } elseif (!empty($email) && !validate_email($email)) {
        $error_message = ' Invalid email format.';
    } else {
        $stmt = $conn->prepare("
            UPDATE suppliers 
            SET supplier_name = ?, contact_person = ?, email = ?, phone = ?, address = ?, city = ?, province = ?, payment_terms = ? 
            WHERE id = ?
        ");

        $stmt->bind_param("ssssssssi", $supplier_name, $contact_person, $email, $phone, $address, $city, $province, $payment_terms, $supplier_id);

        if ($stmt->execute()) {
            $success_message = "Supplier updated successfully!";
            log_audit('UPDATE', 'suppliers', $supplier_id, null, [
                'supplier_name' => $supplier_name,
                'contact_person' => $contact_person,
                'phone' => $phone
            ]);
        } else {
            $error_message = " Error updating supplier: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Handle Delete Supplier
if (isset($_GET['delete'])) {
    require_permission_key('suppliers.manage');
    $supplier_id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM suppliers WHERE id = ?");
    $stmt->bind_param("i", $supplier_id);

    // Start transaction to ensure data integrity
    $conn->begin_transaction();
    try {
        // 1. Unlink this supplier from any inventory items (Set supplier_id to NULL)
        $unlink_stmt = $conn->prepare("UPDATE auto_supplies SET supplier_id = NULL WHERE supplier_id = ?");
        $unlink_stmt->bind_param("i", $supplier_id);
        $unlink_stmt->execute();
        $unlink_stmt->close();

        // 2. Unlink from purchase orders
        $unlink_po = $conn->prepare("UPDATE purchase_orders SET supplier_id = NULL WHERE supplier_id = ?");
        $unlink_po->bind_param("i", $supplier_id);
        $unlink_po->execute();
        $unlink_po->close();

        // 3. Now delete the supplier
        if ($stmt->execute()) {
            log_audit('DELETE', 'suppliers', $supplier_id, null, null);
            $conn->commit(); // Commit changes
            $_SESSION['toast'] = ['type' => 'success', 'message' => 'Supplier deleted successfully. Associated items have been unlinked.'];
            header('Location: suppliers.php');
            exit();
        }
    } catch (Exception $e) {
        $conn->rollback(); // Undo if something fails
        $_SESSION['toast'] = ['type' => 'error', 'message' => 'Error deleting supplier: ' . $e->getMessage()];
        header('Location: suppliers.php');
        exit();
    }
}

// Get all suppliers
$stmt = $conn->prepare("SELECT * FROM suppliers WHERE status = 'active' ORDER BY supplier_name ASC");
$stmt->execute();
$suppliers = $stmt->get_result();
$stmt->close();

// Get supplier details if editing
$editing_supplier = null;
if (isset($_GET['edit'])) {
    $supplier_id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT * FROM suppliers WHERE id = ?");
    $stmt->bind_param("i", $supplier_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $editing_supplier = $result->fetch_assoc();
    }
    $stmt->close();
}
?>

<?php
$page_title = "Supplier Management - Cavite Auto Supplies & Services";
include __DIR__ . '/../../../includes/header.php';
include __DIR__ . '/../../../includes/sidebar.php';
?>

<style>
    /* Custom styles for suppliers module */
    .alert {
        padding: 15px;
        border-radius: 8px;
        margin-bottom: 20px;
        font-weight: 600;
    }

    .alert-success {
        background: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }

    .alert-error {
        background: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }

    .btn-add {
        background: #1a3a5c;
        color: white;
        padding: 12px 25px;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        font-size: 14px;
        font-weight: 600;
        transition: all 0.3s;
        margin-bottom: 25px;
    }

    .btn-add:hover {
        background: #2d5a8c;
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
    }

    .suppliers-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 20px;
    }

    .supplier-card {
        background: white;
        padding: 25px;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
        transition: all 0.3s;
        border-left: 4px solid #1a3a5c;
    }

    .supplier-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
    }

    .supplier-card-header {
        margin-bottom: 15px;
        border-bottom: 2px solid #f0f0f0;
        padding-bottom: 12px;
    }

    .supplier-card-title {
        font-size: 18px;
        font-weight: 700;
        color: #1a3a5c;
    }

    .supplier-card-info {
        display: flex;
        flex-direction: column;
        gap: 12px;
        margin-bottom: 15px;
    }

    .info-row {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        font-size: 13px;
    }

    .info-label {
        font-weight: 600;
        color: #1a3a5c;
        min-width: 70px;
    }

    .info-value {
        color: #666;
        flex: 1;
        word-break: break-word;
    }

    .supplier-card-actions {
        display: flex;
        gap: 10px;
    }

    .btn-edit,
    .btn-delete {
        flex: 1;
        padding: 8px 12px;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        font-size: 12px;
        font-weight: 600;
        transition: all 0.3s;
    }

    .btn-edit {
        background: #ffc107;
        color: white;
    }

    .btn-edit:hover {
        background: #ffb300;
    }

    .btn-delete {
        background: #dc3545;
        color: white;
    }

    .btn-delete:hover {
        background: #c62828;
    }

    .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.6);
    }

    .modal.active {
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .modal-content {
        background: white;
        padding: 30px;
        border-radius: 10px;
        max-width: 500px;
        width: 90%;
        max-height: 90vh;
        overflow-y: auto;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
    }

    .modal-header {
        font-size: 22px;
        font-weight: 700;
        color: #1a3a5c;
        margin-bottom: 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .close-modal {
        font-size: 28px;
        font-weight: bold;
        color: #999;
        cursor: pointer;
        border: none;
        background: none;
    }

    .close-modal:hover {
        color: #1a3a5c;
    }

    .form-group {
        margin-bottom: 15px;
    }

    .form-group label {
        display: block;
        margin-bottom: 8px;
        color: #1a3a5c;
        font-weight: 600;
        font-size: 14px;
    }

    .form-group input,
    .form-group textarea {
        width: 100%;
        padding: 12px;
        border: 1px solid #e0e0e0;
        border-radius: 6px;
        font-size: 14px;
        font-family: inherit;
    }

    .form-group input:focus,
    .form-group textarea:focus {
        outline: none;
        border-color: #1a3a5c;
        box-shadow: 0 0 5px rgba(26, 58, 92, 0.3);
    }

    .form-buttons {
        display: flex;
        gap: 10px;
        margin-top: 25px;
    }

    .btn-submit {
        flex: 1;
        background: #1a3a5c;
        color: white;
        padding: 12px;
        border: none;
        border-radius: 6px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
    }

    .btn-submit:hover {
        background: #2d5a8c;
    }

    .btn-cancel {
        flex: 1;
        background: #e0e0e0;
        color: #1a3a5c;
        padding: 12px;
        border: none;
        border-radius: 6px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
    }

    .btn-cancel:hover {
        background: #d0d0d0;
    }
</style>

<!-- Main Content -->
<div class="main-content">
    <?php include __DIR__ . '/../../../includes/topbar.php'; ?>

    <!-- Page Content -->
    <div class="page-content">
        <div class="page-header">
            <h1><i class="fas fa-industry" style="color:#1a3a5c;"></i> Supplier Management</h1>
            <p style="color: #a0aec0;">Manage automotive suppliers and their contact information</p>
        </div>

        <?php if (!empty($success_message)) { ?>
            <div class="alert alert-success"><?php echo $success_message; ?></div>
        <?php } ?>
        <?php if (!empty($error_message)) { ?>
            <div class="alert alert-error"><?php echo $error_message; ?></div>
        <?php } ?>

        <div style="display:flex; gap:12px; align-items:center; margin-bottom:16px;">
            <button class="btn-add" onclick="openSupplierModal()"><i class="fas fa-plus"></i> Add New Supplier</button>
            <a href="import.php" class="btn" style="padding:10px 14px; border:1px solid var(--border-color); background:transparent;"><i class="fas fa-file-import"></i> Import TXT</a>
        </div>

        <?php if ($suppliers->num_rows > 0) { ?>
            <div class="suppliers-grid">
                <?php while ($supplier = $suppliers->fetch_assoc()) { ?>
                    <div class="supplier-card">
                        <div class="supplier-card-header">
                            <div class="supplier-card-title"><?php echo htmlspecialchars($supplier['supplier_name']); ?></div>
                        </div>

                        <div class="supplier-card-info">
                            <div class="info-row">
                                <span class="info-label">Contact:</span>
                                <span class="info-value"><?php echo htmlspecialchars($supplier['contact_person']); ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Phone:</span>
                                <span class="info-value"><?php echo htmlspecialchars($supplier['phone']); ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Email:</span>
                                <span class="info-value"><?php echo htmlspecialchars($supplier['email']); ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">City:</span>
                                <span class="info-value"><?php echo htmlspecialchars($supplier['city']); ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Terms:</span>
                                <span class="info-value"><?php echo htmlspecialchars($supplier['payment_terms']); ?></span>
                            </div>
                        </div>

                        <div class="supplier-card-actions">
                            <button class="btn-edit" onclick="editSupplier(<?php echo $supplier['id']; ?>)"><i class="fas fa-edit"></i> Edit</button>
                            <a href="suppliers.php?delete=<?php echo $supplier['id']; ?>" class="btn-delete"
                                onclick="return confirm('Delete this supplier?');"><i class="fas fa-trash"></i> Delete</a>
                        </div>
                    </div>
                <?php } ?>
            </div>
        <?php } else { ?>
            <div style="text-align: center; padding: 60px 20px; color: #999;">
                <div style="font-size: 48px; margin-bottom: 15px;"><i class="fas fa-box-open" style="color:#94a3b8;"></i></div>
                <h2 style="color: #1a3a5c; margin-bottom: 10px;">No Suppliers Added Yet</h2>
                <p>Click "Add New Supplier" to get started</p>
            </div>
        <?php } ?>
    </div>

    <!-- Add/Edit Supplier Modal -->
    <div id="supplierModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <span id="modalTitle"><i class="fas fa-plus"></i> Add New Supplier</span>
                <button class="close-modal" onclick="closeSupplierModal()">&times;</button>
            </div>

            <form method="POST" action="">
                <input type="hidden" id="supplier_id" name="supplier_id">

                <div class="form-group">
                    <label for="supplier_name">Supplier Name *</label>
                    <input type="text" id="supplier_name" name="supplier_name" required
                        placeholder="Enter supplier name">
                </div>

                <div class="form-group">
                    <label for="contact_person">Contact Person</label>
                    <input type="text" id="contact_person" name="contact_person"
                        placeholder="Enter contact person name">
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number *</label>
                    <input type="tel" id="phone" name="phone" required placeholder="Enter phone number">
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" placeholder="Enter email address">
                </div>

                <div class="form-group">
                    <label for="address">Address</label>
                    <textarea id="address" name="address" placeholder="Enter address" rows="3"></textarea>
                </div>

                <div class="form-group">
                    <label for="city">City</label>
                    <input type="text" id="city" name="city" placeholder="Enter city">
                </div>

                <div class="form-group">
                    <label for="province">Province</label>
                    <input type="text" id="province" name="province" placeholder="Enter province">
                </div>

                <div class="form-group">
                    <label for="payment_terms">Payment Terms</label>
                    <input type="text" id="payment_terms" name="payment_terms" placeholder="e.g., Net 30, COD">
                </div>

                <div class="form-buttons">
                    <button type="submit" name="add_supplier" id="submitBtn" class="btn-submit"><i class="fas fa-save"></i> Add Supplier</button>
                    <button type="button" class="btn-cancel" onclick="closeSupplierModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openSupplierModal() {
            document.getElementById('supplierModal').classList.add('active');
            document.getElementById('modalTitle').innerHTML = '<i class="fas fa-plus"></i> Add New Supplier';
            document.getElementById('submitBtn').name = 'add_supplier';
            document.getElementById('submitBtn').innerHTML = '<i class="fas fa-save"></i> Add Supplier';
            document.getElementById('supplier_id').value = '';
            document.getElementById('supplier_name').value = '';
            document.getElementById('contact_person').value = '';
            document.getElementById('phone').value = '';
            document.getElementById('email').value = '';
            document.getElementById('address').value = '';
            document.getElementById('city').value = '';
            document.getElementById('province').value = '';
            document.getElementById('payment_terms').value = '';
        }

        function closeSupplierModal() {
            document.getElementById('supplierModal').classList.remove('active');
        }

        function editSupplier(id) {
            // This would typically fetch supplier data via AJAX
            // For now, redirect to edit page
            window.location.href = 'suppliers.php?edit=' + id;
        }

        window.onclick = function (event) {
            const modal = document.getElementById('supplierModal');
            if (event.target === modal) {
                closeSupplierModal();
            }
        }

        // If editing, populate form
        <?php if ($editing_supplier) { ?>
            document.addEventListener('DOMContentLoaded', function () {
                document.getElementById('supplierModal').classList.add('active');
                document.getElementById('modalTitle').innerHTML = '<i class="fas fa-edit"></i> Edit Supplier';
                document.getElementById('submitBtn').name = 'update_supplier';
                document.getElementById('submitBtn').innerHTML = '<i class="fas fa-save"></i> Update Supplier';
                document.getElementById('supplier_id').value = '<?php echo $editing_supplier['id']; ?>';
                document.getElementById('supplier_name').value =
                    '<?php echo htmlspecialchars($editing_supplier['supplier_name']); ?>';
                document.getElementById('contact_person').value =
                    '<?php echo htmlspecialchars($editing_supplier['contact_person']); ?>';
                document.getElementById('phone').value =
                    '<?php echo htmlspecialchars($editing_supplier['phone']); ?>';
                document.getElementById('email').value =
                    '<?php echo htmlspecialchars($editing_supplier['email']); ?>';
                document.getElementById('address').value =
                    '<?php echo htmlspecialchars($editing_supplier['address']); ?>';
                document.getElementById('city').value =
                    '<?php echo htmlspecialchars($editing_supplier['city']); ?>';
                document.getElementById('province').value =
                    '<?php echo htmlspecialchars($editing_supplier['province']); ?>';
                document.getElementById('payment_terms').value =
                    '<?php echo htmlspecialchars($editing_supplier['payment_terms']); ?>';
            });
        <?php } ?>
    </script>

</div>

<?php include __DIR__ . '/../../../includes/footer.php'; ?>
