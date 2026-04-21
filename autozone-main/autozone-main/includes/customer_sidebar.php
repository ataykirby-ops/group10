<?php
if (!function_exists('base_url')) {
    require_once __DIR__ . '/../app/Core/helpers.php';
}

$current_uri_path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '';
$current_leaf = basename($current_uri_path);

$is_active = static function (array $needles) use ($current_uri_path, $current_leaf): bool {
    foreach ($needles as $needle) {
        if ($current_leaf === $needle || strpos($current_uri_path, '/' . ltrim($needle, '/')) !== false) {
            return true;
        }
    }
    return false;
};
?>
<div class="sidebar">
    <div class="sidebar-brand">
        <h2><i class="fas fa-building"></i> Cavite Auto</h2>
        <p>Supplies & Services</p>
    </div>
    <ul class="sidebar-menu">
        <li><a href="<?php echo base_url('customer_dashboard.php'); ?>"
                        class="<?php echo $is_active(['customer_dashboard.php', 'customer/dashboard']) ? 'active' : ''; ?>"><span><i class="fas fa-home"></i></span>
                        Dashboard</a>
        </li>
        <li><a href="<?php echo base_url('customer_shops_search.php'); ?>"
                        class="<?php echo $is_active(['customer_shops_search.php']) ? 'active' : ''; ?>"><span><i class="fas fa-search"></i></span>
                        Find Shops</a></li>
        <li><a href="<?php echo base_url('customer_shop_products.php'); ?>"
                        class="<?php echo $is_active(['customer_shop_products.php']) ? 'active' : ''; ?>"><span><i class="fas fa-store"></i></span>
                        Shop Products</a></li>
        <li><a href="<?php echo base_url('customer_book_service.php'); ?>"
                        class="<?php echo $is_active(['customer_book_service.php']) ? 'active' : ''; ?>"><span><i class="fas fa-calendar-plus"></i></span>
                        Book Service</a></li>
        <li><a href="<?php echo base_url('customer_bookings.php'); ?>"
                        class="<?php echo $is_active(['customer_bookings.php']) ? 'active' : ''; ?>"><span><i class="fas fa-clipboard-list"></i></span>
                        My Bookings</a></li>
        <li><a href="<?php echo base_url('customer_messages.php'); ?>"
                class="<?php echo $is_active(['customer_messages.php']) ? 'active' : ''; ?>"><span><i class="fas fa-comments"></i></span>
                Messages</a></li>
        <li><a href="<?php echo base_url('customer_checkout.php'); ?>"
                        class="<?php echo $is_active(['customer_checkout.php']) ? 'active' : ''; ?>"><span><i class="fas fa-shopping-cart"></i></span>
                        Cart</a></li>
        <li><a href="<?php echo base_url('modules/customer_logout.php'); ?>"><span><i class="fas fa-sign-out-alt"></i></span> Logout</a></li>
    </ul>
</div>
