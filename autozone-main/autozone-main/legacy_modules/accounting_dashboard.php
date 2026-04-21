<?php
require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../app/Core/helpers.php';
require_manager_or_above('accounting.view');
header('Location: ' . base_url('admin/accounting'));
exit();

