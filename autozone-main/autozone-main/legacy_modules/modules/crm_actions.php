<?php
require_once __DIR__ . '/../../includes/admin_auth.php';
require_once __DIR__ . '/../../includes/rbac.php';
require_once __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . base_url('admin/login'));
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../crm_leads.php');
    exit();
}

$action = $_POST['action'] ?? '';
if ($action === 'create') {
    require_permission_key('crm.manage');
    $name = sanitize_input($_POST['name'] ?? '');
    $email = sanitize_input($_POST['email'] ?? '');
    $phone = sanitize_input($_POST['phone'] ?? '');
    $source = sanitize_input($_POST['source'] ?? '');

    if (empty($name)) {
        header('Location: ../crm_leads.php?error=invalid');
        exit();
    }

    execute_query('INSERT INTO crm_leads (name, email, phone, source, status) VALUES (?, ?, ?, ?, ?)', [$name, $email, $phone, $source, 'new'], 'sssss');
    header('Location: ../crm_leads.php?created=1');
    exit();
} elseif ($action === 'delete') {
    require_permission_key('crm.manage');
    $id = intval($_POST['id'] ?? 0);
    if ($id > 0) {
        execute_query('DELETE FROM crm_leads WHERE id = ?', [$id], 'i');
    }
    header('Location: ../crm_leads.php?deleted=1');
    exit();
}

header('Location: ../crm_leads.php');
exit();



