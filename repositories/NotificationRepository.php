<?php
/**
 * NotificationRepository — Database queries for notifications table.
 *
 * Tables: notifications
 */
require_once __DIR__ . '/../core/BaseRepository.php';

class NotificationRepository extends BaseRepository
{
    public function getForAdmin(int $limit = 30): array
    {
        return $this->fetchAll(
            "SELECT * FROM notifications WHERE deleted_at IS NULL ORDER BY created_at DESC LIMIT ?",
            "i", [$limit]
        );
    }

    public function getForEmployee(string $empId, int $limit = 30): array
    {
        return $this->fetchAll(
            "SELECT * FROM notifications WHERE emp_id = ? AND deleted_at IS NULL ORDER BY created_at DESC LIMIT ?",
            "si", [$empId, $limit]
        );
    }

    public function create(array $data): int
    {
        return $this->insert(
            "INSERT INTO notifications (emp_id, work_id, type, title, message, is_read, created_at)
             VALUES (?, ?, ?, ?, ?, 0, NOW())",
            "sisss",
            [$data['emp_id'], $data['work_id'], $data['type'], $data['title'], $data['message']]
        );
    }

    public function markRead(int $id): bool
    {
        return $this->execute(
            "UPDATE notifications SET is_read = 1 WHERE id = ?",
            "i", [$id]
        ) >= 0;
    }

    public function markAllRead(?string $empId = null): int
    {
        if ($empId !== null) {
            return $this->execute(
                "UPDATE notifications SET is_read = 1 WHERE emp_id = ? AND is_read = 0",
                "s", [$empId]
            );
        }
        return $this->execute("UPDATE notifications SET is_read = 1 WHERE is_read = 0");
    }

    public function softDelete(int $id): bool
    {
        return $this->execute(
            "UPDATE notifications SET deleted_at = NOW() WHERE id = ?",
            "i", [$id]
        ) > 0;
    }

    public function countUnread(?string $empId = null): int
    {
        if ($empId !== null) {
            $row = $this->fetchOne(
                "SELECT COUNT(*) AS cnt FROM notifications WHERE emp_id = ? AND is_read = 0 AND deleted_at IS NULL",
                "s", [$empId]
            );
        } else {
            $row = $this->fetchOne(
                "SELECT COUNT(*) AS cnt FROM notifications WHERE is_read = 0 AND deleted_at IS NULL"
            );
        }
        return (int)($row['cnt'] ?? 0);
    }
}
