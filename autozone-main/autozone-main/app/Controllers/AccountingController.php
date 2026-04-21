<?php
namespace App\Controllers;

use App\Services\OperationsIntegrationService;

class AccountingController {

    private function guard() {
        require_once __DIR__ . '/../../includes/admin_auth.php';
        require_manager_or_above('accounting.view');
    }

    public function index() {
        $this->guard();
        $integration = new OperationsIntegrationService();
        $accounting_snapshot = $integration->getAccountingSnapshot(30);
        $page_title = 'Accounting Dashboard';
        require __DIR__ . '/../../views/admin/accounting_dashboard.php';
    }

    public function invoices() {
        $this->guard();
        $stmt = execute_query(
            'SELECT i.*, c.customer_name, u.full_name AS creator
             FROM invoices i
             LEFT JOIN customers c ON i.customer_id = c.id
             LEFT JOIN users u ON i.created_by = u.id
             ORDER BY i.created_at DESC'
        );
        $invoices = $stmt->get_result();

        $cstmt = execute_query(
            'SELECT id, customer_name FROM customers WHERE status = ? ORDER BY customer_name ASC',
            ['active'], 's'
        );
        $customers = $cstmt->get_result();

        $astmt = execute_query(
            'SELECT id, part_name, unit_price FROM auto_supplies WHERE status = ? ORDER BY part_name ASC',
            ['active'], 's'
        );
        $auto_supplies_list = $astmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $page_title = 'Accounting - Invoices';
        require __DIR__ . '/../../views/admin/accounting_invoices.php';
    }

    public function invoiceView() {
        $this->guard();
        $id = intval($_GET['id'] ?? 0);
        if ($id <= 0) {
            header('Location: ' . base_url('admin/accounting/invoices'));
            exit();
        }

        $stmt = execute_query(
            'SELECT i.*, c.customer_name FROM invoices i LEFT JOIN customers c ON i.customer_id = c.id WHERE i.id = ?',
            [$id], 'i'
        );
        $inv = $stmt->get_result()->fetch_assoc();
        if (!$inv) {
            header('Location: ' . base_url('admin/accounting/invoices'));
            exit();
        }

        $items_stmt = execute_query(
            'SELECT ii.*, a.part_name FROM invoice_items ii LEFT JOIN auto_supplies a ON ii.supply_id = a.id WHERE ii.invoice_id = ?',
            [$id], 'i'
        );
        $items = $items_stmt->get_result();

        $page_title = 'Accounting - View Invoice';
        require __DIR__ . '/../../views/admin/accounting_view.php';
    }
}
