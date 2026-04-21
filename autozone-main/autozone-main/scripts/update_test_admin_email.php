<?php
require_once __DIR__ . '/../config/db.php';
$old = 'testadmin@local';
$new = 'testadmin@example.com';
$stmt = $conn->prepare('UPDATE users SET email = ? WHERE email = ?');
$stmt->bind_param('ss', $new, $old);
$stmt->execute();
if ($stmt->affected_rows > 0) {
    echo "Updated email to $new\n";
} else {
    echo "No rows updated.\n";
}
$stmt->close();
?>