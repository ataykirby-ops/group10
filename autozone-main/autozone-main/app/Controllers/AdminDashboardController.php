<?php
namespace App\Controllers;

class AdminDashboardController {
    public function index() {
        require_once __DIR__ . '/../../includes/admin_auth.php';
        require_admin('dashboard.view');

        header('Location: ' . base_url('dashboard.php'));
        exit();
    }
}
