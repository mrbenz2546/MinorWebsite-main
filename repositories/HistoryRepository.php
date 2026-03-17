<?php
/**
 * HistoryRepository — Database queries for history + history_devices tables.
 *
 * Tables: history, history_devices
 */
require_once __DIR__ . '/../core/BaseRepository.php';

class HistoryRepository extends BaseRepository
{
    // ========== READ ==========

    public function findById(int $id): ?array
    {
        return $this->fetchOne("SELECT * FROM history WHERE id = ?", "i", [$id]);
    }

    public function findByIdAndEmployee(int $id, string $empId): ?array
    {
        return $this->fetchOne(
            "SELECT * FROM history WHERE id = ? AND emp_id = ?",
            "is", [$id, $empId]
        );
    }

    public function getByEmployee(string $empId, int $limit = 50): array
    {
        return $this->fetchAll(
            "SELECT * FROM history WHERE emp_id = ? ORDER BY end_time DESC LIMIT $limit",
            "s", [$empId]
        );
    }

    public function countToday(): int
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM history WHERE DATE(end_time) = CURDATE()"
        );
        return (int)($row['total'] ?? 0);
    }

    public function getCompletedToday(): array
    {
        return $this->fetchAll(
            "SELECT * FROM history WHERE DATE(end_time) = CURDATE() ORDER BY end_time DESC"
        );
    }

    public function getCompletedTodayByEmployee(string $date): array
    {
        return $this->fetchAll(
            "SELECT h.emp_id, h.id, h.place_name, h.priority, h.category
             FROM history h
             WHERE DATE(h.end_time) = ?
             ORDER BY h.end_time DESC",
            "s", [$date]
        );
    }

    public function search(string $keyword = '', string $date = ''): array
    {
        $conditions = [];
        $types      = '';
        $params     = [];

        if ($date !== '') {
            $conditions[] = "DATE(end_time) = ?";
            $types  .= 's';
            $params[] = $date;
        }

        if ($keyword !== '') {
            $like = "%$keyword%";
            $conditions[] = "(place_name LIKE ? OR full_name LIKE ?)";
            $types  .= 'ss';
            $params[] = $like;
            $params[] = $like;
        }

        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        return $this->fetchAll(
            "SELECT * FROM history $where ORDER BY end_time DESC",
            $types, $params
        );
    }

    public function getClosedTodayWithStamp(string $date): array
    {
        return $this->fetchAll(
            "SELECT
                h.id, h.emp_id, h.full_name, h.place_name, h.solution,
                h.start_time, h.end_time, h.priority, h.category,
                (SELECT wp.file_name FROM work_photos wp WHERE wp.history_id = h.id AND wp.photo_type = 'stamp' LIMIT 1) AS stamp_photo
             FROM history h
             WHERE DATE(h.end_time) = ?
             ORDER BY h.end_time DESC",
            "s", [$date]
        );
    }

    public function countByEmployee(string $empId): int
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM history WHERE emp_id = ?",
            "s", [$empId]
        );
        return (int)($row['total'] ?? 0);
    }

    public function getDevicesByHistoryId(int $historyId): array
    {
        return $this->fetchAll(
            "SELECT * FROM history_devices WHERE history_id = ?",
            "i", [$historyId]
        );
    }

    public function getLatestByEmployee(): array
    {
        return $this->fetchAll(
            "SELECT emp_id, id AS work_id, place_name, end_time AS sort_time, 'done' AS wstatus
             FROM history
             ORDER BY end_time DESC"
        );
    }

    // ========== WRITE ==========

    public function create(array $data): int
    {
        return $this->insert(
            "INSERT INTO history (emp_id, full_name, place_name, job_detail, note, priority, category, solution, start_time, end_time, map_id, checkin_photo)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            "ssssssssssis",
            [$data['emp_id'], $data['full_name'], $data['place_name'], $data['job_detail'],
             $data['note'] ?? '',
             $data['priority'], $data['category'], $data['solution'],
             $data['start_time'], $data['end_time'], $data['map_id'], $data['checkin_photo']]
        );
    }

    public function addPhoto(int $historyId, string $photoType, string $fileName): void
    {
        $this->execute(
            "INSERT INTO work_photos (history_id, photo_type, file_name, uploaded_at) VALUES (?, ?, ?, NOW())",
            "iss", [$historyId, $photoType, $fileName]
        );
    }

    public function addDevice(int $historyId, array $dev): void
    {
        $this->execute(
            "INSERT INTO history_devices (history_id, action, device_type, qty, device_name, note)
             VALUES (?, ?, ?, ?, ?, ?)",
            "ississ",
            [$historyId, $dev['action'], $dev['device_type'], $dev['qty'], $dev['device_name'], $dev['note']]
        );
    }
}
