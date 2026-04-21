<?php
namespace App\Services;

use App\Core\Database;
use PDO;

class PayrollService {
    private PDO $db;
    private SchemaInspectorService $schema;

    public function __construct() {
        $this->db = Database::getConnection();
        $this->schema = new SchemaInspectorService();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listPeriods(int $tenantId, int $limit = 50): array {
        $this->assertPayrollTables();
        $limit = max(1, min($limit, 200));

        $stmt = $this->db->prepare(
            'SELECT * FROM payroll_periods
             WHERE tenant_id = :tenant_id
             ORDER BY period_start DESC, id DESC
             LIMIT :limit'
        );
        $stmt->bindValue(':tenant_id', $tenantId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function createPeriod(int $tenantId, array $payload, int $userId): array {
        $this->assertPayrollTables();

        $periodCode = trim((string) ($payload['period_code'] ?? ''));
        $periodStart = trim((string) ($payload['period_start'] ?? ''));
        $periodEnd = trim((string) ($payload['period_end'] ?? ''));
        $payrollDate = trim((string) ($payload['payroll_date'] ?? ''));
        $notes = trim((string) ($payload['notes'] ?? ''));

        if ($periodCode === '' || $periodStart === '' || $periodEnd === '') {
            throw new \InvalidArgumentException('period_code, period_start, and period_end are required');
        }

        if ($periodEnd < $periodStart) {
            throw new \InvalidArgumentException('period_end must be on or after period_start');
        }

        $stmt = $this->db->prepare(
            'INSERT INTO payroll_periods
             (tenant_id, period_code, period_start, period_end, payroll_date, status, notes, created_by)
             VALUES
             (:tenant_id, :period_code, :period_start, :period_end, :payroll_date, :status, :notes, :created_by)'
        );

        $stmt->execute([
            ':tenant_id' => $tenantId,
            ':period_code' => $periodCode,
            ':period_start' => $periodStart,
            ':period_end' => $periodEnd,
            ':payroll_date' => $payrollDate !== '' ? $payrollDate : null,
            ':status' => 'draft',
            ':notes' => $notes !== '' ? $notes : null,
            ':created_by' => $userId > 0 ? $userId : null,
        ]);

        $periodId = (int) $this->db->lastInsertId();
        $this->audit($periodId, null, $userId, 'period.created', ['period_code' => $periodCode]);

        return $this->findPeriod($periodId) ?? [
            'id' => $periodId,
            'tenant_id' => $tenantId,
            'period_code' => $periodCode,
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
            'status' => 'draft',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function generateEntries(int $periodId, int $userId): array {
        $this->assertPayrollTables();
        $period = $this->findPeriod($periodId);
        if ($period === null) {
            throw new \RuntimeException('Payroll period not found');
        }

        $status = strtolower((string) ($period['status'] ?? 'draft'));
        if (in_array($status, ['released', 'finance_approved'], true)) {
            throw new \RuntimeException('Cannot regenerate entries for an approved or released period');
        }

        $periodStart = (string) ($period['period_start'] ?? '');
        $periodEnd = (string) ($period['period_end'] ?? '');
        $tenantId = (int) ($period['tenant_id'] ?? 0);

        $employeesStmt = $this->db->prepare(
            'SELECT id, base_salary, hourly_rate
             FROM employees
             WHERE tenant_id = :tenant_id AND status = "active"'
        );
        $employeesStmt->execute([':tenant_id' => $tenantId]);
        $employees = $employeesStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $generated = 0;

        $this->db->beginTransaction();
        try {
            foreach ($employees as $employee) {
                $employeeId = (int) ($employee['id'] ?? 0);
                if ($employeeId <= 0) {
                    continue;
                }

                $attendanceStmt = $this->db->prepare(
                    'SELECT
                        COUNT(CASE WHEN check_in IS NOT NULL THEN 1 END) AS days_present,
                        COUNT(CASE WHEN LOWER(COALESCE(check_out_status, "")) = "overtime" THEN 1 END) AS overtime_days
                     FROM attendance_records
                     WHERE employee_id = :employee_id AND work_date BETWEEN :period_start AND :period_end'
                );
                $attendanceStmt->execute([
                    ':employee_id' => $employeeId,
                    ':period_start' => $periodStart,
                    ':period_end' => $periodEnd,
                ]);
                $attendance = $attendanceStmt->fetch(PDO::FETCH_ASSOC) ?: [];

                $daysPresent = (float) ($attendance['days_present'] ?? 0);
                $overtimeDays = (float) ($attendance['overtime_days'] ?? 0);
                $overtimeHours = $overtimeDays * 2.0;

                $baseSalary = (float) ($employee['base_salary'] ?? 0);
                $hourlyRate = (float) ($employee['hourly_rate'] ?? 0);
                if ($hourlyRate <= 0 && $baseSalary > 0) {
                    $hourlyRate = $baseSalary / (22 * 8);
                }

                $overtimeAmount = $hourlyRate * 1.25 * $overtimeHours;
                $allowanceAmount = 0.0;
                $bonusAmount = 0.0;
                $grossAmount = $baseSalary + $overtimeAmount + $allowanceAmount + $bonusAmount;
                $totalDeductions = $this->sumExistingDeductions($periodId, $employeeId);
                $netAmount = $grossAmount - $totalDeductions;

                $entryStmt = $this->db->prepare(
                    'INSERT INTO payroll_entries
                     (payroll_period_id, employee_id, base_salary, days_present, overtime_hours, overtime_amount, allowance_amount, bonus_amount, gross_amount, total_deductions, net_amount, status)
                     VALUES
                     (:payroll_period_id, :employee_id, :base_salary, :days_present, :overtime_hours, :overtime_amount, :allowance_amount, :bonus_amount, :gross_amount, :total_deductions, :net_amount, :status)
                     ON DUPLICATE KEY UPDATE
                        base_salary = VALUES(base_salary),
                        days_present = VALUES(days_present),
                        overtime_hours = VALUES(overtime_hours),
                        overtime_amount = VALUES(overtime_amount),
                        allowance_amount = VALUES(allowance_amount),
                        bonus_amount = VALUES(bonus_amount),
                        gross_amount = VALUES(gross_amount),
                        total_deductions = VALUES(total_deductions),
                        net_amount = VALUES(net_amount),
                        status = VALUES(status),
                        updated_at = NOW()'
                );
                $entryStmt->execute([
                    ':payroll_period_id' => $periodId,
                    ':employee_id' => $employeeId,
                    ':base_salary' => $baseSalary,
                    ':days_present' => $daysPresent,
                    ':overtime_hours' => $overtimeHours,
                    ':overtime_amount' => $overtimeAmount,
                    ':allowance_amount' => $allowanceAmount,
                    ':bonus_amount' => $bonusAmount,
                    ':gross_amount' => $grossAmount,
                    ':total_deductions' => $totalDeductions,
                    ':net_amount' => $netAmount,
                    ':status' => 'draft',
                ]);

                $generated++;
            }

            $this->db->prepare('UPDATE payroll_periods SET status = :status, updated_at = NOW() WHERE id = :id')
                ->execute([
                    ':status' => 'generated',
                    ':id' => $periodId,
                ]);

            $this->audit($periodId, null, $userId, 'period.generated', ['entries' => $generated]);

            $this->db->commit();

            return [
                'period_id' => $periodId,
                'generated_entries' => $generated,
                'status' => 'generated',
            ];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listEntries(int $periodId): array {
        $this->assertPayrollTables();

        $stmt = $this->db->prepare(
            'SELECT pe.*, e.first_name, e.last_name, e.job_title
             FROM payroll_entries pe
             JOIN employees e ON e.id = pe.employee_id
             WHERE pe.payroll_period_id = :payroll_period_id
             ORDER BY e.last_name ASC, e.first_name ASC'
        );
        $stmt->execute([':payroll_period_id' => $periodId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @return array<string, mixed>
     */
    public function approvePeriod(int $periodId, string $stage, int $userId): array {
        $this->assertPayrollTables();

        $stage = strtolower(trim($stage));
        if (!in_array($stage, ['hr', 'finance'], true)) {
            throw new \InvalidArgumentException('Approval stage must be hr or finance');
        }

        $period = $this->findPeriod($periodId);
        if ($period === null) {
            throw new \RuntimeException('Payroll period not found');
        }

        $status = strtolower((string) ($period['status'] ?? 'draft'));
        $updates = [];

        if ($stage === 'hr') {
            if (!in_array($status, ['generated', 'draft', 'hr_rejected'], true)) {
                throw new \RuntimeException('HR approval is only allowed on generated draft periods');
            }

            $updates = [
                'status' => 'hr_approved',
                'approved_by_hr' => $userId,
                'approved_at_hr' => date('Y-m-d H:i:s'),
            ];
        } else {
            if ($status !== 'hr_approved') {
                throw new \RuntimeException('Finance approval requires prior HR approval');
            }

            $updates = [
                'status' => 'finance_approved',
                'approved_by_finance' => $userId,
                'approved_at_finance' => date('Y-m-d H:i:s'),
            ];
        }

        $set = [];
        foreach ($updates as $field => $_) {
            $set[] = $field . ' = :' . $field;
        }
        $set[] = 'updated_at = NOW()';

        $stmt = $this->db->prepare('UPDATE payroll_periods SET ' . implode(', ', $set) . ' WHERE id = :id');
        foreach ($updates as $field => $value) {
            $stmt->bindValue(':' . $field, $value);
        }
        $stmt->bindValue(':id', $periodId, PDO::PARAM_INT);
        $stmt->execute();

        $this->audit($periodId, null, $userId, 'period.approved.' . $stage, ['status' => $updates['status']]);

        return $this->findPeriod($periodId) ?? [];
    }

    /**
     * @return array<string, mixed>
     */
    public function releasePeriod(int $periodId, int $userId): array {
        $this->assertPayrollTables();

        $period = $this->findPeriod($periodId);
        if ($period === null) {
            throw new \RuntimeException('Payroll period not found');
        }

        $status = strtolower((string) ($period['status'] ?? 'draft'));
        if ($status !== 'finance_approved') {
            throw new \RuntimeException('Payroll period must be finance approved before release');
        }

        $releasedAt = date('Y-m-d H:i:s');

        $this->db->beginTransaction();
        try {
            $this->db->prepare('UPDATE payroll_periods SET status = :status, released_at = :released_at, updated_at = NOW() WHERE id = :id')
                ->execute([
                    ':status' => 'released',
                    ':released_at' => $releasedAt,
                    ':id' => $periodId,
                ]);

            $this->db->prepare('UPDATE payroll_entries SET status = :status, released_at = :released_at, updated_at = NOW() WHERE payroll_period_id = :period_id')
                ->execute([
                    ':status' => 'released',
                    ':released_at' => $releasedAt,
                    ':period_id' => $periodId,
                ]);

            $this->syncLedgerForReleasedPeriod($periodId);
            $this->audit($periodId, null, $userId, 'period.released', ['released_at' => $releasedAt]);

            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        return $this->findPeriod($periodId) ?? [];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findPeriod(int $periodId): ?array {
        $stmt = $this->db->prepare('SELECT * FROM payroll_periods WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $periodId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    private function sumExistingDeductions(int $periodId, int $employeeId): float {
        if (!$this->schema->tableExists('payroll_entry_deductions')) {
            return 0.0;
        }

        $stmt = $this->db->prepare(
            'SELECT COALESCE(SUM(d.deduction_amount), 0) AS total
             FROM payroll_entry_deductions d
             JOIN payroll_entries pe ON pe.id = d.payroll_entry_id
             WHERE pe.payroll_period_id = :period_id AND pe.employee_id = :employee_id'
        );
        $stmt->execute([
            ':period_id' => $periodId,
            ':employee_id' => $employeeId,
        ]);

        return (float) $stmt->fetchColumn();
    }

    private function syncLedgerForReleasedPeriod(int $periodId): void {
        if (!$this->schema->tableExists('journal_entries')) {
            return;
        }

        $period = $this->findPeriod($periodId);
        if ($period === null) {
            return;
        }

        $periodCode = (string) ($period['period_code'] ?? ('PERIOD-' . $periodId));
        $totalStmt = $this->db->prepare('SELECT COALESCE(SUM(net_amount), 0) AS total FROM payroll_entries WHERE payroll_period_id = :period_id');
        $totalStmt->execute([':period_id' => $periodId]);
        $total = (float) $totalStmt->fetchColumn();

        if ($total <= 0) {
            return;
        }

        $description = 'Payroll released for period ' . $periodCode;
        $dupStmt = $this->db->prepare('SELECT id FROM journal_entries WHERE description = :description LIMIT 1');
        $dupStmt->execute([':description' => $description]);
        if ($dupStmt->fetch(PDO::FETCH_ASSOC)) {
            return;
        }

        $insertStmt = $this->db->prepare(
            'INSERT INTO journal_entries
             (entry_date, description, debit_account, credit_account, amount, created_by)
             VALUES
             (:entry_date, :description, :debit_account, :credit_account, :amount, :created_by)'
        );
        $insertStmt->execute([
            ':entry_date' => date('Y-m-d'),
            ':description' => $description,
            ':debit_account' => 'Payroll Expense',
            ':credit_account' => 'Cash / Bank',
            ':amount' => $total,
            ':created_by' => $_SESSION['user_id'] ?? null,
        ]);
    }

    /**
     * @param array<string, mixed> $details
     */
    private function audit(int $periodId, ?int $entryId, int $userId, string $action, array $details = []): void {
        if (!$this->schema->tableExists('payroll_audit_logs')) {
            return;
        }

        $stmt = $this->db->prepare(
            'INSERT INTO payroll_audit_logs
             (payroll_period_id, payroll_entry_id, actor_user_id, action, details_json)
             VALUES
             (:payroll_period_id, :payroll_entry_id, :actor_user_id, :action, :details_json)'
        );

        $stmt->execute([
            ':payroll_period_id' => $periodId,
            ':payroll_entry_id' => $entryId,
            ':actor_user_id' => $userId > 0 ? $userId : null,
            ':action' => $action,
            ':details_json' => json_encode($details, JSON_UNESCAPED_UNICODE),
        ]);
    }

    private function assertPayrollTables(): void {
        if (!$this->schema->tableExists('payroll_periods') || !$this->schema->tableExists('payroll_entries')) {
            throw new \RuntimeException('Payroll tables are not available. Please run database migrations.');
        }
    }
}
