<?php
namespace App\Services;

use App\Core\Database;
use PDO;

class AttendanceService {
    private PDO $db;
    private SchemaInspectorService $schema;

    public function __construct() {
        $this->db = Database::getConnection();
        $this->schema = new SchemaInspectorService();
    }

    /**
     * @return array<string, mixed>
     */
    public function checkInByUser(int $userId, array $payload): array {
        $employee = $this->resolveEmployeeByUserId($userId);
        if ($employee === null) {
            throw new \RuntimeException('Employee profile not found for current user');
        }

        return $this->checkIn((int) $employee['id'], $payload, $employee);
    }

    /**
     * @return array<string, mixed>
     */
    public function checkOutByUser(int $userId, array $payload): array {
        $employee = $this->resolveEmployeeByUserId($userId);
        if ($employee === null) {
            throw new \RuntimeException('Employee profile not found for current user');
        }

        return $this->checkOut((int) $employee['id'], $payload, $employee);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listRecords(array $filters = [], int $limit = 100): array {
        if (!$this->schema->tableExists('attendance_records')) {
            throw new \RuntimeException('attendance_records table is not available. Please run database migrations.');
        }

        $limit = max(1, min($limit, 500));

        $where = [];
        $params = [];

        if (!empty($filters['employee_id'])) {
            $where[] = 'ar.employee_id = :employee_id';
            $params[':employee_id'] = (int) $filters['employee_id'];
        }

        if (!empty($filters['date_from'])) {
            $where[] = 'ar.work_date >= :date_from';
            $params[':date_from'] = (string) $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $where[] = 'ar.work_date <= :date_to';
            $params[':date_to'] = (string) $filters['date_to'];
        }

        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

        $sql = 'SELECT ar.*, e.first_name, e.last_name, e.job_title
                FROM attendance_records ar
                LEFT JOIN employees e ON e.id = ar.employee_id'
                . $whereSql
                . ' ORDER BY ar.work_date DESC, ar.id DESC
                    LIMIT :limit';

        $stmt = $this->db->prepare($sql);
        foreach ($params as $name => $value) {
            if (is_int($value)) {
                $stmt->bindValue($name, $value, PDO::PARAM_INT);
            } else {
                $stmt->bindValue($name, $value, PDO::PARAM_STR);
            }
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @return array<string, mixed>
     */
    public function getSettings(int $tenantId, ?int $shopId = null): array {
        if (!$this->schema->tableExists('attendance_settings')) {
            return [
                'tenant_id' => $tenantId,
                'shop_id' => $shopId,
                'radius_m' => 300,
                'grace_minutes' => 15,
                'require_photo' => 1,
                'require_location' => 1,
                'check_in_start' => '07:00:00',
                'check_in_end' => '10:00:00',
                'check_out_start' => '16:00:00',
                'check_out_end' => '22:00:00',
            ];
        }

        $stmt = $this->db->prepare(
            'SELECT * FROM attendance_settings
             WHERE tenant_id = :tenant_id AND ((shop_id IS NULL AND :shop_id IS NULL) OR shop_id = :shop_id)
             ORDER BY shop_id IS NULL DESC, id DESC
             LIMIT 1'
        );
        $stmt->execute([
            ':tenant_id' => $tenantId,
            ':shop_id' => $shopId,
        ]);
        $settings = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($settings) {
            return $settings;
        }

        return [
            'tenant_id' => $tenantId,
            'shop_id' => $shopId,
            'radius_m' => 300,
            'grace_minutes' => 15,
            'require_photo' => 1,
            'require_location' => 1,
            'check_in_start' => '07:00:00',
            'check_in_end' => '10:00:00',
            'check_out_start' => '16:00:00',
            'check_out_end' => '22:00:00',
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function updateSettings(int $tenantId, array $payload): array {
        if ($tenantId <= 0) {
            throw new \InvalidArgumentException('tenant_id is required');
        }

        if (!$this->schema->tableExists('attendance_settings')) {
            throw new \RuntimeException('attendance_settings table is not available. Please run database migrations.');
        }

        $shopId = isset($payload['shop_id']) ? (int) $payload['shop_id'] : null;

        $record = [
            'tenant_id' => $tenantId,
            'shop_id' => $shopId,
            'center_lat' => $payload['center_lat'] ?? null,
            'center_lng' => $payload['center_lng'] ?? null,
            'radius_m' => (float) ($payload['radius_m'] ?? 300),
            'grace_minutes' => (int) ($payload['grace_minutes'] ?? 15),
            'require_photo' => $this->boolValue($payload['require_photo'] ?? true, true) ? 1 : 0,
            'require_location' => $this->boolValue($payload['require_location'] ?? true, true) ? 1 : 0,
            'check_in_start' => trim((string) ($payload['check_in_start'] ?? '07:00:00')),
            'check_in_end' => trim((string) ($payload['check_in_end'] ?? '10:00:00')),
            'check_out_start' => trim((string) ($payload['check_out_start'] ?? '16:00:00')),
            'check_out_end' => trim((string) ($payload['check_out_end'] ?? '22:00:00')),
        ];

        $stmt = $this->db->prepare(
            'INSERT INTO attendance_settings
             (tenant_id, shop_id, center_lat, center_lng, radius_m, grace_minutes, require_photo, require_location, check_in_start, check_in_end, check_out_start, check_out_end)
             VALUES
             (:tenant_id, :shop_id, :center_lat, :center_lng, :radius_m, :grace_minutes, :require_photo, :require_location, :check_in_start, :check_in_end, :check_out_start, :check_out_end)
             ON DUPLICATE KEY UPDATE
                center_lat = VALUES(center_lat),
                center_lng = VALUES(center_lng),
                radius_m = VALUES(radius_m),
                grace_minutes = VALUES(grace_minutes),
                require_photo = VALUES(require_photo),
                require_location = VALUES(require_location),
                check_in_start = VALUES(check_in_start),
                check_in_end = VALUES(check_in_end),
                check_out_start = VALUES(check_out_start),
                check_out_end = VALUES(check_out_end),
                updated_at = NOW()'
        );
        $stmt->execute($record);

        return $this->getSettings($tenantId, $shopId);
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $employee
     * @return array<string, mixed>
     */
    private function checkIn(int $employeeId, array $payload, array $employee): array {
        if (!$this->schema->tableExists('attendance_records')) {
            throw new \RuntimeException('attendance_records table is not available. Please run database migrations.');
        }

        $tenantId = (int) ($employee['tenant_id'] ?? 0);
        $settings = $this->getSettings($tenantId, null);

        $now = new \DateTimeImmutable('now');
        $today = $now->format('Y-m-d');
        $checkInAt = $now->format('Y-m-d H:i:s');

        $lat = isset($payload['lat']) ? (float) $payload['lat'] : null;
        $lng = isset($payload['lng']) ? (float) $payload['lng'] : null;
        $photoPath = trim((string) ($payload['photo_path'] ?? ''));

        if ($this->boolValue($settings['require_photo'] ?? true, true) && $photoPath === '') {
            throw new \InvalidArgumentException('Check-in photo is required');
        }

        if ($this->boolValue($settings['require_location'] ?? true, true)) {
            if ($lat === null || $lng === null) {
                throw new \InvalidArgumentException('Check-in location is required');
            }
        }

        $distance = null;
        if ($lat !== null && $lng !== null && $settings['center_lat'] !== null && $settings['center_lng'] !== null) {
            $distance = $this->distanceMeters(
                (float) $settings['center_lat'],
                (float) $settings['center_lng'],
                $lat,
                $lng
            );

            $radius = (float) ($settings['radius_m'] ?? 300);
            if ($distance > $radius) {
                throw new \RuntimeException('You are outside the attendance geofence radius');
            }
        }

        $grace = max(0, (int) ($settings['grace_minutes'] ?? 15));
        $shiftStart = (string) ($employee['default_shift_start'] ?? '08:00:00');
        $checkInStatus = $this->computeCheckInStatus($today, $checkInAt, $shiftStart, $grace);

        $this->db->beginTransaction();
        try {
            $existingStmt = $this->db->prepare('SELECT * FROM attendance_records WHERE employee_id = :employee_id AND work_date = :work_date LIMIT 1 FOR UPDATE');
            $existingStmt->execute([
                ':employee_id' => $employeeId,
                ':work_date' => $today,
            ]);
            $record = $existingStmt->fetch(PDO::FETCH_ASSOC);

            if ($record && !empty($record['check_in'])) {
                $this->db->rollBack();
                throw new \RuntimeException('You are already checked in today');
            }

            $columns = $this->schema->getColumns('attendance_records');
            $updates = [
                'employee_id' => $employeeId,
                'work_date' => $today,
                'check_in' => $checkInAt,
            ];

            if (isset($columns['check_in_photo_path'])) {
                $updates['check_in_photo_path'] = $photoPath !== '' ? $photoPath : null;
            }
            if (isset($columns['check_in_lat'])) {
                $updates['check_in_lat'] = $lat;
            }
            if (isset($columns['check_in_lng'])) {
                $updates['check_in_lng'] = $lng;
            }
            if (isset($columns['check_in_distance_m'])) {
                $updates['check_in_distance_m'] = $distance;
            }
            if (isset($columns['check_in_status'])) {
                $updates['check_in_status'] = $checkInStatus;
            }
            if (isset($columns['grace_minutes'])) {
                $updates['grace_minutes'] = $grace;
            }
            if (isset($columns['source'])) {
                $updates['source'] = 'web';
            }
            if (isset($columns['device_info'])) {
                $updates['device_info'] = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250);
            }
            if (isset($columns['updated_at'])) {
                $updates['updated_at'] = $checkInAt;
            }

            if ($record) {
                $set = [];
                foreach ($updates as $field => $_) {
                    if ($field === 'employee_id' || $field === 'work_date') {
                        continue;
                    }
                    $set[] = $field . ' = :' . $field;
                }

                $stmt = $this->db->prepare('UPDATE attendance_records SET ' . implode(', ', $set) . ' WHERE id = :id');
                foreach ($updates as $field => $value) {
                    if ($field === 'employee_id' || $field === 'work_date') {
                        continue;
                    }
                    $stmt->bindValue(':' . $field, $value);
                }
                $stmt->bindValue(':id', (int) $record['id'], PDO::PARAM_INT);
                $stmt->execute();
                $attendanceId = (int) $record['id'];
            } else {
                $fields = array_keys($updates);
                $placeholders = array_map(static fn(string $field): string => ':' . $field, $fields);
                $stmt = $this->db->prepare('INSERT INTO attendance_records (' . implode(', ', $fields) . ') VALUES (' . implode(', ', $placeholders) . ')');
                foreach ($updates as $field => $value) {
                    $stmt->bindValue(':' . $field, $value);
                }
                $stmt->execute();
                $attendanceId = (int) $this->db->lastInsertId();
            }

            $this->db->commit();

            return $this->findAttendanceRecord($attendanceId) ?? [
                'id' => $attendanceId,
                'employee_id' => $employeeId,
                'work_date' => $today,
                'check_in' => $checkInAt,
                'check_in_status' => $checkInStatus,
            ];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $employee
     * @return array<string, mixed>
     */
    private function checkOut(int $employeeId, array $payload, array $employee): array {
        if (!$this->schema->tableExists('attendance_records')) {
            throw new \RuntimeException('attendance_records table is not available. Please run database migrations.');
        }

        $tenantId = (int) ($employee['tenant_id'] ?? 0);
        $settings = $this->getSettings($tenantId, null);

        $now = new \DateTimeImmutable('now');
        $today = $now->format('Y-m-d');
        $checkOutAt = $now->format('Y-m-d H:i:s');

        $lat = isset($payload['lat']) ? (float) $payload['lat'] : null;
        $lng = isset($payload['lng']) ? (float) $payload['lng'] : null;
        $photoPath = trim((string) ($payload['photo_path'] ?? ''));

        if ($this->boolValue($settings['require_photo'] ?? true, true) && $photoPath === '') {
            throw new \InvalidArgumentException('Check-out photo is required');
        }

        if ($this->boolValue($settings['require_location'] ?? true, true)) {
            if ($lat === null || $lng === null) {
                throw new \InvalidArgumentException('Check-out location is required');
            }
        }

        $distance = null;
        if ($lat !== null && $lng !== null && $settings['center_lat'] !== null && $settings['center_lng'] !== null) {
            $distance = $this->distanceMeters(
                (float) $settings['center_lat'],
                (float) $settings['center_lng'],
                $lat,
                $lng
            );

            $radius = (float) ($settings['radius_m'] ?? 300);
            if ($distance > $radius) {
                throw new \RuntimeException('You are outside the attendance geofence radius');
            }
        }

        $grace = max(0, (int) ($settings['grace_minutes'] ?? 15));
        $shiftEnd = (string) ($employee['default_shift_end'] ?? '17:00:00');
        $checkOutStatus = $this->computeCheckOutStatus($today, $checkOutAt, $shiftEnd, $grace);

        $this->db->beginTransaction();
        try {
            $recordStmt = $this->db->prepare(
                'SELECT * FROM attendance_records WHERE employee_id = :employee_id AND work_date = :work_date LIMIT 1 FOR UPDATE'
            );
            $recordStmt->execute([
                ':employee_id' => $employeeId,
                ':work_date' => $today,
            ]);
            $record = $recordStmt->fetch(PDO::FETCH_ASSOC);

            if (!$record || empty($record['check_in'])) {
                $this->db->rollBack();
                throw new \RuntimeException('Cannot check out without an active check-in record for today');
            }

            if (!empty($record['check_out'])) {
                $this->db->rollBack();
                throw new \RuntimeException('You are already checked out today');
            }

            $columns = $this->schema->getColumns('attendance_records');
            $updates = [
                'check_out' => $checkOutAt,
            ];

            if (isset($columns['check_out_photo_path'])) {
                $updates['check_out_photo_path'] = $photoPath !== '' ? $photoPath : null;
            }
            if (isset($columns['check_out_lat'])) {
                $updates['check_out_lat'] = $lat;
            }
            if (isset($columns['check_out_lng'])) {
                $updates['check_out_lng'] = $lng;
            }
            if (isset($columns['check_out_distance_m'])) {
                $updates['check_out_distance_m'] = $distance;
            }
            if (isset($columns['check_out_status'])) {
                $updates['check_out_status'] = $checkOutStatus;
            }
            if (isset($columns['updated_at'])) {
                $updates['updated_at'] = $checkOutAt;
            }

            $set = [];
            foreach ($updates as $field => $_) {
                $set[] = $field . ' = :' . $field;
            }

            $stmt = $this->db->prepare('UPDATE attendance_records SET ' . implode(', ', $set) . ' WHERE id = :id');
            foreach ($updates as $field => $value) {
                $stmt->bindValue(':' . $field, $value);
            }
            $stmt->bindValue(':id', (int) $record['id'], PDO::PARAM_INT);
            $stmt->execute();

            $this->db->commit();

            return $this->findAttendanceRecord((int) $record['id']) ?? [
                'id' => (int) $record['id'],
                'employee_id' => $employeeId,
                'work_date' => $today,
                'check_out' => $checkOutAt,
                'check_out_status' => $checkOutStatus,
            ];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveEmployeeByUserId(int $userId): ?array {
        $stmt = $this->db->prepare('SELECT * FROM employees WHERE user_id = :user_id LIMIT 1');
        $stmt->execute([':user_id' => $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findAttendanceRecord(int $attendanceId): ?array {
        $stmt = $this->db->prepare('SELECT * FROM attendance_records WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $attendanceId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    private function computeCheckInStatus(string $workDate, string $actualDateTime, string $shiftStartTime, int $graceMinutes): string {
        $actual = strtotime($actualDateTime);
        $shiftStart = strtotime($workDate . ' ' . $shiftStartTime);
        if ($actual === false || $shiftStart === false) {
            return 'on_time';
        }

        $deadline = $shiftStart + ($graceMinutes * 60);
        return $actual <= $deadline ? 'on_time' : 'late';
    }

    private function computeCheckOutStatus(string $workDate, string $actualDateTime, string $shiftEndTime, int $graceMinutes): string {
        $actual = strtotime($actualDateTime);
        $shiftEnd = strtotime($workDate . ' ' . $shiftEndTime);
        if ($actual === false || $shiftEnd === false) {
            return 'on_time';
        }

        $earlyBoundary = $shiftEnd - ($graceMinutes * 60);
        if ($actual < $earlyBoundary) {
            return 'early';
        }

        if ($actual > ($shiftEnd + 7200)) {
            return 'overtime';
        }

        return 'on_time';
    }

    private function distanceMeters(float $latA, float $lngA, float $latB, float $lngB): float {
        $earthRadius = 6371000;
        $dLat = deg2rad($latB - $latA);
        $dLng = deg2rad($lngB - $lngA);

        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($latA)) * cos(deg2rad($latB))
            * sin($dLng / 2) * sin($dLng / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }

    /**
     * @param mixed $value
     */
    private function boolValue($value, bool $default = false): bool {
        if (is_bool($value)) {
            return $value;
        }

        $parsed = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if ($parsed === null) {
            return $default;
        }

        return $parsed;
    }
}
