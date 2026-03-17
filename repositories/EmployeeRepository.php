<?php
/**
 * EmployeeRepository — Database queries for employee_info + account tables.
 *
 * Tables: employee_info, account
 */
require_once __DIR__ . '/../core/BaseRepository.php';

class EmployeeRepository extends BaseRepository
{
    // ========== READ ==========

    public function findById(string $empId): ?array
    {
        return $this->fetchOne(
            "SELECT * FROM employee_info WHERE emp_id = ?",
            "s", [$empId]
        );
    }

    public function findAll(string $orderBy = 'emp_id'): array
    {
        return $this->fetchAll("SELECT * FROM employee_info ORDER BY $orderBy");
    }

    public function findByWorkDate(string $date): array
    {
        return $this->fetchAll(
            "SELECT ei.*, es.shift_code
             FROM employee_info ei
             INNER JOIN employee_schedule es ON ei.emp_id = es.emp_id
                AND es.work_date = ?
             ORDER BY ei.emp_id",
            "s", [$date]
        );
    }

    public function countAll(): int
    {
        $row = $this->fetchOne("SELECT COUNT(*) AS total FROM employee_info");
        return (int)($row['total'] ?? 0);
    }

    public function countByWorkStatus(string $status): int
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM employee_info WHERE work_status = ?",
            "s", [$status]
        );
        return (int)($row['total'] ?? 0);
    }

    public function getFullName(string $empId): string
    {
        $row = $this->fetchOne(
            "SELECT full_name FROM employee_info WHERE emp_id = ?",
            "s", [$empId]
        );
        return $row['full_name'] ?? $empId;
    }

    public function getNextEmpId(): string
    {
        $row = $this->fetchOne("SELECT emp_id FROM employee_info ORDER BY emp_id DESC LIMIT 1");
        $nextNum = 1;
        if ($row) {
            preg_match('/(\d+)$/', $row['emp_id'], $m);
            $nextNum = (int)($m[1] ?? 0) + 1;
        }
        return 'EMP' . str_pad($nextNum, 3, '0', STR_PAD_LEFT);
    }

    public function findAccountByUsername(string $username): ?array
    {
        return $this->fetchOne("SELECT * FROM account WHERE username = ?", "s", [$username]);
    }

    public function updateAccount(int $accountId, array $data): bool
    {
        return $this->execute(
            "UPDATE account SET username=?, email=? WHERE id=?",
            "ssi", [$data['username'], $data['email'], $accountId]
        ) >= 0;
    }

    public function updateAccountPassword(int $accountId, string $hashedPassword): bool
    {
        return $this->execute(
            "UPDATE account SET password=? WHERE id=?",
            "si", [$hashedPassword, $accountId]
        ) >= 0;
    }

    public function usernameExistsExcept(string $username, int $excludeId): bool
    {
        $row = $this->fetchOne(
            "SELECT id FROM account WHERE username = ? AND id != ?",
            "si", [$username, $excludeId]
        );
        return $row !== null;
    }

    // ========== WRITE ==========

    public function create(array $data): bool
    {
        return $this->execute(
            "INSERT INTO employee_info (emp_id, full_name, line_id, phone_number, profile_img, work_status, activity_status)
             VALUES (?, ?, ?, ?, ?, ?, ?)",
            "sssssss",
            [$data['emp_id'], $data['full_name'], $data['line_id'], $data['phone_number'],
             $data['profile_img'], $data['work_status'], $data['activity_status']]
        ) >= 0;
    }

    public function update(string $empId, array $data): bool
    {
        if (isset($data['profile_img'])) {
            return $this->execute(
                "UPDATE employee_info SET full_name=?, line_id=?, phone_number=?, profile_img=? WHERE emp_id=?",
                "sssss",
                [$data['full_name'], $data['line_id'], $data['phone_number'], $data['profile_img'], $empId]
            ) >= 0;
        }
        return $this->execute(
            "UPDATE employee_info SET full_name=?, line_id=?, phone_number=? WHERE emp_id=?",
            "ssss",
            [$data['full_name'], $data['line_id'], $data['phone_number'], $empId]
        ) >= 0;
    }

    public function delete(string $empId): bool
    {
        $db = \Database::getInstance();
        $db->beginTransaction();
        try {
            $db->execute("DELETE FROM account WHERE emp_id = ?", "s", [$empId]);
            $db->execute("DELETE FROM employee_info WHERE emp_id = ?", "s", [$empId]);
            $db->commit();
            return true;
        } catch (\Throwable $e) {
            $db->rollback();
            return false;
        }
    }

    public function updateWorkStatus(string $empId, string $workStatus): bool
    {
        return $this->execute(
            "UPDATE employee_info SET work_status = ? WHERE emp_id = ?",
            "ss", [$workStatus, $empId]
        ) >= 0;
    }

    public function updateActivityStatus(string $empId, string $activityStatus): bool
    {
        return $this->execute(
            "UPDATE employee_info SET activity_status = ? WHERE emp_id = ?",
            "ss", [$activityStatus, $empId]
        ) >= 0;
    }

    public function setWorking(string $empId): bool
    {
        return $this->execute(
            "UPDATE employee_info SET work_status = 'ไม่ว่าง', activity_status = 'ทำงาน' WHERE emp_id = ?",
            "s", [$empId]
        ) >= 0;
    }

    public function setFree(string $empId): bool
    {
        return $this->execute(
            "UPDATE employee_info SET work_status = 'ว่าง' WHERE emp_id = ?",
            "s", [$empId]
        ) >= 0;
    }

    public function empIdExists(string $empId): bool
    {
        $row = $this->fetchOne(
            "SELECT emp_id FROM employee_info WHERE emp_id = ?",
            "s", [$empId]
        );
        return $row !== null;
    }

    // ========== Account ==========

    public function findAccount(string $username): ?array
    {
        return $this->fetchOne(
            "SELECT a.*, ei.full_name, ei.profile_img
             FROM account a
             LEFT JOIN employee_info ei ON a.emp_id = ei.emp_id
             WHERE a.username = ?",
            "s", [$username]
        );
    }

    public function createAccount(array $data): bool
    {
        return $this->execute(
            "INSERT INTO account (emp_id, email, username, password, role, status)
             VALUES (?, ?, ?, ?, ?, 'active')",
            "sssss",
            [$data['emp_id'], $data['email'], $data['username'], $data['password'], $data['role']]
        ) >= 0;
    }

    public function usernameExists(string $username): bool
    {
        $row = $this->fetchOne(
            "SELECT id FROM account WHERE username = ?",
            "s", [$username]
        );
        return $row !== null;
    }

    /**
     * Get employee job counts (planned/active per employee)
     */
    public function getJobCounts(): array
    {
        return $this->fetchAll(
            "SELECT ei.emp_id, ei.full_name,
                    SUM(w.status = 'active') AS active_count,
                    SUM(w.status = 'planned') AS planned_count,
                    COUNT(w.id) AS total_count
             FROM employee_info ei
             LEFT JOIN work w ON ei.emp_id = w.emp_id
             GROUP BY ei.emp_id
             ORDER BY (SUM(w.status = 'active') + SUM(w.status = 'planned')) DESC, ei.full_name"
        );
    }
}
