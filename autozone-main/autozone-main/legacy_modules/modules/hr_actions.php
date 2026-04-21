<?php
require_once __DIR__ . '/../../includes/admin_auth.php';
require_once __DIR__ . '/../../includes/rbac.php';
require_once __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . base_url('admin/login'));
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../hr_leaves.php');
    exit();
}

$action = $_POST['action'] ?? '';
$id = intval($_POST['id'] ?? 0);
if ($id <= 0) {
    header('Location: ../hr_leaves.php');
    exit();
}

if ($action === 'approve') {
    require_permission_key('hr.approve');
    execute_query('UPDATE employee_leaves SET status = ? WHERE id = ?', ['approved', $id], 'si');
    header('Location: ../hr_leaves.php?approved=1');
    exit();
} elseif ($action === 'decline') {
    require_permission_key('hr.approve');
    execute_query('UPDATE employee_leaves SET status = ? WHERE id = ?', ['declined', $id], 'si');
    header('Location: ../hr_leaves.php?declined=1');
    exit();
}

header('Location: ../hr_leaves.php');
exit();



