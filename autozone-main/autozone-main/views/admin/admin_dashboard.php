<?php include __DIR__ . '/../../includes/header.php'; ?>
<div class="container">
    <h1>Admin Dashboard</h1>
    <p>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
    <ul>
        <li><a href="<?php echo base_url('admin_employees.php'); ?>">Manage Employees</a></li>
        <li><a href="<?php echo base_url('modules/supplies/supplies.php'); ?>">Inventory</a></li>
        <li><a href="<?php echo base_url('modules/shops/shops.php'); ?>">Shops</a></li>
    </ul>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
