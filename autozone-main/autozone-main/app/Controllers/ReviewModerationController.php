<?php
namespace App\Controllers;

use App\Services\ReviewModerationService;

class ReviewModerationController {
    private function guard(): void {
        require_once __DIR__ . '/../../includes/admin_auth.php';
        require_manager_or_above('reviews.view');
    }

    public function index() {
        $this->guard();

        $status = strtolower(trim((string) ($_GET['status'] ?? 'open')));
        $allowedStatuses = ['open', 'under_review', 'valid', 'invalid', 'dismissed', 'all'];
        if (!in_array($status, $allowedStatuses, true)) {
            $status = 'open';
        }

        $service = new ReviewModerationService();
        $reports = [];
        $counts = [
            'open' => 0,
            'under_review' => 0,
            'valid' => 0,
            'invalid' => 0,
            'dismissed' => 0,
        ];
        $error = '';

        try {
            $result = $service->listReports($status, 100, 0);
            $reports = (array) ($result['items'] ?? []);
            $counts = array_merge($counts, (array) ($result['counts'] ?? []));
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }

        $pendingCount = $service->getPendingReportCount();
        $canApprove = function_exists('has_permission_key') ? has_permission_key('reviews.approve') : false;

        $page_title = 'Review Moderation';
        require __DIR__ . '/../../views/admin/reviews_moderation.php';
    }
}
