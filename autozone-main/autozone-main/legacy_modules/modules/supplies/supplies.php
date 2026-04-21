<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../../../config/db.php';
require_once __DIR__ . '/../../../config/helpers.php';
require_once __DIR__ . '/ProductModel.php';
require_once __DIR__ . '/ShopSupplyModel.php';

// Initialize Model
if (!isset($conn) || !($conn instanceof mysqli)) {
    throw new RuntimeException('Database connection is not initialized in supplies module.');
}

$productModel = new ProductModel($conn);
$shopSupplyModel = new ShopSupplyModel($conn);

// Sample KGCar products integration
$kgcar_products = array(
    array('id' => 1, 'name' => 'Brake Pads (Toyota)', 'category' => 'Brake Pads', 'price' => 594.00, 'stock' => 45),
    array('id' => 2, 'name' => 'Wiper Blades (Standard)', 'category' => 'Wiper Blades', 'price' => 299.00, 'stock' => 78),
    array('id' => 3, 'name' => '20" Mags (4 Wheel Set)', 'category' => 'Mags', 'price' => 34772.00, 'stock' => 12),
    array('id' => 4, 'name' => 'Tire Saferich FY 185/65R14', 'category' => 'Tires', 'price' => 2992.00, 'stock' => 34),
    array('id' => 5, 'name' => 'Fog Lights (Universal)', 'category' => 'Fog Lights', 'price' => 1850.00, 'stock' => 23),
    array('id' => 6, 'name' => 'Head Lights LED', 'category' => 'Head Lights', 'price' => 2450.00, 'stock' => 18),
);

// Handle new local item addition
if (isset($_POST['save'])) {
    $data = [
        'part_name' => sanitize_input($_POST['part'] ?? ''),
        'quantity' => intval($_POST['qty'] ?? 0),
        'min_stock' => intval($_POST['min'] ?? 0),
        'unit_price' => floatval($_POST['price'] ?? 0),
        'description' => '',
        'category' => 'General',
        'location' => '',
        'supplier' => ''
    ];

    // Handle optional photo upload
    if (!empty($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../../../assets/img/parts';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $tmpName = $_FILES['photo']['tmp_name'];
        $originalName = basename($_FILES['photo']['name']);
        $ext = pathinfo($originalName, PATHINFO_EXTENSION);
        $allowed = ['jpg','jpeg','png','gif','webp'];
        if (in_array(strtolower($ext), $allowed, true)) {
            $newName = time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
            $destPath = $uploadDir . '/' . $newName;
            if (move_uploaded_file($tmpName, $destPath)) {
                // store relative path for later saving (web accessible)
                $data['image_path'] = 'assets/img/parts/' . $newName;
            }
        }
    }

    $new_id = $productModel->create($data);

    if ($new_id) {
        $_SESSION['toast'] = ['type' => 'success', 'message' => 'Part added successfully'];
        if (function_exists('log_inventory_transaction')) {
            log_inventory_transaction($new_id, 'ADJUSTMENT', $data['quantity'], 'Initial Stock', 0, $data['quantity']);
        }
    } else {
        $_SESSION['toast'] = ['type' => 'error', 'message' => 'Error adding part'];
    }
}

// Handle delete item (soft delete)
if (isset($_POST['delete_item'])) {
    $deleteId = intval($_POST['item_id'] ?? 0);
    if ($deleteId > 0) {
        $ok = $productModel->delete($deleteId);
        if ($ok) {
            $_SESSION['toast'] = ['type' => 'success', 'message' => 'Part removed from inventory'];
        } else {
            $_SESSION['toast'] = ['type' => 'error', 'message' => 'Failed to remove part'];
        }
    }
    // Redirect to avoid form resubmission
    header('Location: ' . basename((string) $_SERVER['PHP_SELF']));
    exit();
}

// Handle partner ordering
if (isset($_POST['order_from_kgcar'])) {
    $product_id = intval($_POST['product_id'] ?? 0);
    $qty = intval($_POST['order_qty'] ?? 0);

    if ($product_id > 0 && $product_id <= count($kgcar_products) && $qty > 0) {
        $product = $kgcar_products[$product_id - 1];

        // Check if exists using raw query for now as 'getByName' isn't in model yet, 
        // or effectively use getAll and filter (inefficient), 
        // OR add a quick check method. 
        // For now, I'll stick to a raw check using the model's connection or just expand the model on the fly?
        // Let's add a quick ad-hoc check using the DB instance for this specific specific "check by name" logic 
        // which might be better in the model later.

        // Actually, let's keep this part using $conn (which exists from db.php) for now 
        // to avoid over-engineering the "Integration" part until we have a proper "IntegrationModel".
        // WAITING: I will refactor this to use the Model's logic where possible, but "check by name" is missing.
        // I will add "getByName" to ProductModel in next step if needed, or just use raw SQL here safely.

        $check_stmt = $conn->prepare("SELECT id, quantity, unit_price FROM auto_supplies WHERE part_name = ?");
        $check_stmt->bind_param("s", $product['name']);
        $check_stmt->execute();
        $result = $check_stmt->get_result();

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $new_qty = $row['quantity'] + $qty;
            $supply_id = $row['id'];

            // USE MODEL TO UPDATE
            // We need full data for update(), or we add a patch method.
            // Model update() requires all fields. Let's use a specific "updateStock" method or raw SQL for efficiency here?
            // To stick to the plan: "Replace raw INSERT/UPDATE SQL queries with calls to ProductModel".
            // My Model update() is a full update. I should add 'updateQuantity' to model or use raw SQL.
            // I'll stick to raw SQL for this specific atomic operation to be safe and fast, 
            // as fetching all data just to update quantity is wasteful.

            $update_stmt = $conn->prepare("UPDATE auto_supplies SET quantity = ? WHERE id = ?");
            $update_stmt->bind_param("ii", $new_qty, $supply_id);

            if ($update_stmt->execute()) {
                $_SESSION['toast'] = ['type' => 'success', 'message' => 'Order processed! Stock updated.'];
                if (function_exists('log_inventory_transaction')) {
                    log_inventory_transaction($supply_id, 'RESTOCK', $qty, 'Partner order via KGCar', $row['quantity'], $new_qty);
                }
            }
            $update_stmt->close();
        } else {
            // New Item -> Use Model
            $data = [
                'part_name' => $product['name'],
                'quantity' => $qty,
                'min_stock' => 5,
                'unit_price' => $product['price'],
                'category' => $product['category'],
                'description' => 'Imported from KGCar',
                'location' => 'Zone A',
                'supplier' => 'KGCar'
            ];

            $new_id = $productModel->create($data);

            if ($new_id) {
                $_SESSION['toast'] = ['type' => 'success', 'message' => 'New item ordered and added.'];
                if (function_exists('log_inventory_transaction')) {
                    log_inventory_transaction($new_id, 'PURCHASE', $qty, 'First partner order via KGCar', 0, $qty);
                }
            }
        }
        $check_stmt->close();
    }
}

// Handle shop mapping CRUD (admin)
if (isset($_POST['save_mapping'])) {
    $supply_id = intval($_POST['supply_id'] ?? 0);
    $shop_id = intval($_POST['shop_id'] ?? 0);
    $quantity = intval($_POST['mapping_qty'] ?? 0);
    $is_available = isset($_POST['is_available']) ? 1 : 0;

    if ($supply_id > 0 && $shop_id > 0) {
        // Try to insert; on duplicate key, update quantity/is_available
        $stmt = $conn->prepare("INSERT INTO shop_supplies (supply_id, shop_id, quantity, is_available) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE quantity = VALUES(quantity), is_available = VALUES(is_available)");
        $stmt->bind_param('iiii', $supply_id, $shop_id, $quantity, $is_available);
        if ($stmt->execute()) {
            $_SESSION['toast'] = ['type' => 'success', 'message' => 'Shop availability saved.'];
        } else {
            $_SESSION['toast'] = ['type' => 'error', 'message' => 'Failed to save shop availability.'];
        }
    }
    header('Location: ' . basename((string) $_SERVER['PHP_SELF']) . '?action=manage_mappings');
    exit();
}

if (isset($_POST['update_mapping'])) {
    $id = intval($_POST['mapping_id'] ?? 0);
    $qty = intval($_POST['mapping_qty'] ?? 0);
    $is_av = isset($_POST['is_available']) ? 1 : 0;
    if ($id > 0) {
        if ($shopSupplyModel->update($id, $qty, $is_av)) {
            $_SESSION['toast'] = ['type' => 'success', 'message' => 'Mapping updated.'];
        } else {
            $_SESSION['toast'] = ['type' => 'error', 'message' => 'Failed to update mapping.'];
        }
    }
    header('Location: ' . basename((string) $_SERVER['PHP_SELF']) . '?action=manage_mappings');
    exit();
}

if (isset($_POST['delete_mapping'])) {
    $id = intval($_POST['mapping_id'] ?? 0);
    if ($id > 0) {
        if ($shopSupplyModel->delete($id)) {
            $_SESSION['toast'] = ['type' => 'success', 'message' => 'Mapping removed.'];
        } else {
            $_SESSION['toast'] = ['type' => 'error', 'message' => 'Failed to remove mapping.'];
        }
    }
    header('Location: ' . basename((string) $_SERVER['PHP_SELF']) . '?action=manage_mappings');
    exit();
}

// Fetch data for View
$supplies = $productModel->getAll();

// If requesting mapping management, prepare data and load mapping view
if (isset($_GET['action']) && $_GET['action'] === 'manage_mappings') {
    $mappings = $shopSupplyModel->getAll();
    $shops_stmt = $conn->query('SELECT id, shop_name FROM shops WHERE status = "active" ORDER BY shop_name');
    $shops = $shops_stmt->fetch_all(MYSQLI_ASSOC);
    $all_supplies_stmt = $conn->query('SELECT id, part_name FROM auto_supplies WHERE status = "active" ORDER BY part_name');
    $all_supplies = $all_supplies_stmt->fetch_all(MYSQLI_ASSOC);

    // Preselect supply if provided via GET
    $preselect_supply = isset($_GET['supply_id']) ? intval($_GET['supply_id']) : 0;

    require_once __DIR__ . '/../../../views/supplies/shop_supplies.php';
    include __DIR__ . '/../../../includes/footer.php';
    exit();
}

// Prepare View Variables
$view = isset($_GET['view']) ? $_GET['view'] : 'local';
$page_title = "Auto Supplies - Cavite Auto Supplies & Services";

// Layout Includes
include __DIR__ . '/../../../includes/header.php';
include __DIR__ . '/../../../includes/sidebar.php';

// Include the View (which contains Topbar and Page Content)
require_once __DIR__ . '/../../../views/supplies/index.php';

// Footer
include __DIR__ . '/../../../includes/footer.php';

