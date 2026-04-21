<?php
namespace App\Controllers;

use App\Services\DashboardService;
use App\Services\DssRecommendationService;

class DashboardController {
    
    public function index() {
        if (!isset($_SESSION['user_id'])) {
            header('Location: ' . base_url('index.php'));
            exit();
        }

        require_once __DIR__ . '/../../includes/rbac.php';
        require_page_permission_key('dashboard.view');

        $dashboardService = new DashboardService();
        $stats = $dashboardService->getAdminStats();
        $recentOrders = $dashboardService->getRecentOrders(5);
        $recentBookings = $dashboardService->getRecentBookings(5);

        // DSS actionable suggestions
        $dssSuggestions = [];
        try {
            $dssService = new DssRecommendationService();
            $dssSuggestions = $dssService->getActionableSuggestions(6);
        } catch (\Throwable $e) {
            // DSS is non-blocking
        }

        // Used by header.php
        $page_title = "Dashboard - Cavite Auto Supplies & Services";

        // The View needs variables explicitly passed to it or they have to be extracted
        extract($stats);
        
        require __DIR__ . '/../../views/admin/dashboard.php';
    }
}
