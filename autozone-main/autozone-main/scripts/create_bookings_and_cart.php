<?php

include __DIR__ . '/../config/db.php';

function addColumnIfNotExists($conn, $table, $column, $definition) {
    $result = $conn->query("SHOW COLUMNS FROM $table LIKE '$column'");
    if ($result->num_rows === 0) {
        $sql = "ALTER TABLE $table ADD $column $definition";
        if ($conn->query($sql)) {
            echo "✅ Added column $column to table $table.\n";
            return true;
        } else {
            echo "❌ Failed to add column $column: " . $conn->error . "\n";
            return false;
        }
    } else {
        echo "ℹ️  Column $column already exists.\n";
        return true;
    }
}

echo "🔄 Starting bookings & orders enhancement migration...\n";
echo "================================================\n\n";

$create_bookings = "CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    shop_id INT NOT NULL,
    service_id INT,
    booking_date DATE NOT NULL,
    booking_time TIME NOT NULL,
    status VARCHAR(20) DEFAULT 'pending',
    estimated_cost DECIMAL(10, 2),
    notes TEXT,
    booking_id VARCHAR(50) UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES auto_services(id) ON DELETE SET NULL,
    INDEX idx_customer_booking (customer_id, booking_date),
    INDEX idx_shop_booking (shop_id, booking_date),
    INDEX idx_status (status),
    INDEX idx_booking_id (booking_id)
)";

if ($conn->query($create_bookings)) {
    echo "✅ Created bookings table.\n";
} else {
    echo "ℹ️  bookings table already exists.\n";
}

addColumnIfNotExists($conn, 'orders', 'order_type', "VARCHAR(20) DEFAULT 'service'");
addColumnIfNotExists($conn, 'orders', 'payment_method', "VARCHAR(50)");
addColumnIfNotExists($conn, 'orders', 'payment_status', "VARCHAR(20) DEFAULT 'pending'");
addColumnIfNotExists($conn, 'orders', 'booking_id', "INT");
addColumnIfNotExists($conn, 'orders', 'delivery_address', "TEXT");
addColumnIfNotExists($conn, 'orders', 'notes', "TEXT");

$create_cart = "CREATE TABLE IF NOT EXISTS shopping_cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT DEFAULT 1,
    unit_price DECIMAL(10, 2),
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_cart (customer_id, product_id),
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    INDEX idx_customer (customer_id)
)";

if ($conn->query($create_cart)) {
    echo "✅ Created shopping_cart table.\n";
} else {
    echo "ℹ️  shopping_cart table already exists.\n";
}

addColumnIfNotExists($conn, 'auto_services', 'estimated_duration', "INT DEFAULT 60");
addColumnIfNotExists($conn, 'auto_services', 'availability', "TEXT");
addColumnIfNotExists($conn, 'auto_services', 'max_daily_bookings', "INT DEFAULT 10");

$create_availability = "CREATE TABLE IF NOT EXISTS service_availability (
    id INT AUTO_INCREMENT PRIMARY KEY,
    service_id INT NOT NULL,
    shop_id INT NOT NULL,
    date DATE NOT NULL,
    available_slots INT DEFAULT 10,
    booked_slots INT DEFAULT 0,
    FOREIGN KEY (service_id) REFERENCES auto_services(id) ON DELETE CASCADE,
    FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE CASCADE,
    UNIQUE KEY unique_availability (service_id, shop_id, date),
    INDEX idx_date (date)
)";

if ($conn->query($create_availability)) {
    echo "✅ Created service_availability table.\n";
} else {
    echo "ℹ️  service_availability table already exists.\n";
}

$services = $conn->query("SELECT id FROM auto_services LIMIT 10");
$shops = $conn->query("SELECT id FROM shops LIMIT 10");

$all_shops = [];
while ($shop = $shops->fetch_assoc()) {
    $all_shops[] = $shop['id'];
}

$service_rows = [];
while ($service = $services->fetch_assoc()) {
    $service_rows[] = $service['id'];
}

$today = new DateTime();
for ($i = 1; $i <= 30; $i++) {
    $date = $today->modify('+1 day')->format('Y-m-d');
    
    foreach ($service_rows as $service_id) {
        foreach ($all_shops as $shop_id) {
            $stmt = $conn->prepare("
                INSERT IGNORE INTO service_availability (service_id, shop_id, date, available_slots)
                VALUES (?, ?, ?, 10)
            ");
            $stmt->bind_param("iis", $service_id, $shop_id, $date);
            $stmt->execute();
            $stmt->close();
        }
    }
}

echo "✅ Generated service availability for 30 days.\n";

echo "\n================================================\n";
echo "✅ Migration completed successfully!\n";
echo "================================================\n";
echo "\n✨ New Tables & Features:\n";
echo "  • bookings - Service reservations\n";
echo "  • shopping_cart - Parts purchase cart\n";
echo "  • service_availability - Slot management\n";
echo "  • Enhanced orders table for flexibility\n";
?>
