<?php
/**
 * Debug script for CRUD test failures
 */
require_once __DIR__ . '/../config/db.php';
global $conn;

echo "=== HR-RELATED TABLES ===\n";
$r = $conn->query("SHOW TABLES");
while ($row = $r->fetch_array()) {
    $t = $row[0];
    if (preg_match('/leave|hr|employee|attend/i', $t)) {
        echo "  Table: $t\n";
        $r2 = $conn->query("DESCRIBE `$t`");
        while ($col = $r2->fetch_assoc()) {
            echo "    {$col['Field']} | {$col['Type']} | {$col['Null']} | {$col['Default']}\n";
        }
    }
}

echo "\n=== PURCHASE_ORDERS TABLE STRUCTURE ===\n";
try {
    $r = $conn->query("DESCRIBE purchase_orders");
    while ($row = $r->fetch_assoc()) {
        echo "  {$row['Field']} | {$row['Type']} | {$row['Null']} | {$row['Default']}\n";
    }
} catch (Exception $e) { echo "  ERROR: {$e->getMessage()}\n"; }

echo "\n=== INVENTORY TABLES ===\n";
try {
    $r = $conn->query("SHOW TABLES LIKE 'inventory%'");
    if ($r->num_rows === 0) echo "  No inventory% tables\n";
    while ($row = $r->fetch_array()) {
        echo "  Table: {$row[0]}\n";
        $r2 = $conn->query("DESCRIBE `{$row[0]}`");
        while ($col = $r2->fetch_assoc()) {
            echo "    {$col['Field']} | {$col['Type']} | {$col['Null']} | {$col['Default']}\n";
        }
    }
} catch (Exception $e) { echo "  ERROR: {$e->getMessage()}\n"; }

echo "\n=== NOTIFICATIONS TABLE ===\n";
try {
    $r = $conn->query("SHOW TABLES LIKE '%notif%'");
    if ($r->num_rows === 0) {
        echo "  No notification tables found\n";
    }
    while ($row = $r->fetch_array()) echo "  Found: {$row[0]}\n";
} catch (Exception $e) { echo "  ERROR: {$e->getMessage()}\n"; }

echo "\n=== BOOKINGS TABLE STRUCTURE ===\n";
try {
    $r = $conn->query("DESCRIBE bookings");
    while ($row = $r->fetch_assoc()) {
        echo "  {$row['Field']} | {$row['Type']} | {$row['Null']} | {$row['Default']}\n";
    }
} catch (Exception $e) { echo "  ERROR: {$e->getMessage()}\n"; }

echo "\n=== BookingService::createBooking return check ===\n";
require_once __DIR__ . '/../app/Core/Autoloader.php';
App\Core\Autoloader::register();
$bs = new App\Services\BookingService();
$ref = new ReflectionMethod($bs, 'createBooking');
echo "  Params: ";
foreach ($ref->getParameters() as $p) echo $p->getName() . ', ';
echo "\n";

echo "\n=== NotificationService methods ===\n";
$ns = new App\Services\NotificationService();
$ref = new ReflectionClass($ns);
foreach ($ref->getMethods(ReflectionMethod::IS_PUBLIC) as $m) {
    if ($m->class === get_class($ns)) {
        echo "  {$m->getName()}(";
        foreach ($m->getParameters() as $p) echo '$' . $p->getName() . ', ';
        echo ")\n";
    }
}
