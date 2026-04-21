<?php
require_once __DIR__ . '/../../includes/admin_auth.php';
require_once __DIR__ . '/../../includes/rbac.php';
require_once __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . base_url('admin/login'));
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../admin_employees.php');
    exit();
}

$action = $_POST['action'] ?? '';
if ($action === 'create') {
    require_permission_key('hr.manage');
    $first_name = sanitize_input($_POST['first_name'] ?? '');
    $last_name = sanitize_input($_POST['last_name'] ?? '');
    $email = sanitize_input($_POST['email'] ?? '');
    $job_title = sanitize_input($_POST['job_title'] ?? '');
    $role = sanitize_input($_POST['role'] ?? 'staff');
    $password = $_POST['password'] ?? '';
    $contact_number = sanitize_input($_POST['contact_number'] ?? '');
    $personal_email = sanitize_input($_POST['personal_email'] ?? '');
    $emergency_contact_name = sanitize_input($_POST['emergency_contact_name'] ?? '');
    $emergency_contact_number = sanitize_input($_POST['emergency_contact_number'] ?? '');
    $address = sanitize_input($_POST['address'] ?? '');
    $employment_type = sanitize_input($_POST['employment_type'] ?? '');
    $government_id_sss = sanitize_input($_POST['government_id_sss'] ?? '');
    $government_id_philhealth = sanitize_input($_POST['government_id_philhealth'] ?? '');
    $government_id_pagibig = sanitize_input($_POST['government_id_pagibig'] ?? '');
    $tax_id_tin = sanitize_input($_POST['tax_id_tin'] ?? '');
    $base_salary = ($_POST['base_salary'] ?? '') !== '' ? (float) $_POST['base_salary'] : null;
    $hourly_rate = ($_POST['hourly_rate'] ?? '') !== '' ? (float) $_POST['hourly_rate'] : null;
    $default_shift_start = sanitize_input($_POST['default_shift_start'] ?? '');
    $default_shift_end = sanitize_input($_POST['default_shift_end'] ?? '');
    $attendance_geofence_override_m = ($_POST['attendance_geofence_override_m'] ?? '') !== '' ? (float) $_POST['attendance_geofence_override_m'] : null;

    if (empty($first_name) || empty($last_name) || !validate_email($email) || strlen($password) < 6) {
        header('Location: ../admin_employees.php?error=invalid');
        exit();
    }

    try {
        $tenantId = resolve_legacy_tenant_id($_SESSION['user_id'] ?? null);
    } catch (Throwable $e) {
        header('Location: ../admin_employees.php?error=tenant');
        exit();
    }

    // create user
    $hash = password_hash($password, PASSWORD_BCRYPT);
    $stmt = execute_query('INSERT INTO users (tenant_id, email, password, full_name, role, status) VALUES (?, ?, ?, ?, ?, ?)', [$tenantId, $email, $hash, $first_name . ' ' . $last_name, $role, 'active'], 'isssss');
    if ($stmt) {
        $user_id = $stmt->insert_id;

        $employeeColumns = [];
        $columnResult = $conn->query('SHOW COLUMNS FROM employees');
        if ($columnResult) {
            while ($column = $columnResult->fetch_assoc()) {
                $field = (string) ($column['Field'] ?? '');
                if ($field !== '') {
                    $employeeColumns[$field] = true;
                }
            }
            $columnResult->close();
        }

        $employeePayload = [
            'user_id' => $user_id,
            'tenant_id' => $tenantId,
            'first_name' => $first_name,
            'last_name' => $last_name,
            'job_title' => $job_title,
            'role' => $role,
            'status' => 'active',
            'contact_number' => $contact_number !== '' ? $contact_number : null,
            'personal_email' => $personal_email !== '' ? $personal_email : null,
            'emergency_contact_name' => $emergency_contact_name !== '' ? $emergency_contact_name : null,
            'emergency_contact_number' => $emergency_contact_number !== '' ? $emergency_contact_number : null,
            'address' => $address !== '' ? $address : null,
            'employment_type' => $employment_type !== '' ? $employment_type : null,
            'government_id_sss' => $government_id_sss !== '' ? $government_id_sss : null,
            'government_id_philhealth' => $government_id_philhealth !== '' ? $government_id_philhealth : null,
            'government_id_pagibig' => $government_id_pagibig !== '' ? $government_id_pagibig : null,
            'tax_id_tin' => $tax_id_tin !== '' ? $tax_id_tin : null,
            'base_salary' => $base_salary,
            'hourly_rate' => $hourly_rate,
            'default_shift_start' => $default_shift_start !== '' ? $default_shift_start : null,
            'default_shift_end' => $default_shift_end !== '' ? $default_shift_end : null,
            'attendance_geofence_override_m' => $attendance_geofence_override_m,
        ];

        $fields = [];
        $values = [];
        $types = '';
        foreach ($employeePayload as $column => $value) {
            if (!isset($employeeColumns[$column])) {
                continue;
            }

            $fields[] = $column;
            $values[] = $value;

            if (is_int($value)) {
                $types .= 'i';
            } elseif (is_float($value)) {
                $types .= 'd';
            } else {
                $types .= 's';
            }
        }

        if (!empty($fields)) {
            $placeholders = implode(', ', array_fill(0, count($fields), '?'));
            $sql = 'INSERT INTO employees (' . implode(', ', $fields) . ') VALUES (' . $placeholders . ')';
            execute_query($sql, $values, $types);
        }

        header('Location: ../admin_employees.php?created=1');
        exit();
    }
    header('Location: ../admin_employees.php?error=failed');
    exit();
} elseif ($action === 'delete') {
    require_permission_key('hr.manage');
    $employee_id = intval($_POST['employee_id'] ?? 0);
    if ($employee_id <= 0) {
        header('Location: ../admin_employees.php');
        exit();
    }
    // get user id
    try {
        $tenantId = resolve_legacy_tenant_id($_SESSION['user_id'] ?? null);
    } catch (Throwable $e) {
        header('Location: ../admin_employees.php?error=tenant');
        exit();
    }
    $stmt = execute_query('SELECT user_id FROM employees WHERE id = ? AND tenant_id = ?', [$employee_id, $tenantId], 'ii');
    $row = $stmt->get_result()->fetch_assoc();
    if ($row) {
        $user_id = $row['user_id'];
        // delete user (employees row has FK ON DELETE CASCADE)
        execute_query('DELETE FROM users WHERE id = ? AND tenant_id = ?', [$user_id, $tenantId], 'ii');
    }
    header('Location: ../admin_employees.php?deleted=1');
    exit();
}

header('Location: ../admin_employees.php');
exit();



