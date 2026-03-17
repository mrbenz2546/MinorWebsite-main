<?php
/**
 * WorkService — Business logic for work management.
 *
 * Lifecycle: planned → active → history (completed)
 * Coordinates work, employee status, devices, and notifications.
 */
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/WorkStatus.php';
require_once __DIR__ . '/../core/Logger.php';
require_once __DIR__ . '/../core/Validator.php';
require_once __DIR__ . '/../repositories/WorkRepository.php';
require_once __DIR__ . '/../repositories/EmployeeRepository.php';
require_once __DIR__ . '/../repositories/HistoryRepository.php';
require_once __DIR__ . '/../repositories/DeviceRepository.php';
require_once __DIR__ . '/../repositories/MapRepository.php';
require_once __DIR__ . '/../repositories/NotificationRepository.php';

class WorkService
{
    private WorkRepository $workRepo;
    private EmployeeRepository $empRepo;
    private HistoryRepository $histRepo;
    private DeviceRepository $deviceRepo;
    private MapRepository $mapRepo;
    private NotificationRepository $notifRepo;

    public function __construct()
    {
        $this->workRepo   = new WorkRepository();
        $this->empRepo    = new EmployeeRepository();
        $this->histRepo   = new HistoryRepository();
        $this->deviceRepo = new DeviceRepository();
        $this->mapRepo    = new MapRepository();
        $this->notifRepo  = new NotificationRepository();
    }

    /**
     * Create a new work assignment with devices and notifications.
     * @return array ['ok' => bool, 'work_id' => int, ...]
     */
    public function createWork(array $input): array
    {
        $errors = Validator::work($input);
        if ($errors) {
            return ['ok' => false, 'msg' => implode(' | ', $errors)];
        }

        $mapId     = Validator::int($input['map_id'] ?? 0);
        $empId     = Validator::str($input['emp_id'] ?? '');
        $startTime = Validator::str($input['start_time'] ?? '');
        $status    = $input['work_status'] ?? WorkStatus::PLANNED;
        $priority  = $input['priority'] ?? Priority::NORMAL;
        $category  = Validator::str($input['category'] ?? '');
        $jobDetail = Validator::str($input['job_detail'] ?? '');
        $note      = Validator::str($input['note'] ?? '');

        $placeName   = $this->mapRepo->getPlaceName($mapId);
        $empFullName = $this->empRepo->getFullName($empId);

        $workId = $this->workRepo->create([
            'emp_id'     => $empId,
            'map_id'     => $mapId,
            'place_name' => $placeName,
            'job_detail' => $jobDetail,
            'priority'   => $priority,
            'category'   => $category,
            'note'       => $note,
            'start_time' => $startTime,
            'status'     => $status,
        ]);

        // Save devices
        $devices = $input['devices'] ?? [];
        foreach ($devices as $dev) {
            $deviceType = $dev['device_type'] ?? '';
            if ($deviceType === '') continue;
            $this->deviceRepo->addToWork($workId, [
                'action'      => strtolower($dev['action'] ?? 'spare'),
                'device_type' => $deviceType,
                'qty'         => (int)($dev['qty'] ?? 1),
                'device_name' => $dev['device_name'] ?? '',
                'note'        => $dev['note'] ?? '',
            ]);
        }

        // Notification: assigned
        $this->notifRepo->create([
            'emp_id'  => $empId,
            'work_id' => $workId,
            'type'    => 'assigned',
            'title'   => "มอบหมายงานใหม่ - $empFullName",
            'message' => "พนักงาน $empFullName ($empId) ได้รับงานที่ สาขา $placeName | รายละเอียด: $jobDetail",
        ]);

        // If starting immediately
        if ($status === WorkStatus::ACTIVE) {
            $this->notifRepo->create([
                'emp_id'  => $empId,
                'work_id' => $workId,
                'type'    => 'started',
                'title'   => "เริ่มงาน - $empFullName",
                'message' => "พนักงาน $empFullName ($empId) เริ่มงานที่ สาขา $placeName",
            ]);
            $this->empRepo->setWorking($empId);
        }

        return [
            'ok'       => true,
            'work_id'  => $workId,
            'emp_id'   => $empId,
            'emp_name' => $empFullName,
            'place'    => $placeName,
            'status'   => $status,
            'msg'      => "บันทึกแผนงาน \"$placeName\" สำเร็จ",
        ];
    }

    /**
     * Start a planned work (planned → active).
     */
    public function startWork(int $workId): array
    {
        $row = $this->workRepo->findById($workId);
        if (!$row) return ['ok' => false, 'msg' => 'ไม่พบงานนี้'];
        if ($row['status'] !== WorkStatus::PLANNED) return ['ok' => false, 'msg' => 'สามารถเริ่มได้เฉพาะงานที่มีสถานะ planned เท่านั้น'];

        $this->workRepo->startWork($workId);
        $this->empRepo->setWorking($row['emp_id']);

        $this->notifRepo->create([
            'emp_id'  => $row['emp_id'],
            'work_id' => $workId,
            'type'    => 'started',
            'title'   => "เริ่มงาน - " . $row['full_name'],
            'message' => "พนักงาน " . $row['full_name'] . " (" . $row['emp_id'] . ") เริ่มงานที่ สาขา " . $row['place_name'],
        ]);

        return [
            'ok'       => true,
            'work_id'  => $workId,
            'emp_name' => $row['full_name'],
            'place'    => $row['place_name'],
            'msg'      => "เริ่มงาน \"" . $row['place_name'] . "\" สำเร็จ",
        ];
    }

    /**
     * End an active work (active → history).
     * Wrapped in transaction — either fully succeeds or fully rolls back.
     */
    public function endWork(int $workId, string $solution = ''): array
    {
        $data = $this->workRepo->findById($workId);
        if (!$data) return ['ok' => false, 'msg' => 'ไม่พบงานนี้'];
        if ($data['status'] !== WorkStatus::ACTIVE) return ['ok' => false, 'msg' => 'สามารถปิดได้เฉพาะงานที่มีสถานะ active เท่านั้น'];

        $endTime = date('Y-m-d H:i:s');
        $devices = $this->deviceRepo->getByWorkId($workId);

        $db = Database::getInstance();
        $db->beginTransaction();
        try {
            // Move to history
            $historyId = $this->histRepo->create([
                'emp_id'        => $data['emp_id'],
                'full_name'     => $data['full_name'],
                'place_name'    => $data['place_name'],
                'job_detail'    => $data['job_detail'],
                'priority'      => $data['priority'],
                'category'      => $data['category'],
                'solution'      => $solution,
                'start_time'    => $data['start_time'],
                'end_time'      => $endTime,
                'map_id'        => $data['map_id'] ? (int)$data['map_id'] : null,
                'checkin_photo' => $data['checkin_photo'] ?? null,
            ]);

            // Copy devices to history_devices
            foreach ($devices as $d) {
                $this->deviceRepo->addToHistory($historyId, $d);
            }

            // Delete work record (cascades work_devices)
            $this->workRepo->deleteWork($workId);

            // Update employee status
            $this->empRepo->setFree($data['emp_id']);

            $db->commit();
        } catch (Throwable $e) {
            $db->rollback();
            Logger::error('endWork failed', ['work_id' => $workId, 'error' => $e->getMessage()]);
            return ['ok' => false, 'msg' => 'เกิดข้อผิดพลาด กรุณาลองใหม่'];
        }

        // Notification (outside transaction — non-critical side effect)
        $this->notifRepo->create([
            'emp_id'  => $data['emp_id'],
            'work_id' => $historyId,
            'type'    => 'completed',
            'title'   => 'ปิดงานเสร็จสิ้น - ' . $data['full_name'],
            'message' => "งาน สาขา " . $data['place_name'] . " ปิดเสร็จสิ้นแล้ว โดย " . $data['full_name'],
        ]);

        return [
            'ok'         => true,
            'work_id'    => $workId,
            'history_id' => $historyId,
            'emp_name'   => $data['full_name'],
            'place'      => $data['place_name'],
            'msg'        => "ปิดงาน \"" . $data['place_name'] . "\" เรียบร้อย",
        ];
    }

    /**
     * Delete a planned work.
     */
    public function deleteWork(int $workId): array
    {
        $row = $this->workRepo->findById($workId);
        if (!$row) return ['ok' => false, 'msg' => 'ไม่พบงานนี้'];
        if ($row['status'] === WorkStatus::ACTIVE) return ['ok' => false, 'msg' => 'ไม่สามารถลบงานที่กำลังดำเนินการได้ กรุณาปิดงานก่อน'];

        $this->workRepo->deleteWork($workId);

        return [
            'ok'      => true,
            'work_id' => $workId,
            'place'   => $row['place_name'],
            'msg'     => "ลบงาน \"" . $row['place_name'] . "\" เรียบร้อย",
        ];
    }

    /**
     * Swap employee on a planned work.
     */
    public function swapEmployee(int $workId, string $newEmpId): array
    {
        $row = $this->workRepo->findById($workId);
        if (!$row) return ['ok' => false, 'msg' => 'ไม่พบงาน'];

        $this->workRepo->updateEmployee($workId, $newEmpId);
        $newName = $this->empRepo->getFullName($newEmpId);

        return [
            'ok'  => true,
            'msg' => "เปลี่ยนพนักงานเป็น $newName เรียบร้อย",
        ];
    }
}
