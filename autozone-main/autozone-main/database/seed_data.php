<?php
include '../config/db.php';

echo "<h1>🌱 Seeding Database...</h1>";
echo "<pre>";

$conn->query("SET FOREIGN_KEY_CHECKS = 0");

$tables = ['rbac_user_roles', 'rbac_role_permissions', 'rbac_roles', 'users', 'suppliers', 'shops', 'customers', 'auto_supplies', 'auto_services', 'orders', 'order_items', 'service_history', 'inventory_transactions', 'audit_logs', 'inventory_alerts', 'tenants'];

foreach ($tables as $table) {
    try {
        $conn->query("TRUNCATE TABLE $table");
        echo "Cleared table: $table\n";
    } catch (Exception $e) {
        echo "Warning: Could not clear $table (" . $e->getMessage() . ")\n";
    }
}

$conn->query("SET FOREIGN_KEY_CHECKS = 1");

echo "\n--- Applying Schema Fixes ---\n";

$check = $conn->query("SHOW COLUMNS FROM service_history LIKE 'description'");
if ($check->num_rows == 0) {
    $conn->query("ALTER TABLE service_history ADD COLUMN description TEXT AFTER technician");
    echo "Fixed: Added 'description' column to service_history\n";
}

$check = $conn->query("SHOW COLUMNS FROM service_history LIKE 'cost'");
if ($check->num_rows == 0) {
    $conn->query("ALTER TABLE service_history ADD COLUMN cost DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER description");
    echo "Fixed: Added 'cost' column to service_history\n";
}

$conn->query("INSERT INTO tenants (slug, name) VALUES ('default', 'Cavite Auto DSS')");
echo "✅ Default tenant seeded\n";

$password = password_hash('password123', PASSWORD_DEFAULT);
$sql = "INSERT INTO users (tenant_id, password, full_name, role, email) VALUES 
(1, '$password', 'System Administrator', 'admin', 'admin@caviteauto.local'),
(1, '$password', 'Operations Manager', 'manager', 'manager@caviteauto.local'),
(1, '$password', 'Front Desk Staff', 'staff', 'staff@caviteauto.local')";
$conn->query($sql);
echo "✅ Users seeded (admin/password123)\n";

$sql = "INSERT INTO shops (shop_name, location, phone, email, address, city, province) VALUES 
('Cavite Auto Center', 'Imus', '09171234567', 'juan@cac.com', '123 Aguinaldo Hwy, Imus', 'Imus', 'Cavite'),
('Dasma Car Care', 'Dasmarinas', '09181234567', 'pedro@dcc.com', '45 Governor Dr, Dasmarinas', 'Dasmarinas', 'Cavite'),
('Bacoor Tire & Supply', 'Bacoor', '09191234567', 'maria@bts.com', '88 Molino Blvd, Bacoor', 'Bacoor', 'Cavite')";
$conn->query($sql);
echo "✅ Shops seeded\n";

$sql = "INSERT INTO suppliers (supplier_name, contact_person, email, phone, address, city, province) VALUES 
('Top Gear Parts', 'Mike Reyes', 'mike@topgear.com', '09151112222', 'Alabang-Zapote Rd', 'Muntinlupa', 'Metro Manila'),
('Cavite Battery Hub', 'Sarah Geronimo', 'sarah@cbh.com', '09163334444', 'Aguinaldo Hwy', 'Imus', 'Cavite'),
('Goodyear Tires Ph', 'Rico Blanco', 'rico@goodyear.com', '09175556666', 'Rosario', 'Pasig', 'Metro Manila')";
$conn->query($sql);
echo "✅ Suppliers seeded\n";

$sql = "INSERT INTO customers (customer_name, phone, email, address) VALUES 
('Arnel Pineda', '09201234567', 'arnel@gmail.com', 'Silang, Cavite'),
('Lea Salonga', '09211234567', 'lea@gmail.com', 'Tagaytay, Cavite'),
('Gary V', '09221234567', 'gary@gmail.com', 'Kawit, Cavite')";
$conn->query($sql);
echo "✅ Customers seeded\n";

$sql = "INSERT INTO auto_supplies (sku, part_name, category, description, unit_price, quantity, min_stock, supplier_id, status) VALUES 
('OIL-SYN-001', 'Synthetic Motor Oil 1L', 'Fluids', 'Fully synthetic 5W-30', 850.00, 50, 20, 1, 'active'),
('FIL-OIL-002', 'Oil Filter (General)', 'Filters', 'Standard oil filter', 350.00, 100, 30, 1, 'active'),
('PAD-BRK-003', 'Brake Pads (Front)', 'Brakes', 'Ceramic brake pads set', 1200.00, 15, 10, 2, 'active'),
('BAT-1SM-004', 'Car Battery 1SM', 'Electrical', 'Maintenance Free Battery', 4500.00, 5, 5, 2, 'active'),
('TIR-R15-005', 'Tire 185/65 R15', 'Tires', 'All-season tire', 3200.00, 8, 12, 3, 'active'),
('WIP-BLD-006', 'Wiper Blades 22\"', 'Accessories', 'Premium silicon wiper', 450.00, 25, 10, 1, 'active')";
$conn->query($sql);
echo "✅ Supplies seeded\n";

$sql = "INSERT INTO auto_services (service_type, category, description, price, status, duration_minutes, estimated_duration) VALUES 
('Change Oil Package', 'Maintenance', 'Labor for change oil', 500.00, 'available', 60, 60),
('Brake Cleaning', 'Brake Service', '4-wheel brake cleaning', 800.00, 'available', 60, 60),
('Underchassis Check', 'Maintenance', 'Full underchassis inspection', 1500.00, 'available', 60, 60),
('Tire Rotation', 'Tire Service', 'Rotate all 4 tires', 400.00, 'available', 45, 45),
('Preventive Maintenance', 'Maintenance', 'General preventive maintenance inspection and tune-up', 1800.00, 'available', 90, 90),
('Wheel Alignment', 'Tire Service', 'Four-wheel alignment and steering correction', 1200.00, 'available', 60, 60),
('Battery Health Check', 'Electrical', 'Battery voltage, charging, and terminal inspection', 350.00, 'available', 30, 30),
('Aircon Cleaning', 'Air Conditioning', 'Cabin cooling inspection and evaporator cleaning', 2500.00, 'available', 120, 120),
('Engine Tune-Up', 'Maintenance', 'Spark plug, idle, and engine performance tuning', 2200.00, 'available', 120, 120),
('Tire Balancing', 'Tire Service', 'Wheel balancing for smoother and safer driving', 600.00, 'available', 45, 45)";
$conn->query($sql);
echo "✅ Services Catalog seeded\n";

$dates = [
    date('Y-m-d', strtotime('-2 months')),
    date('Y-m-d', strtotime('-1 month')),
    date('Y-m-d', strtotime('-5 days')),
    date('Y-m-d')
];

$order_count = 1;
foreach ($dates as $date) {
    try {
        $order_num = 'ORD-SEED-' . str_pad($order_count, 3, '0', STR_PAD_LEFT);
        $cust_id = rand(1, 3);
        $shop_id = rand(1, 3);

        $conn->query("INSERT INTO orders (order_number, customer_id, shop_id, order_date, total_amount, status) 
                      VALUES ('$order_num', $cust_id, $shop_id, '$date', 0, 'completed')");
        $order_id = $conn->insert_id;

        $total = 0;
        $num_items = rand(1, 3);
        for ($i = 0; $i < $num_items; $i++) {
            $supply_id = rand(1, 4); 
            $qty = rand(1, 5);

            $res = $conn->query("SELECT unit_price FROM auto_supplies WHERE id = $supply_id")->fetch_assoc();
            if ($res) {
                $price = $res['unit_price'];
                $subtotal = $price * $qty;
                $total += $subtotal;

                $conn->query("INSERT INTO order_items (order_id, supply_id, quantity, unit_price, subtotal) 
                              VALUES ($order_id, $supply_id, $qty, $price, $subtotal)");

                
                $conn->query("INSERT INTO inventory_transactions (supply_id, transaction_type, quantity_change, reason, old_quantity, new_quantity, reference_id)
                              VALUES ($supply_id, 'sold', -$qty, 'Order #$order_num', 100, 100-$qty, $order_id)");
            }
        }

        $conn->query("UPDATE orders SET total_amount = $total WHERE id = $order_id");
        $order_count++;
    } catch (Exception $e) {
        echo "Error seeding order $order_num: " . $e->getMessage() . "\n";
    }
}
echo "✅ Orders seeded\n";


foreach ($dates as $date) {
    if (rand(0, 1))
        continue; 
    $shop_id = rand(1, 3);
    $cust_id = rand(1, 3);
    $tech = ['Mario', 'Luigi', 'Toad'][rand(0, 2)];
    $cost = rand(500, 3000);
    $service_id = rand(1, 4);

    try {
        $conn->query("INSERT INTO service_history (shop_id, customer_id, service_id, service_date, technician, description, cost, vehicle_info)
                      VALUES ($shop_id, $cust_id, $service_id, '$date', '$tech', 'Preventive Maintenance', $cost, 'Honda Civic')");
    } catch (Exception $e) { 
    }
}
echo "✅ Service History seeded\n";


$today = date('Y-m-d');


$conn->query("INSERT INTO orders (order_number, customer_id, shop_id, order_date, total_amount, status) 
              VALUES ('ORD-PEND-001', 1, 1, '$today', 1500.00, 'pending'),
                     ('ORD-PEND-002', 2, 2, '$today', 2500.00, 'pending')");
echo "✅ Pending Orders seeded (2 items)\n";


$conn->query("INSERT INTO service_history (shop_id, customer_id, service_id, service_date, technician, description, cost, vehicle_info)
              VALUES (1, 1, 1, '$today', 'Mario', 'Urgent Brake Check', 1200.00, 'Toyota Fortuner'),
                     (2, 2, 2, '$today', 'Luigi', 'Change Oil - Priority', 3500.00, 'Mitsubishi Montero')");
echo "✅ Today's Jobs seeded (2 items)\n";

echo "</pre>";
echo "<h2 style='color:green'>Database Seeded Successfully!</h2>";
echo "<a href='../index.php'>Go to Login</a>";
?>
