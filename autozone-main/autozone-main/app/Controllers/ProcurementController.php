<?php
namespace App\Controllers;

class ProcurementController {

    private function guard() {
        require_once __DIR__ . '/../../includes/admin_auth.php';
        require_manager_or_above('procurement.view');
    }

    public function index() {
        $this->guard();
        $page_title = 'Procurement Dashboard';
        require __DIR__ . '/../../views/admin/procurement_dashboard.php';
    }

    public function orders() {
        $this->guard();
        $stmt = execute_query(
            'SELECT p.*, s.supplier_name, u.full_name AS creator
             FROM purchase_orders p
             JOIN suppliers s ON p.supplier_id = s.id
             LEFT JOIN users u ON p.created_by = u.id
             ORDER BY p.created_at DESC'
        );
        $orders = $stmt->get_result();

        $sstmt = execute_query(
            'SELECT id, supplier_name FROM suppliers WHERE status = ? ORDER BY supplier_name ASC',
            ['active'], 's'
        );
        $suppliers = $sstmt->get_result();

        $astmt = execute_query(
            'SELECT id, part_name, unit_price FROM auto_supplies WHERE status = ? ORDER BY part_name ASC',
            ['active'], 's'
        );
        $auto_supplies_list = $astmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $page_title = 'Procurement - Purchase Orders';
        require __DIR__ . '/../../views/admin/procurement_orders.php';
    }

    public function view() {
        $this->guard();
        $id = intval($_GET['id'] ?? 0);
        if ($id <= 0) {
            header('Location: ' . base_url('admin/procurement/orders'));
            exit();
        }

        $stmt = execute_query(
            'SELECT p.*, s.supplier_name FROM purchase_orders p JOIN suppliers s ON p.supplier_id = s.id WHERE p.id = ?',
            [$id], 'i'
        );
        $po = $stmt->get_result()->fetch_assoc();
        if (!$po) {
            header('Location: ' . base_url('admin/procurement/orders'));
            exit();
        }

        $items_stmt = execute_query(
            'SELECT i.*, a.part_name FROM purchase_order_items i JOIN auto_supplies a ON i.supply_id = a.id WHERE i.purchase_order_id = ?',
            [$id], 'i'
        );
        $items = $items_stmt->get_result();

        $page_title = 'Procurement - View Order';
        require __DIR__ . '/../../views/admin/procurement_view.php';
    }
}
