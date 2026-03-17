<?php
/**
 * DeviceRepository — Centralizes device queries for both work and history.
 *
 * Replaces duplicate addDevice() / getDevices() methods that existed in
 * both WorkRepository and HistoryRepository.
 *
 * Tables: work_devices, history_devices
 */
require_once __DIR__ . '/../core/BaseRepository.php';

class DeviceRepository extends BaseRepository
{
    // ========== work_devices ==========

    public function addToWork(int $workId, array $dev): void
    {
        $this->execute(
            "INSERT INTO work_devices (work_id, action, device_type, qty, device_name, note)
             VALUES (?, ?, ?, ?, ?, ?)",
            "ississ",
            [$workId, $dev['action'], $dev['device_type'], $dev['qty'], $dev['device_name'] ?? '', $dev['note'] ?? '']
        );
    }

    public function getByWorkId(int $workId): array
    {
        return $this->fetchAll(
            "SELECT * FROM work_devices WHERE work_id = ?",
            "i", [$workId]
        );
    }

    public function getByWorkIds(array $workIds): array
    {
        if (empty($workIds)) return [];
        $ids = implode(',', array_map('intval', $workIds));
        return $this->fetchAll("SELECT * FROM work_devices WHERE work_id IN ($ids)");
    }

    public function deleteByWorkId(int $workId): void
    {
        $this->execute("DELETE FROM work_devices WHERE work_id = ?", "i", [$workId]);
    }

    // ========== history_devices ==========

    public function addToHistory(int $historyId, array $dev): void
    {
        $this->execute(
            "INSERT INTO history_devices (history_id, action, device_type, qty, device_name, note)
             VALUES (?, ?, ?, ?, ?, ?)",
            "ississ",
            [$historyId, $dev['action'], $dev['device_type'], $dev['qty'], $dev['device_name'] ?? '', $dev['note'] ?? '']
        );
    }

    public function getByHistoryId(int $historyId): array
    {
        return $this->fetchAll(
            "SELECT * FROM history_devices WHERE history_id = ?",
            "i", [$historyId]
        );
    }
}
