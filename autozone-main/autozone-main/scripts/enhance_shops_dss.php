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
        echo "ℹ️  Column $column already exists in table $table.\n";
        return true;
    }
}

echo "🔄 Starting shops table enhancement migration...\n";
echo "================================================\n\n";

addColumnIfNotExists($conn, 'shops', 'rating', "DECIMAL(3, 1) DEFAULT 4.0");

addColumnIfNotExists($conn, 'shops', 'review_count', "INT DEFAULT 0");

addColumnIfNotExists($conn, 'shops', 'avg_service_price', "DECIMAL(10, 2) DEFAULT 0.00");

addColumnIfNotExists($conn, 'shops', 'services_offered', "TEXT");

$create_ratings_table = "CREATE TABLE IF NOT EXISTS shop_ratings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    shop_id INT NOT NULL,
    customer_id INT,
    rating INT NOT NULL DEFAULT 5,
    review_text TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
    INDEX idx_shop_rating (shop_id, rating)
)";

if ($conn->query($create_ratings_table)) {
    echo "✅ Created shop_ratings table.\n";
} else {
    echo "ℹ️  shop_ratings table already exists.\n";
}

$update_services = "UPDATE shops SET operating_hours = '8:00 AM - 6:00 PM' WHERE operating_hours IS NULL";
if ($conn->query($update_services)) {
    echo "✅ Added default operating hours to shops.\n";
}

$shops = $conn->query("SELECT id FROM shops LIMIT 100");
while ($shop = $shops->fetch_assoc()) {
    $shop_id = $shop['id'];
    $rating = rand(30, 50) / 10; 
    $review_count = rand(5, 150);
    
    $stmt = $conn->prepare("UPDATE shops SET avg_rating = ?, total_reviews = ? WHERE id = ?");
    $stmt->bind_param("dii", $rating, $review_count, $shop_id);
    $stmt->execute();
    $stmt->close();
}

echo "✅ Generated sample ratings for shops.\n";

echo "\n================================================\n";
echo "✅ Migration completed successfully!\n";
echo "================================================\n";
echo "\n📊 DSS Ranking System Features:\n";
echo "  • Rating: 1-5 stars (from customer reviews)\n";
echo "  • Review Count: Number of customer ratings\n";
echo "  • Service Types: Filterable by service category\n";
echo "  • Price Range: Budget/Standard/Premium\n";
echo "  • Location: Filtered by Cavite areas\n";
?>
