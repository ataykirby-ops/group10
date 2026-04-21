<?php
require_once __DIR__ . '/../config/db.php';

if (!function_exists('log_audit')) {
function log_audit($user_id, $action, $table_name = null, $record_id = null, $old_values = null, $new_values = null)
{
    $old_json = $old_values !== null ? json_encode($old_values, JSON_UNESCAPED_UNICODE) : null;
    $new_json = $new_values !== null ? json_encode($new_values, JSON_UNESCAPED_UNICODE) : null;
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';

    execute_query('INSERT INTO audit_logs (user_id, action, table_name, record_id, old_values, new_values, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [$user_id, $action, $table_name, $record_id, $old_json, $new_json, $ip, $ua], 'ississss');
}
}

?>
