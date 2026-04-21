<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Clear all session variables
$_SESSION = [];

// Destroy the session
session_destroy();

// Clear remember me cookie if set
setcookie('customer_email', '', time() - 3600, '/');

// Redirect to customer login
header('Location: ../customer_login.php?success=' . urlencode('Logged out successfully'));
exit();
?>


