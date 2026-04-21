<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../../../config/db.php';
require_once __DIR__ . '/../../../config/helpers.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../index.php');
    exit();
}

// Generate CSRF Token if not set
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Create shops table if doesn't exist
$create_table = "CREATE TABLE IF NOT EXISTS shops (
    id INT AUTO_INCREMENT PRIMARY KEY,
    shop_name VARCHAR(255) NOT NULL,
    location VARCHAR(255) NOT NULL,
    address TEXT NOT NULL,
    phone VARCHAR(20),
    email VARCHAR(100),
    city VARCHAR(100),
    province VARCHAR(100),
    postal_code VARCHAR(10),
    latitude DECIMAL(10, 8),
    longitude DECIMAL(11, 8),
    status VARCHAR(50) DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";
$conn->query($create_table);

// Sanitize input helper (fallback if not in helpers.php)
if (!function_exists('sanitize_input')) {
    function sanitize_input($input) {
        return trim(strip_tags($input ?? ''));
    }
}

// Validate email format
function is_valid_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Validate phone format (basic) - very lenient
function is_valid_phone($phone) {
    // If empty, return true (phone is optional)
    if (empty($phone)) return true;
    // Allow: digits, spaces, dashes, plus, parentheses, and dots
    // Minimum 3 characters for basic validation
    return preg_match('/^[\d\s\-\+\(\)\.]{3,20}$/', $phone);
}

// Handle Add Shop
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_shop'])) {
    // Log the incoming POST data for debugging
    error_log("POST data received: " . json_encode($_POST));
    
    // Validate CSRF Token
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $_SESSION['toast'] = ['type' => 'error', 'message' => ' Invalid request (CSRF). Please try again.'];
        error_log("CSRF token validation failed");
        header('Location: shops.php');
        exit();
    }
    
    // Sanitize and validate input
    $shop_name = sanitize_input($_POST['shop_name'] ?? '');
    $location = sanitize_input($_POST['location'] ?? '');
    $address = sanitize_input($_POST['address'] ?? '');
    $phone = sanitize_input($_POST['phone'] ?? '');
    $email = sanitize_input($_POST['email'] ?? '');
    $city = sanitize_input($_POST['city'] ?? '');
    $province = sanitize_input($_POST['province'] ?? '');
    $postal_code = sanitize_input($_POST['postal_code'] ?? '');

    // Validation checks
    if (empty($shop_name)) {
        $error = " Shop name is required.";
        $_SESSION['toast'] = ['type' => 'error', 'message' => $error];
    } elseif (empty($location)) {
        $error = " Location is required.";
        $_SESSION['toast'] = ['type' => 'error', 'message' => $error];
    } elseif (empty($address)) {
        $error = " Address is required.";
        $_SESSION['toast'] = ['type' => 'error', 'message' => $error];
    } elseif (strlen($shop_name) > 255) {
        $error = " Shop name must be 255 characters or less.";
        $_SESSION['toast'] = ['type' => 'error', 'message' => $error];
    } elseif (!empty($email) && !is_valid_email($email)) {
        $error = " Invalid email format.";
        $_SESSION['toast'] = ['type' => 'error', 'message' => $error];
    } elseif (!is_valid_phone($phone)) {
        $error = " Invalid phone format.";
        $_SESSION['toast'] = ['type' => 'error', 'message' => $error];
    } elseif (strtolower($province) !== 'cavite') {
        $error = " Only Cavite locations are allowed. Please ensure the province is set to Cavite.";
        $_SESSION['toast'] = ['type' => 'error', 'message' => $error];
    } else {
        // Use prepared statement to prevent SQL injection
        $stmt = $conn->prepare("
            INSERT INTO shops (shop_name, location, address, phone, email, city, province, postal_code, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active')
        ");
        
        if ($stmt === false) {
            $error = " Database error: " . $conn->error;
            $_SESSION['toast'] = ['type' => 'error', 'message' => $error];
        } else {
            $stmt->bind_param(
                "ssssssss",
                $shop_name,
                $location,
                $address,
                $phone,
                $email,
                $city,
                $province,
                $postal_code
            );
            
            if ($stmt->execute()) {
                $_SESSION['toast'] = ['type' => 'success', 'message' => 'Shop added successfully!'];
                $stmt->close();
                header('Location: shops.php');
                exit();
            } else {
                $_SESSION['toast'] = ['type' => 'error', 'message' => ' Error adding shop: ' . $stmt->error];
                $stmt->close();
            }
        }
    }
    
    // If there were validation errors, redirect to show them
    if (!empty($error)) {
        header('Location: shops.php');
        exit();
    }
}

// Handle Delete Shop
if (isset($_POST['delete_shop'])) {
    // Validate CSRF Token
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $_SESSION['toast'] = ['type' => 'error', 'message' => ' Invalid request (CSRF). Please try again.'];
        header('Location: shops.php');
        exit();
    }
    
    $shop_id = intval($_POST['shop_id']);
    
    $conn->begin_transaction();
    try {
        // Unlink child records before deleting
        $s1 = $conn->prepare("UPDATE customers SET shop_id = NULL WHERE shop_id = ?");
        $s1->bind_param("i", $shop_id); $s1->execute(); $s1->close();
        $s2 = $conn->prepare("UPDATE orders SET shop_id = NULL WHERE shop_id = ?");
        $s2->bind_param("i", $shop_id); $s2->execute(); $s2->close();
        $s3 = $conn->prepare("DELETE FROM shop_services WHERE shop_id = ?");
        $s3->bind_param("i", $shop_id); $s3->execute(); $s3->close();

        $stmt = $conn->prepare("DELETE FROM shops WHERE id = ? AND status = 'active'");
        $stmt->bind_param("i", $shop_id);
        if ($stmt->execute()) {
            $_SESSION['toast'] = ['type' => 'success', 'message' => 'Shop deleted successfully'];
            $stmt->close();
            $conn->commit();
        } else {
            throw new Exception($stmt->error);
        }
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['toast'] = ['type' => 'error', 'message' => 'Error deleting shop: ' . $e->getMessage()];
    }
    header('Location: shops.php');
    exit();
}

// Get all shops - Filter for Cavite only, use prepared statement
$stmt = $conn->prepare("SELECT * FROM shops WHERE (LOWER(province) = 'cavite' OR LOWER(city) LIKE ?) AND status = 'active' ORDER BY created_at DESC");
if ($stmt) {
    $cavite_filter = '%cavite%';
    $stmt->bind_param("s", $cavite_filter);
    $stmt->execute();
    $shops = $stmt->get_result();
    $stmt->close();
} else {
    $shops = $conn->query("SELECT * FROM shops WHERE status = 'active' ORDER BY created_at DESC");
}

$page_title = 'Shop Locations - Cavite Auto Supplies & Services';
require_once __DIR__ . '/../../../includes/header.php';
require_once __DIR__ . '/../../../includes/sidebar.php';
?>

<div class="main-content">
    <?php require_once __DIR__ . '/../../../includes/topbar.php'; ?>
    <div class="page-content">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 30px 20px;
        }

        .page-header {
            margin-bottom: 30px;
        }

        .page-header h1 {
            color: #1a3a5c;
            font-size: 28px;
            margin-bottom: 10px;
        }

        .page-header p {
            color: #999;
        }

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
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.6);
            animation: fadeIn 0.3s;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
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
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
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

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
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

        .shops-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
        }

        .shop-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            transition: all 0.3s;
            border-left: 4px solid #1a3a5c;
        }

        .shop-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.12);
        }

        .shop-card-header {
            margin-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 12px;
        }

        .shop-card-title {
            font-size: 18px;
            font-weight: 700;
            color: #1a3a5c;
            margin-bottom: 5px;
        }

        .shop-card-location {
            font-size: 13px;
            color: #999;
        }

        .shop-card-info {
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
            min-width: 60px;
        }

        .info-value {
            color: #666;
            flex: 1;
            word-break: break-word;
        }

        .shop-card-actions {
            display: flex;
            gap: 10px;
        }

        .btn-delete {
            flex: 1;
            background: #dc3545;
            color: white;
            padding: 8px 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-delete:hover {
            background: #c62828;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }

        .empty-state-icon {
            font-size: 48px;
            margin-bottom: 15px;
        }

        .empty-state h2 {
            color: #1a3a5c;
            margin-bottom: 10px;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #1a3a5c;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }

        .back-link:hover {
            color: #2d5a8c;
        }
    </style>

<div class="container">
    <a href="../../dashboard.php" class="back-link">← Back to Dashboard</a>

    <div class="page-header">
        <h1><i class="fas fa-store" style="color:#1a3a5c;"></i> Shop Locations Management</h1>
        <p>Manage all automotive shop locations and their details</p>
    </div>

    <?php 
    // Display toast message if set
    if (isset($_SESSION['toast'])) {
        $toast = $_SESSION['toast'];
        $alert_class = $toast['type'] === 'success' ? 'alert-success' : 'alert-error';
    ?>
        <div class="alert <?php echo $alert_class; ?>"><?php echo $toast['message']; ?></div>
    <?php
        unset($_SESSION['toast']);
    }
    ?>

    <button class="btn-add" onclick="openAddShopModal()"><i class="fas fa-plus"></i> Add New Shop</button>

    <!-- Inline Add Shop Form (Testing) -->
    <div style="background: #f9f9f9; padding: 20px; border-radius: 8px; margin-bottom: 25px; border: 1px solid #ddd;">
        <h3 style="color: #1a3a5c; margin-bottom: 15px;">Quick Add Shop</h3>
        <form method="POST" action="shops.php" style="max-width: 600px;">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <input type="hidden" name="add_shop" value="1">
            
            <div style="margin-bottom: 12px;">
                <input type="text" name="shop_name" required placeholder="Shop Name *" maxlength="255" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px;">
            </div>
            
            <div style="margin-bottom: 12px;">
                <input type="text" name="location" required placeholder="Location *" maxlength="255" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px;">
            </div>
            
            <div style="margin-bottom: 12px;">
                <textarea name="address" required placeholder="Address *" maxlength="500" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px; resize: vertical; min-height: 80px;"></textarea>
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 12px;">
                <input type="text" name="city" required placeholder="City *" maxlength="100" style="padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px;">
                <input type="text" name="postal_code" placeholder="Postal Code" maxlength="10" style="padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px;">
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 12px;">
                <input type="tel" name="phone" placeholder="Phone" maxlength="20" style="padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px;">
                <input type="email" name="email" placeholder="Email" maxlength="100" style="padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px;">
            </div>
            
            <input type="hidden" name="province" value="Cavite">
            
            <button type="submit" style="width: 100%; background: #28a745; color: white; padding: 12px 25px; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; font-size: 14px;"><i class="fas fa-check"></i> Add Shop</button>
        </form>
    </div>

    <?php if ($shops->num_rows > 0) { ?>
        <div class="shops-grid">
            <?php while ($shop = $shops->fetch_assoc()) { ?>
                <div class="shop-card">
                    <div class="shop-card-header">
                        <div class="shop-card-title"><?php echo htmlspecialchars($shop['shop_name']); ?></div>
                        <div class="shop-card-location"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($shop['location']); ?></div>
                    </div>

                    <div class="shop-card-info">
                        <div class="info-row">
                            <span class="info-label">Address:</span>
                            <span class="info-value"><?php echo htmlspecialchars($shop['address']); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">City:</span>
                            <span class="info-value"><?php echo htmlspecialchars($shop['city']); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Phone:</span>
                            <span class="info-value"><?php echo htmlspecialchars($shop['phone']); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Email:</span>
                            <span class="info-value"><?php echo htmlspecialchars($shop['email']); ?></span>
                        </div>
                    </div>

                    <div class="shop-card-actions">
                        <form method="POST" style="flex: 1;">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                            <input type="hidden" name="shop_id" value="<?php echo $shop['id']; ?>">
                            <input type="hidden" name="delete_shop" value="1">
                            <button type="submit" class="btn-delete" style="width: 100%;" onclick="return confirm('Delete this shop?');"><i class="fas fa-trash"></i> Delete</button>
                        </form>
                    </div>
                </div>
            <?php } ?>
        </div>
    <?php } else { ?>
        <div class="empty-state">
            <div class="empty-state-icon"><i class="fas fa-store" style="font-size:48px;color:#94a3b8;"></i></div>
            <h2>No Shops Added Yet</h2>
            <p>Click "Add New Shop" to get started</p>
        </div>
    <?php } ?>
</div>

<!-- Add Shop Modal -->
<div id="addShopModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <span><i class="fas fa-plus"></i> Add New Shop Location</span>
            <button class="close-modal" onclick="closeAddShopModal()">&times;</button>
        </div>

        <form id="shopForm" method="POST" action="shops.php">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <input type="hidden" name="add_shop" value="1">
            <div class="form-group">
                <label for="shop_name">Shop Name *</label>
                <input type="text" id="shop_name" name="shop_name" required placeholder="Enter shop name" maxlength="255">
            </div>

            <div class="form-group">
                <label for="location">Location *</label>
                <input type="text" id="location" name="location" required placeholder="e.g., Main Branch, Downtown" maxlength="255">
            </div>

            <div class="form-group">
                <label for="address">Street Address *</label>
                <textarea id="address" name="address" required placeholder="Enter full street address" maxlength="500"></textarea>
            </div>

            <div class="form-group">
                <label for="city">City *</label>
                <input type="text" id="city" name="city" required placeholder="e.g., Cavite City" maxlength="100">
            </div>

            <div class="form-group">
                <label for="province">Province *</label>
                <input type="text" id="province" name="province" value="Cavite" placeholder="Cavite" readonly maxlength="100">
            </div>

            <div class="form-group">
                <label for="postal_code">Postal Code</label>
                <input type="text" id="postal_code" name="postal_code" placeholder="e.g., 4100" maxlength="10" pattern="[0-9]{4}">
            </div>

            <div class="form-group">
                <label for="phone">Phone Number</label>
                <input type="tel" id="phone" name="phone" placeholder="Enter phone number" maxlength="20">
            </div>

            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" placeholder="Enter email address" maxlength="100">
            </div>

            <div class="form-buttons">
                <button type="submit" class="btn-submit"><i class="fas fa-check"></i> Add Shop</button>
                <button type="button" class="btn-cancel" onclick="closeAddShopModal()">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openAddShopModal() {
        document.getElementById('shopForm').reset();
        document.getElementById('addShopModal').classList.add('active');
    }

    function closeAddShopModal() {
        document.getElementById('addShopModal').classList.remove('active');
    }

    window.onclick = function(event) {
        const modal = document.getElementById('addShopModal');
        if (event.target === modal) {
            closeAddShopModal();
        }
    }
</script>
    </div>
</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>

