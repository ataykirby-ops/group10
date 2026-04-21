<?php
namespace App\Controllers;

use App\Services\OperationsIntegrationService;

class CrmController {

    private function guardView() {
        require_once __DIR__ . '/../../includes/admin_auth.php';
        require_manager_or_above('crm.view');
    }

    private function guardManage() {
        require_once __DIR__ . '/../../includes/admin_auth.php';
        require_permission_key('crm.manage');
    }

    public function index() {
        $this->guardView();
        $integration = new OperationsIntegrationService();
        $crm_snapshot = $integration->getCrmSnapshot(30);
        $page_title = 'CRM Dashboard';
        require __DIR__ . '/../../views/admin/crm_dashboard.php';
    }

    public function leads() {
        $this->guardView();
        $stmt = execute_query('SELECT * FROM crm_leads ORDER BY created_at DESC');
        $leads = $stmt->get_result();
        $page_title = 'CRM - Leads';
        require __DIR__ . '/../../views/admin/crm_leads.php';
    }

    public function createLead() {
        $this->guardManage();
        $name   = trim($_POST['name'] ?? '');
        $email  = trim($_POST['email'] ?? '');
        $phone  = trim($_POST['phone'] ?? '');
        $source = trim($_POST['source'] ?? '');
        if ($name === '') {
            header('Location: ' . base_url('admin/crm/leads'));
            exit();
        }
        execute_query(
            'INSERT INTO crm_leads (name, email, phone, source) VALUES (?, ?, ?, ?)',
            [$name, $email, $phone, $source], 'ssss'
        );
        header('Location: ' . base_url('admin/crm/leads'));
        exit();
    }

    public function deleteLead() {
        $this->guardManage();
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            execute_query('DELETE FROM crm_leads WHERE id = ?', [$id], 'i');
        }
        header('Location: ' . base_url('admin/crm/leads'));
        exit();
    }

    public function interactions() {
        $this->guardView();
        $stmt = execute_query(
            'SELECT i.*, l.name AS lead_name, u.full_name AS user_name
             FROM crm_interactions i
             JOIN crm_leads l ON i.lead_id = l.id
             LEFT JOIN users u ON i.user_id = u.id
             ORDER BY i.interaction_date DESC'
        );
        $interactions = $stmt->get_result();

        $leads_stmt = execute_query('SELECT id, name FROM crm_leads ORDER BY name ASC');
        $leads_list = $leads_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $page_title = 'CRM - Interactions';
        require __DIR__ . '/../../views/admin/crm_interactions.php';
    }

    public function createInteraction() {
        $this->guardManage();
        $lead_id = intval($_POST['lead_id'] ?? 0);
        $type    = trim($_POST['interaction_type'] ?? '');
        $notes   = trim($_POST['notes'] ?? '');
        if ($lead_id > 0) {
            $user_id = $_SESSION['user_id'] ?? null;
            execute_query(
                'INSERT INTO crm_interactions (lead_id, user_id, interaction_type, notes) VALUES (?, ?, ?, ?)',
                [$lead_id, $user_id, $type, $notes], 'iiss'
            );
        }
        header('Location: ' . base_url('admin/crm/interactions'));
        exit();
    }
}
