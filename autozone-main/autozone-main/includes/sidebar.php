<?php
/**
 * includes/sidebar.php — Admin sidebar navigation.
 *
 * Uses base_url() helper for consistent path resolution.
 */

// Ensure helpers are available
if (!function_exists('base_url')) {
    require_once __DIR__ . '/../app/Core/helpers.php';
}

$current_page = basename($_SERVER['PHP_SELF']);
$current_uri  = $_SERVER['REQUEST_URI'];
$sessionRole = isset($_SESSION['role']) ? $_SESSION['role'] : ($_SESSION['user_role'] ?? null);
$sessionRole = $sessionRole !== null ? strtolower((string) $sessionRole) : null;
$isPrivilegedRole = in_array($sessionRole, ['admin', 'owner'], true);
$canViewSettings = $isPrivilegedRole;
if (function_exists('has_permission_key')) {
        $canViewSettings = $canViewSettings || has_permission_key('settings.view');
}

$permissionAttr = static function (string $permissionKey) use ($isPrivilegedRole): string {
        if ($isPrivilegedRole) {
                return '';
        }
        return ' data-permission="' . htmlspecialchars($permissionKey, ENT_QUOTES, 'UTF-8') . '"';
};

// Server-side visibility helper for nav items.
$show_nav_item = static function (string $permissionKey) use ($isPrivilegedRole) : bool {
        if ($isPrivilegedRole) {
                return true;
        }
        if (!function_exists('has_permission_key')) {
                return true; // fallback: show item if RBAC helpers missing
        }
        return has_permission_key($permissionKey);
};
?>
<div class="sidebar">
        <div class="sidebar-brand">
                <h2><i class="fas fa-building"></i> Cavite Auto</h2>
                <p>Supplies & Services</p>
        </div>
        <ul class="sidebar-menu">
                <?php if ($show_nav_item('dashboard.nav')): ?>
                <li><a href="<?php echo base_url('dashboard.php'); ?>"
                                class="<?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>"<?php echo $permissionAttr('dashboard.nav'); ?>><span><i class="fas fa-th-large"></i></span>
                                Dashboard</a>
                </li>
                <?php endif; ?>
                <?php if ($show_nav_item('inventory.nav')): ?>
                <li><a href="<?php echo base_url('modules/supplies/supplies.php'); ?>"
                                class="<?php echo (strpos($_SERVER['PHP_SELF'], 'supplies.php') !== false) ? 'active' : ''; ?>"<?php echo $permissionAttr('inventory.nav'); ?>><span><i class="fas fa-boxes"></i></span>
                                Inventory</a></li>
                <?php endif; ?>
                <?php if ($show_nav_item('services.nav')): ?>
                <li><a href="<?php echo base_url('modules/services/services.php'); ?>"
                                class="<?php echo (strpos($_SERVER['PHP_SELF'], 'services.php') !== false) ? 'active' : ''; ?>"<?php echo $permissionAttr('services.nav'); ?>><span><i class="fas fa-tools"></i></span>
                                Services</a></li>
                <?php endif; ?>
                <?php if ($show_nav_item('suppliers.nav')): ?>
                <li><a href="<?php echo base_url('modules/suppliers/suppliers.php'); ?>"
                                class="<?php echo (strpos($_SERVER['PHP_SELF'], 'suppliers.php') !== false) ? 'active' : ''; ?>"<?php echo $permissionAttr('suppliers.nav'); ?>><span><i class="fas fa-industry"></i></span>
                                Suppliers</a></li>
                <?php endif; ?>
                <?php if ($show_nav_item('crm.nav')): ?>
                <li><a href="<?php echo base_url('admin/crm'); ?>"
                                class="<?php echo (strpos($current_uri, '/admin/crm') !== false || strpos($current_page, 'crm') !== false) ? 'active' : ''; ?>"<?php echo $permissionAttr('crm.nav'); ?>><span><i class="fas fa-handshake"></i></span>
                                CRM</a></li>
                <?php endif; ?>
                <?php if ($show_nav_item('hr.nav')): ?>
                <li><a href="<?php echo base_url('admin/hr'); ?>"
                                class="<?php echo (strpos($current_uri, '/admin/hr') !== false || strpos($current_page, 'hr_') !== false) ? 'active' : ''; ?>"<?php echo $permissionAttr('hr.nav'); ?>><span><i class="fas fa-user-tie"></i></span>
                                HR</a></li>
                <?php endif; ?>
                <!-- Shop Map removed -->
                                <?php if ($isPrivilegedRole || (function_exists('has_permission_key') && has_permission_key('hr.manage'))): ?>
                                <li><a href="<?php echo base_url('admin/hr/products'); ?>"
                                                class="<?php echo (strpos($current_uri, '/admin/hr/products') !== false) ? 'active' : ''; ?>"<?php echo $permissionAttr('hr.manage'); ?>><span><i class="fas fa-box"></i></span>
                                                HR Products</a></li>
                                <?php endif; ?>
                <?php if ($show_nav_item('procurement.nav')): ?>
                <li><a href="<?php echo base_url('admin/procurement'); ?>"
                                class="<?php echo (strpos($current_uri, '/admin/procurement') !== false || strpos($current_page, 'procurement') !== false) ? 'active' : ''; ?>"<?php echo $permissionAttr('procurement.nav'); ?>><span><i class="fas fa-file-invoice"></i></span>
                                Procurement</a></li>
                <?php endif; ?>
                <?php if ($show_nav_item('accounting.nav')): ?>
                <li><a href="<?php echo base_url('admin/accounting'); ?>"
                                class="<?php echo (strpos($current_uri, '/admin/accounting') !== false || strpos($current_page, 'accounting') !== false || strpos($current_page, 'invoices') !== false) ? 'active' : ''; ?>"<?php echo $permissionAttr('accounting.nav'); ?>><span><i class="fas fa-coins"></i></span>
                                Accounting</a></li>
                <?php endif; ?>
                <?php if ($show_nav_item('customers.nav')): ?>
                <li><a href="<?php echo base_url('modules/customers/customers.php'); ?>"
                                class="<?php echo (strpos($_SERVER['PHP_SELF'], 'customers.php') !== false) ? 'active' : ''; ?>"<?php echo $permissionAttr('customers.nav'); ?>><span><i class="fas fa-users"></i></span>
                                Customers</a></li>
                <?php endif; ?>
                <?php if ($show_nav_item('orders.nav')): ?>
                <li><a href="<?php echo base_url('modules/orders/orders.php'); ?>"
                                class="<?php echo (strpos($_SERVER['PHP_SELF'], 'orders.php') !== false) ? 'active' : ''; ?>"<?php echo $permissionAttr('orders.nav'); ?>><span><i class="fas fa-shopping-cart"></i></span>
                                Orders</a></li>
                <?php endif; ?>
                <?php if ($show_nav_item('services.view')): ?>
                <li><a href="<?php echo base_url('admin/bookings'); ?>"
                                class="<?php echo (strpos($current_uri, '/admin/bookings') !== false || strpos($current_page, 'bookings') !== false) ? 'active' : ''; ?>"<?php echo $permissionAttr('services.view'); ?>><span><i class="fas fa-calendar-check"></i></span>
                                Bookings</a></li>
                <?php endif; ?>
                <?php if ($show_nav_item('service_history.nav')): ?>
                <li><a href="<?php echo base_url('modules/service_history/service_history.php'); ?>"
                                class="<?php echo (strpos($_SERVER['PHP_SELF'], 'service_history.php') !== false) ? 'active' : ''; ?>"<?php echo $permissionAttr('service_history.nav'); ?>><span><i class="fas fa-clipboard-list"></i></span>
                                Service History</a></li>
                <?php endif; ?>
                <?php if ($show_nav_item('reports.nav')): ?>
                <li><a href="<?php echo base_url('modules/reports/reports.php'); ?>"
                                class="<?php echo (strpos($_SERVER['PHP_SELF'], 'reports.php') !== false) ? 'active' : ''; ?>"<?php echo $permissionAttr('reports.nav'); ?>><span><i class="fas fa-chart-bar"></i></span>
                                Reports</a></li>
                <?php endif; ?>
                <?php if ($show_nav_item('reviews.nav')): ?>
                <li><a href="<?php echo base_url('admin/reviews/moderation'); ?>"
                                class="<?php echo (strpos($current_uri, '/admin/reviews/moderation') !== false || strpos($current_page, 'admin_reviews_moderation.php') !== false) ? 'active' : ''; ?>"<?php echo $permissionAttr('reviews.nav'); ?>><span><i class="fas fa-flag"></i></span>
                                Review Moderation</a></li>
                <?php endif; ?>
                <?php if ($show_nav_item('dashboard.nav')): ?>
                <li><a href="<?php echo base_url('modules/dss/dss.php'); ?>"
                                class="<?php echo (strpos($_SERVER['PHP_SELF'], 'dss.php') !== false) ? 'active' : ''; ?>"<?php echo $permissionAttr('dashboard.nav'); ?>><span><i class="fas fa-chart-line"></i></span>
                                Direct Ordering</a></li>
                <?php endif; ?>
                <?php if ($canViewSettings && $show_nav_item('settings.view')): ?>
                        <li><a href="<?php echo base_url('settings/roles'); ?>"<?php echo $permissionAttr('settings.view'); ?>><span><i class="fas fa-cog"></i></span>
                                        Access Control</a></li>
                <?php endif; ?>
                <li><a href="<?php echo base_url('modules/logout.php'); ?>"><span><i class="fas fa-sign-out-alt"></i></span> Logout</a></li>
        </ul>
</div>
