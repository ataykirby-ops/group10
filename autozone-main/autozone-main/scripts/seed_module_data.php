<?php
/**
 * Seed sample data for all modules so they have content to display.
 */
require_once __DIR__ . '/../config/db.php';

echo "=== Seeding Sample Data for All Modules ===" . PHP_EOL;

// --- CRM Leads ---
$r = $conn->query("SELECT COUNT(*) as cnt FROM crm_leads");
$cnt = $r->fetch_assoc()['cnt'];
if ($cnt == 0) {
    $leads = [
        ['Juan dela Cruz', 'juan@gmail.com', '09171234567', 'walk_in', 'new'],
        ['Maria Santos', 'maria.santos@yahoo.com', '09181234568', 'referral', 'contacted'],
        ['Carlos Reyes', 'creyes@gmail.com', '09191234569', 'online', 'qualified'],
        ['Ana Garcia', 'ana.garcia@outlook.com', '09201234570', 'walk_in', 'new'],
        ['Pedro Lim', 'pedro.lim@gmail.com', '09211234571', 'social_media', 'contacted'],
    ];
    $stmt = $conn->prepare("INSERT INTO crm_leads (name, email, phone, source, status) VALUES (?, ?, ?, ?, ?)");
    foreach ($leads as $lead) {
        $stmt->bind_param("sssss", ...$lead);
        $stmt->execute();
    }
    echo "  CRM Leads: seeded " . count($leads) . " leads" . PHP_EOL;
} else {
    echo "  CRM Leads: already has $cnt rows, skipping" . PHP_EOL;
}

// --- CRM Interactions ---
$r = $conn->query("SELECT COUNT(*) as cnt FROM crm_interactions");
$cnt = $r->fetch_assoc()['cnt'];
if ($cnt == 0) {
    // Get first lead and first user
    $lead_r = $conn->query("SELECT id FROM crm_leads ORDER BY id LIMIT 1");
    $lead = $lead_r->fetch_assoc();
    $user_r = $conn->query("SELECT id FROM users WHERE role = 'admin' ORDER BY id LIMIT 1");
    $user = $user_r->fetch_assoc();
    
    if ($lead && $user) {
        $interactions = [
            [$lead['id'], $user['id'], 'phone_call', 'Initial inquiry about oil change service'],
            [$lead['id'], $user['id'], 'email', 'Sent quotation for bulk auto parts order'],
        ];
        $stmt = $conn->prepare("INSERT INTO crm_interactions (lead_id, user_id, interaction_type, notes) VALUES (?, ?, ?, ?)");
        foreach ($interactions as $ix) {
            $stmt->bind_param("iiss", ...$ix);
            $stmt->execute();
        }
        echo "  CRM Interactions: seeded " . count($interactions) . " interactions" . PHP_EOL;
    }
} else {
    echo "  CRM Interactions: already has $cnt rows, skipping" . PHP_EOL;
}

// --- Employee Leaves ---
$r = $conn->query("SELECT COUNT(*) as cnt FROM employee_leaves");
$cnt = $r->fetch_assoc()['cnt'];
if ($cnt == 0) {
    $emp_r = $conn->query("SELECT id FROM employees ORDER BY id LIMIT 3");
    $emp_ids = [];
    while ($row = $emp_r->fetch_assoc()) { $emp_ids[] = $row['id']; }
    
    if (count($emp_ids) >= 2) {
        $leaves = [
            [$emp_ids[0], 'vacation', date('Y-m-d', strtotime('+7 days')), date('Y-m-d', strtotime('+9 days')), 'Family trip to Baguio', 'pending'],
            [$emp_ids[1], 'sick', date('Y-m-d', strtotime('+1 day')), date('Y-m-d', strtotime('+2 days')), 'Medical check-up', 'pending'],
        ];
        $stmt = $conn->prepare("INSERT INTO employee_leaves (employee_id, leave_type, start_date, end_date, reason, status) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($leaves as $lv) {
            $stmt->bind_param("isssss", ...$lv);
            $stmt->execute();
        }
        echo "  Employee Leaves: seeded " . count($leaves) . " leave requests" . PHP_EOL;
    }
} else {
    echo "  Employee Leaves: already has $cnt rows, skipping" . PHP_EOL;
}

// --- Purchase Orders ---
$r = $conn->query("SELECT COUNT(*) as cnt FROM purchase_orders");
$cnt = $r->fetch_assoc()['cnt'];
if ($cnt == 0) {
    $sup_r = $conn->query("SELECT id FROM suppliers WHERE status = 'active' ORDER BY id LIMIT 1");
    $supplier = $sup_r->fetch_assoc();
    $user_r = $conn->query("SELECT id FROM users WHERE role IN ('admin','manager') ORDER BY id LIMIT 1");
    $user = $user_r->fetch_assoc();
    
    if ($supplier && $user) {
        $po_number = 'PO-' . time() . '-001';
        $total = 5100.00;
        $stmt = $conn->prepare("INSERT INTO purchase_orders (order_number, supplier_id, created_by, status, total_amount) VALUES (?, ?, ?, 'pending', ?)");
        $stmt->bind_param("siid", $po_number, $supplier['id'], $user['id'], $total);
        $stmt->execute();
        $po_id = $stmt->insert_id;
        
        // Add PO items
        $supply_r = $conn->query("SELECT id, unit_price FROM auto_supplies ORDER BY id LIMIT 2");
        $supplies = $supply_r->fetch_all(MYSQLI_ASSOC);
        
        $item_stmt = $conn->prepare("INSERT INTO purchase_order_items (purchase_order_id, supply_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)");
        foreach ($supplies as $sup) {
            $qty = 5;
            $up = floatval($sup['unit_price']);
            $sub = $qty * $up;
            $item_stmt->bind_param("iiidd", $po_id, $sup['id'], $qty, $up, $sub);
            $item_stmt->execute();
        }
        echo "  Purchase Orders: seeded 1 PO with " . count($supplies) . " items" . PHP_EOL;
    }
} else {
    echo "  Purchase Orders: already has $cnt rows, skipping" . PHP_EOL;
}

// --- Bookings (sample) ---
$r = $conn->query("SELECT COUNT(*) as cnt FROM bookings");
$cnt = $r->fetch_assoc()['cnt'];
if ($cnt == 0) {
    $cust_r = $conn->query("SELECT id FROM customers ORDER BY id LIMIT 2");
    $cust_ids = [];
    while ($row = $cust_r->fetch_assoc()) { $cust_ids[] = $row['id']; }
    
    $shop_r = $conn->query("SELECT id FROM shops WHERE status = 'active' ORDER BY id LIMIT 1");
    $shop = $shop_r->fetch_assoc();
    
    $svc_r = $conn->query("SELECT id FROM auto_services WHERE status IN ('active','available') ORDER BY id LIMIT 2");
    $svc_ids = [];
    while ($row = $svc_r->fetch_assoc()) { $svc_ids[] = $row['id']; }
    
    if (count($cust_ids) >= 2 && $shop && count($svc_ids) >= 2) {
        $bookings = [
            [$cust_ids[0], $shop['id'], $svc_ids[0], date('Y-m-d', strtotime('+3 days')), '09:00:00', 'pending', 'Oil change for sedan'],
            [$cust_ids[1], $shop['id'], $svc_ids[1], date('Y-m-d', strtotime('+5 days')), '14:00:00', 'approved', 'Brake inspection needed'],
        ];
        $stmt = $conn->prepare("INSERT INTO bookings (customer_id, shop_id, service_id, booking_date, booking_time, status, notes) VALUES (?, ?, ?, ?, ?, ?, ?)");
        foreach ($bookings as $bk) {
            $stmt->bind_param("iiissss", ...$bk);
            $stmt->execute();
        }
        echo "  Bookings: seeded " . count($bookings) . " bookings" . PHP_EOL;
    }
} else {
    echo "  Bookings: already has $cnt rows, skipping" . PHP_EOL;
}

// --- Shopping Cart (sample for testing checkout) ---
$r = $conn->query("SELECT COUNT(*) as cnt FROM shopping_cart");
$cnt = $r->fetch_assoc()['cnt'];
if ($cnt == 0) {
    $cust_r = $conn->query("SELECT id FROM customers ORDER BY id LIMIT 1");
    $cust = $cust_r->fetch_assoc();
    $sup_r = $conn->query("SELECT id, unit_price FROM auto_supplies WHERE status = 'active' ORDER BY id LIMIT 2");
    $sups = $sup_r->fetch_all(MYSQLI_ASSOC);
    
    if ($cust && count($sups) >= 2) {
        $stmt = $conn->prepare("INSERT INTO shopping_cart (customer_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)");
        foreach ($sups as $sup) {
            $qty = 2;
            $up = floatval($sup['unit_price']);
            $stmt->bind_param("iiid", $cust['id'], $sup['id'], $qty, $up);
            $stmt->execute();
        }
        echo "  Shopping Cart: seeded " . count($sups) . " cart items for customer #" . $cust['id'] . PHP_EOL;
    }
} else {
    echo "  Shopping Cart: already has $cnt rows, skipping" . PHP_EOL;
}

echo PHP_EOL . "=== Sample Data Seeding Complete ===" . PHP_EOL;
