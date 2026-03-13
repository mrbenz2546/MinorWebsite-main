<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin', 'super_admin']);
require_once __DIR__ . '/../connect.php';
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../repositories/ScheduleRepository.php';
require_once __DIR__ . '/../repositories/EmployeeRepository.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'msg' => 'Invalid method']);
    exit;
}

verifyCsrf();

$emp_id     = $_POST['emp_id'] ?? '';
$work_date  = $_POST['work_date'] ?? '';
$shift_code = $_POST['shift_code'] ?? '';

if (empty($emp_id) || empty($work_date)) {
    echo json_encode(['ok' => false, 'msg' => 'ข้อมูลไม่ครบ']);
    exit;
}

$schedRepo = new ScheduleRepository();
$empRepo   = new EmployeeRepository();
$db = Database::getInstance();

// ลบรายการ (เคลียร์ช่อง)
if ($shift_code === '' || $shift_code === '-') {
    $schedRepo->delete($emp_id, $work_date);

    // ถ้าเป็นวันนี้ → reset activity_status
    if ($work_date === date('Y-m-d')) {
        $empRepo->updateActivityStatus($emp_id, 'ทำงาน');
    }

    echo json_encode(['ok' => true, 'code' => '', 'color' => '#ffffff']);
    exit;
}

// กำหนด status จาก shift_code
if ($shift_code === 'H') {
    $status = 'หยุด';
} elseif ($shift_code === 'V' || $shift_code === 'P') {
    $status = 'ลา';
} elseif (strpos($shift_code, 'OT') !== false) {
    $status = 'OT';
} else {
    $status = 'ทำงาน';
}

$schedRepo->save([
    'emp_id'           => $emp_id,
    'work_date'        => $work_date,
    'shift_code'       => $shift_code,
    'status_to_update' => $status,
]);

// ถ้าเป็นวันนี้ → อัปเดต activity_status ทันที
if ($work_date === date('Y-m-d')) {
    $empRepo->updateActivityStatus($emp_id, $status);
}

// ดึงสีของ shift_code
$colorRow = $db->fetchOne("SELECT color_code FROM shift_settings WHERE shift_code = ?", "s", [$shift_code]);
$color = $colorRow ? $colorRow['color_code'] : '#ffffff';

echo json_encode(['ok' => true, 'code' => $shift_code, 'color' => $color]);
