<?php
/**
 * WorkRepository — Database queries for work + work_devices tables.
 *
 * Tables: work, work_devices
 */
require_once __DIR__ . '/../core/BaseRepository.php';
require_once __DIR__ . '/../core/WorkStatus.php';

class WorkRepository extends BaseRepository
{
    // Allowlist for ORDER BY clauses — prevents SQL injection
    private const ALLOWED_ORDERS = [
        'start_time DESC',
        'start_time ASC',
        "FIELD(priority,'critical','high','normal','low'), start_time",
    ];

    private function safeOrder(string $order, string $default = 'start_time DESC'): string
    {
        return in_array($order, self::ALLOWED_ORDERS, true) ? $order : $default;
    }

    // ========== READ ==========

    public function findById(int $workId): ?array
    {
        return $this->fetchOne(
            "SELECT w.*, ei.full_name
             FROM work w
             JOIN employee_info ei ON w.emp_id = ei.emp_id
             WHERE w.id = ?",
            "i", [$workId]
        );
    }

    public function findByStatus(string $status, string $order = 'start_time DESC'): array
    {
        $order = $this->safeOrder($order);
        return $this->fetchAll(
            "SELECT w.id AS work_id, w.start_time, w.place_name, w.job_detail,
                    w.priority, w.category, w.emp_id, w.map_id, w.status,
                    ei.full_name, ei.emp_id
             FROM work w
             JOIN employee_info ei ON w.emp_id = ei.emp_id
             WHERE w.status = ?
             ORDER BY $order",
            "s", [$status]
        );
    }

    public function countByStatus(string $status): int
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM work WHERE status = ?",
            "s", [$status]
        );
        return (int)($row['total'] ?? 0);
    }

    public function countByStatusAndEmployee(string $empId, string $status): int
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM work WHERE emp_id = ? AND status = ?",
            "ss", [$empId, $status]
        );
        return (int)($row['total'] ?? 0);
    }

    public function getSummary(): array
    {
        $row = $this->fetchOne(
            "SELECT
                SUM(status = 'planned' AND DATE(start_time) = CURDATE()) AS today_planned,
                SUM(status = 'active') AS today_active,
                SUM(status = 'planned') AS total_planned,
                SUM(status = 'active') AS total_active
             FROM work"
        );
        return [
            'today_planned' => (int)($row['today_planned'] ?? 0),
            'today_active'  => (int)($row['today_active'] ?? 0),
            'total_planned' => (int)($row['total_planned'] ?? 0),
            'total_active'  => (int)($row['total_active'] ?? 0),
        ];
    }

    public function getDevicesByWorkId(int $workId): array
    {
        return $this->fetchAll(
            "SELECT * FROM work_devices WHERE work_id = ?",
            "i", [$workId]
        );
    }

    public function getDevicesByWorkIds(array $workIds): array
    {
        if (empty($workIds)) return [];
        $ids = implode(',', array_map('intval', $workIds));
        return $this->fetchAll("SELECT * FROM work_devices WHERE work_id IN ($ids)");
    }

    public function getActiveDevices(): array
    {
        return $this->fetchAll(
            "SELECT wd.work_id, wd.action, wd.device_type, wd.qty
             FROM work_devices wd
             JOIN work w ON wd.work_id = w.id
             WHERE w.status IN (?, ?)",
            "ss", [WorkStatus::ACTIVE, WorkStatus::PLANNED]
        );
    }

    public function getByEmployeeAndStatus(string $empId, string $status): array
    {
        return $this->fetchAll(
            "SELECT id AS work_id, start_time, job_detail, place_name, map_id, priority, category, note
             FROM work
             WHERE emp_id = ? AND status = ?
             ORDER BY FIELD(priority,'critical','high','normal','low'), start_time",
            "ss", [$empId, $status]
        );
    }

    public function getActiveCheckins(): array
    {
        return $this->fetchAll(
            "SELECT w.id AS work_id, w.emp_id, w.place_name, w.job_detail,
                    w.start_time, w.priority, w.category, w.checkin_photo,
                    ei.full_name,
                    m.contact_name, m.contact_phone, m.google_map_link
             FROM work w
             JOIN employee_info ei ON w.emp_id = ei.emp_id
             LEFT JOIN map m ON w.map_id = m.id
             WHERE w.status = 'active' AND w.checkin_photo IS NOT NULL AND w.checkin_photo != ''
             ORDER BY w.start_time DESC"
        );
    }

    public function getCheckinsByFilter(string $date, string $search): array
    {
        $conditions = ["w.checkin_photo IS NOT NULL", "w.checkin_photo != ''"];
        $types = '';
        $params = [];

        if ($date !== '') {
            $conditions[] = "DATE(w.start_time) = ?";
            $types .= 's';
            $params[] = $date;
        }

        if ($search !== '') {
            $like = "%$search%";
            $conditions[] = "(w.place_name LIKE ? OR ei.full_name LIKE ? OR w.job_detail LIKE ?)";
            $types .= 'sss';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $where = implode(' AND ', $conditions);
        $sql = "SELECT w.id AS work_id, w.emp_id, w.place_name, w.job_detail,
                       w.start_time, w.priority, w.category, w.checkin_photo, w.status,
                       ei.full_name,
                       m.contact_name, m.contact_phone, m.google_map_link
                FROM work w
                JOIN employee_info ei ON w.emp_id = ei.emp_id
                LEFT JOIN map m ON w.map_id = m.id
                WHERE $where
                ORDER BY w.start_time DESC";

        return $types ? $this->fetchAll($sql, $types, $params) : $this->fetchAll($sql);
    }

    public function getActiveCheckinCount(): int
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS cnt FROM work WHERE status = ? AND checkin_photo IS NOT NULL AND checkin_photo != ''",
            "s", [WorkStatus::ACTIVE]
        );
        return (int)($row['cnt'] ?? 0);
    }

    public function getRemainingByEmployee(): array
    {
        return $this->fetchAll(
            "SELECT w.id, w.emp_id, w.place_name, w.status, w.priority, w.category
             FROM work w
             WHERE w.status IN (?, ?)
             ORDER BY FIELD(w.status,'active','planned'), " . Priority::ORDER_SQL,
            "ss", [WorkStatus::PLANNED, WorkStatus::ACTIVE]
        );
    }

    /**
     * งานล่าสุด/ปัจจุบันต่อพนักงาน (UNION: planned + active + history)
     * ใช้สำหรับแสดงคอลัมน์ "งานล่าสุด" ในตารางพนักงาน index.php
     */
    public function getLatestPerEmployee(): array
    {
        return $this->fetchAll(
            "SELECT emp_id, id AS work_id, place_name, start_time, ? AS wstatus FROM work WHERE status = ?
             UNION ALL
             SELECT emp_id, id AS work_id, place_name, start_time, ? AS wstatus FROM work WHERE status = ?
             UNION ALL
             SELECT emp_id, id AS work_id, place_name, end_time AS start_time, ? AS wstatus FROM history
             ORDER BY start_time DESC",
            "sssss",
            [WorkStatus::PLANNED, WorkStatus::PLANNED, WorkStatus::ACTIVE, WorkStatus::ACTIVE, WorkStatus::DONE]
        );
    }

    /**
     * งาน planned หรือ active พร้อมข้อมูลติดต่อ (join map)
     * ใช้สำหรับแสดงการ์ดแผนงาน/งานที่กำลังทำ ใน index.php
     */
    public function findByStatusWithContact(string $status): array
    {
        return $this->fetchAll(
            "SELECT w.id AS work_id, ei.emp_id, ei.full_name, w.place_name, w.start_time,
                    w.priority, w.category, m.contact_name, m.contact_phone
             FROM work w
             JOIN employee_info ei ON w.emp_id = ei.emp_id
             LEFT JOIN map m ON w.map_id = m.id
             WHERE w.status = ?
             ORDER BY " . Priority::ORDER_SQL . ", w.start_time",
            "s", [$status]
        );
    }

    // ========== WRITE ==========

    public function create(array $data): int
    {
        return $this->insert(
            "INSERT INTO work (emp_id, map_id, place_name, job_detail, priority, category, note, start_time, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
            "sisssssss",
            [$data['emp_id'], $data['map_id'], $data['place_name'], $data['job_detail'],
             $data['priority'], $data['category'], $data['note'], $data['start_time'], $data['status']]
        );
    }

    public function addDevice(int $workId, array $dev): void
    {
        $this->execute(
            "INSERT INTO work_devices (work_id, action, device_type, qty, device_name, note)
             VALUES (?, ?, ?, ?, ?, ?)",
            "ississ",
            [$workId, $dev['action'], $dev['device_type'], $dev['qty'], $dev['device_name'], $dev['note']]
        );
    }

    public function startWork(int $workId): bool
    {
        $now = date('Y-m-d H:i:s');
        return $this->execute(
            "UPDATE work SET status = 'active', start_time = ? WHERE id = ?",
            "si", [$now, $workId]
        ) > 0;
    }

    public function updateEmployee(int $workId, string $empId): bool
    {
        return $this->execute(
            "UPDATE work SET emp_id = ? WHERE id = ?",
            "si", [$empId, $workId]
        ) > 0;
    }

    public function deleteWork(int $workId): bool
    {
        $this->execute("DELETE FROM work_devices WHERE work_id = ?", "i", [$workId]);
        return $this->execute("DELETE FROM work WHERE id = ?", "i", [$workId]) > 0;
    }
}
