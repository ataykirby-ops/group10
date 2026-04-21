<?php


include '../config/db.php';

$conn->begin_transaction();
$success_count = 0;
$error_count = 0;

try {
    
    echo "=== Step 4: Booking System ===\n";
    
    $check = $conn->query("SHOW TABLES LIKE 'bookings'");
    if ($check->num_rows == 0) {
        $sql = "CREATE TABLE bookings (
            id INT PRIMARY KEY AUTO_INCREMENT,
            customer_id INT NOT NULL,
            shop_id INT NOT NULL,
            service_id INT NOT NULL,
            booking_date DATE NOT NULL,
            booking_time TIME NOT NULL,
            status VARCHAR(50) DEFAULT 'pending' COMMENT 'pending, confirmed, completed, cancelled',
            estimated_cost DECIMAL(10, 2),
            notes TEXT,
            booking_id VARCHAR(50) UNIQUE NOT NULL COMMENT 'Human-readable booking reference',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            KEY idx_customer_booking (customer_id),
            KEY idx_shop_booking (shop_id),
            KEY idx_status (status),
            KEY idx_booking_id (booking_id),
            
            FOREIGN KEY (customer_id) REFERENCES customers(id),
            FOREIGN KEY (shop_id) REFERENCES shops(id),
            FOREIGN KEY (service_id) REFERENCES auto_services(id)
        )";
        
        if ($conn->query($sql)) {
            echo "✅ Created bookings table\n";
            $success_count++;
        } else {
            throw new Exception("Failed to create bookings table: " . $conn->error);
        }
    } else {
        echo "✓ bookings table already exists\n";
    }

    
    echo "\n=== Step 5: Parts Purchase System ===\n";
    
    $check = $conn->query("SHOW TABLES LIKE 'shopping_cart'");
    if ($check->num_rows == 0) {
        $sql = "CREATE TABLE shopping_cart (
            id INT PRIMARY KEY AUTO_INCREMENT,
            customer_id INT NOT NULL,
            product_id INT NOT NULL,
            quantity INT NOT NULL DEFAULT 1,
            unit_price DECIMAL(10, 2) NOT NULL,
            added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            
            UNIQUE KEY unique_cart_item (customer_id, product_id),
            FOREIGN KEY (customer_id) REFERENCES customers(id),
            FOREIGN KEY (product_id) REFERENCES auto_supplies(id)
        )";
        
        if ($conn->query($sql)) {
            echo "✅ Created shopping_cart table\n";
            $success_count++;
        } else {
            throw new Exception("Failed to create shopping_cart table: " . $conn->error);
        }
    } else {
        echo "✓ shopping_cart table already exists\n";
    }

    $check = $conn->query("SHOW TABLES LIKE 'order_items'");
    if ($check->num_rows == 0) {
        $sql = "CREATE TABLE order_items (
            id INT PRIMARY KEY AUTO_INCREMENT,
            order_id INT NOT NULL,
            product_id INT NOT NULL,
            quantity INT NOT NULL,
            unit_price DECIMAL(10, 2) NOT NULL,
            subtotal DECIMAL(10, 2) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            
            FOREIGN KEY (order_id) REFERENCES orders(id),
            FOREIGN KEY (product_id) REFERENCES auto_supplies(id)
        )";
        
        if ($conn->query($sql)) {
            echo "✅ Created order_items table\n";
            $success_count++;
        } else {
            throw new Exception("Failed to create order_items table: " . $conn->error);
        }
    } else {
        echo "✓ order_items table already exists\n";
    }

    $check = $conn->query("SHOW COLUMNS FROM orders LIKE 'order_type'");
    if ($check->num_rows == 0) {
        $conn->query("ALTER TABLE orders ADD COLUMN order_type VARCHAR(50) DEFAULT 'service'");
        echo "✅ Added order_type column to orders table\n";
        $success_count++;
    }

    $check = $conn->query("SHOW COLUMNS FROM orders LIKE 'payment_method'");
    if ($check->num_rows == 0) {
        $conn->query("ALTER TABLE orders ADD COLUMN payment_method VARCHAR(50) DEFAULT 'cash_on_delivery'");
        echo "✅ Added payment_method column to orders table\n";
        $success_count++;
    }

    $check = $conn->query("SHOW COLUMNS FROM orders LIKE 'payment_status'");
    if ($check->num_rows == 0) {
        $conn->query("ALTER TABLE orders ADD COLUMN payment_status VARCHAR(50) DEFAULT 'pending'");
        echo "✅ Added payment_status column to orders table\n";
        $success_count++;
    }

    $check = $conn->query("SHOW COLUMNS FROM orders LIKE 'booking_id'");
    if ($check->num_rows == 0) {
        $conn->query("ALTER TABLE orders ADD COLUMN booking_id INT");
        echo "✅ Added booking_id column to orders table\n";
        $success_count++;
    }

    $check = $conn->query("SHOW COLUMNS FROM orders LIKE 'delivery_address'");
    if ($check->num_rows == 0) {
        $conn->query("ALTER TABLE orders ADD COLUMN delivery_address TEXT");
        echo "✅ Added delivery_address column to orders table\n";
        $success_count++;
    }

    
    echo "\n=== Step 6: Ratings & Reviews System ===\n";
    
    $check = $conn->query("SHOW TABLES LIKE 'shop_ratings'");
    if ($check->num_rows == 0) {
        $sql = "CREATE TABLE shop_ratings (
            id INT PRIMARY KEY AUTO_INCREMENT,
            shop_id INT NOT NULL,
            customer_id INT NOT NULL,
            booking_id INT,
            rating INT NOT NULL COMMENT '1-5 star rating',
            review_text TEXT,
            is_helpful_count INT DEFAULT 0 COMMENT 'Number of people who found review helpful',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            UNIQUE KEY unique_booking_review (booking_id, customer_id),
            KEY idx_shop_rating (shop_id),
            KEY idx_customer_rating (customer_id),
            KEY idx_created (created_at),
            
            FOREIGN KEY (shop_id) REFERENCES shops(id),
            FOREIGN KEY (customer_id) REFERENCES customers(id),
            FOREIGN KEY (booking_id) REFERENCES bookings(id)
        )";
        
        if ($conn->query($sql)) {
            echo "✅ Created shop_ratings table\n";
            $success_count++;
        } else {
            throw new Exception("Failed to create shop_ratings table: " . $conn->error);
        }
    } else {
        echo "✓ shop_ratings table already exists\n";
    }

    $check = $conn->query("SHOW COLUMNS FROM shops LIKE 'avg_rating'");
    if ($check->num_rows == 0) {
        $conn->query("ALTER TABLE shops ADD COLUMN avg_rating DECIMAL(2, 1) DEFAULT 0");
        echo "✅ Added avg_rating column to shops table\n";
        $success_count++;
    }

    $check = $conn->query("SHOW COLUMNS FROM shops LIKE 'review_count'");
    if ($check->num_rows == 0) {
        $conn->query("ALTER TABLE shops ADD COLUMN review_count INT DEFAULT 0");
        echo "✅ Added review_count column to shops table\n";
        $success_count++;
    }

    $check = $conn->query("SHOW COLUMNS FROM shops LIKE 'dss_score'");
    if ($check->num_rows == 0) {
        $conn->query("ALTER TABLE shops ADD COLUMN dss_score DECIMAL(5, 2) DEFAULT 50 COMMENT 'Decision Support System ranking score'");
        echo "✅ Added dss_score column to shops table\n";
        $success_count++;
    }

    $check = $conn->query("SHOW COLUMNS FROM auto_services LIKE 'estimated_duration'");
    if ($check->num_rows == 0) {
        $conn->query("ALTER TABLE auto_services ADD COLUMN estimated_duration INT COMMENT 'duration in minutes'");
        echo "✅ Added estimated_duration column to auto_services table\n";
        $success_count++;
    }

    
    echo "\n=== Service Availability System ===\n";
    
    $check = $conn->query("SHOW TABLES LIKE 'service_availability'");
    if ($check->num_rows == 0) {
        $sql = "CREATE TABLE service_availability (
            id INT PRIMARY KEY AUTO_INCREMENT,
            service_id INT NOT NULL,
            shop_id INT NOT NULL,
            date DATE NOT NULL,
            available_slots INT DEFAULT 10,
            booked_slots INT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            UNIQUE KEY unique_availability (service_id, shop_id, date),
            FOREIGN KEY (service_id) REFERENCES auto_services(id),
            FOREIGN KEY (shop_id) REFERENCES shops(id)
        )";
        
        if ($conn->query($sql)) {
            echo "✅ Created service_availability table\n";
            $success_count++;
        } else {
            throw new Exception("Failed to create service_availability table: " . $conn->error);
        }
    } else {
        echo "✓ service_availability table already exists\n";
    }

    $conn->commit();

    echo "\n========================================\n";
    echo "✅ Migration completed successfully!\n";
    echo "Total successful operations: {$success_count}\n";
    echo "========================================\n";

} catch (Exception $e) {
    $conn->rollback();
    echo "\n❌ Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}

$conn->close();
exit(0);
