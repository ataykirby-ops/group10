<?php
namespace App\Controllers;

use App\Models\Customer;
use App\Services\CustomerDashboardService;
use App\Services\AuditService;

class CustomerDashboardController {
    
    public function index() {
        if (!isset($_SESSION['customer_id'])) {
            header('Location: ' . base_url('customer_login.php'));
            exit();
        }

        $customerId = $_SESSION['customer_id'];
        
        $_SESSION['full_name'] = $_SESSION['customer_name'] ?? 'Customer';
        $_SESSION['user_role'] = 'Customer';

        $customerModel = new Customer();
        $customer = $customerModel->find($customerId);

        $dashboardService = new CustomerDashboardService();
        $stats = $dashboardService->getCustomerStats($customerId);
        $orders = $dashboardService->getRecentOrders($customerId);
        $bookings = $dashboardService->getRecentBookings($customerId);
        $notifications = $dashboardService->getNotifications($customerId);

        // Required global config functions inside the old template
        require_once __DIR__ . '/../../config/db.php';
        require_once __DIR__ . '/../../config/recommendations.php';
        
        // $conn is needed for these legacy functions to run smoothly until we refactor them
        $recommendations = getPersonalizedRecommendations($conn, $customerId);
        $trending_items = getTrendingItems($conn, 4);

        // Activity timeline
        $timeline = [];
        try {
            $auditService = new AuditService();
            $timeline = $auditService->getCustomerTimeline($customerId);
        } catch (\Throwable $ignored) {
        }

        $page_title = "Customer Dashboard - Cavite Auto Supplies & Services";

        require __DIR__ . '/../../views/customer/dashboard.php';
    }
}