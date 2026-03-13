<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin','employee']);
require_once __DIR__ . '/../connect.php';
require_once __DIR__ . '/../repositories/WorkRepository.php';
require_once __DIR__ . '/../repositories/HistoryRepository.php';
require_once __DIR__ . '/../repositories/EmployeeRepository.php';
require_once __DIR__ . '/../repositories/NotificationRepository.php';

verifyCsrf();
$work_id  = (int)($_POST['work_id'] ?? 0);
$end_time = $_POST['end_time'] ?? date('Y-m-d H:i:s');
$solution = $_POST['solution'] ?? '';
if ($solution === 'อื่นๆ' && !empty($_POST['solution_other'])) {
    $solution = $_POST['solution_other'];
}

if ($work_id <= 0) {
    die('ไม่พบรหัสงาน');
}

$workRepo  = new WorkRepository();
$histRepo  = new HistoryRepository();
$empRepo   = new EmployeeRepository();
$notifRepo = new NotificationRepository();

// STEP 1 : ดึงข้อมูลงาน
$data = $workRepo->findById($work_id);
if (!$data) {
    die('ไม่พบงานนี้');
}

$mapId = $data['map_id'] ? (int)$data['map_id'] : null;

// STEP 2 : ย้ายข้อมูลไป history
$historyId = $histRepo->create([
    'emp_id'        => $data['emp_id'],
    'full_name'     => $data['full_name'],
    'place_name'    => $data['place_name'],
    'job_detail'    => $data['job_detail'] ?? '',
    'note'          => $data['note'] ?? '',
    'priority'      => $data['priority'],
    'category'      => $data['category'],
    'solution'      => $solution,
    'start_time'    => $data['start_time'],
    'end_time'      => $end_time,
    'map_id'        => $mapId,
    'checkin_photo'  => $data['checkin_photo'] ?? null,
]);

// STEP 2.5 : Copy work_devices → history_devices
$devices = $workRepo->getDevicesByWorkId($work_id);
foreach ($devices as $d) {
    $histRepo->addDevice($historyId, $d);
}

// STEP 2.6 : บันทึกรูปถ่ายงาน (stamp + work photos)
$uploadDir = __DIR__ . '/../uploads/work_reports/';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
$allowed = ['jpg', 'jpeg', 'png'];

// stamp photos
if (isset($_FILES['stamp_photos']) && !empty($_FILES['stamp_photos']['name'][0])) {
    $fileCount = count($_FILES['stamp_photos']['name']);
    for ($i = 0; $i < $fileCount; $i++) {
        if ($_FILES['stamp_photos']['error'][$i] !== UPLOAD_ERR_OK) continue;
        $ext = strtolower(pathinfo($_FILES['stamp_photos']['name'][$i], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed)) continue;
        $filename = 'stamp_' . $historyId . '_' . time() . '_' . $i . '.' . $ext;
        if (move_uploaded_file($_FILES['stamp_photos']['tmp_name'][$i], $uploadDir . $filename)) {
            $histRepo->addPhoto($historyId, 'stamp', $filename);
        }
    }
}

// work photos
if (isset($_FILES['work_photos']) && !empty($_FILES['work_photos']['name'][0])) {
    $fileCount = count($_FILES['work_photos']['name']);
    for ($i = 0; $i < $fileCount; $i++) {
        if ($_FILES['work_photos']['error'][$i] !== UPLOAD_ERR_OK) continue;
        $ext = strtolower(pathinfo($_FILES['work_photos']['name'][$i], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed)) continue;
        $filename = 'work_' . $historyId . '_' . time() . '_' . $i . '.' . $ext;
        if (move_uploaded_file($_FILES['work_photos']['tmp_name'][$i], $uploadDir . $filename)) {
            $histRepo->addPhoto($historyId, 'work', $filename);
        }
    }
}

// STEP 3 : ลบ work
$workRepo->deleteWork($work_id);

// STEP 4 : อัปเดตสถานะพนักงาน
$empRepo->setFree($data['emp_id']);

// STEP 5 : สร้าง Notification
$solutionPreview = mb_substr($solution, 0, 80, 'UTF-8');
$notifMsg = "งาน สาขา " . $data['place_name'] . " ปิดเสร็จสิ้นแล้ว โดย " . $data['full_name'] . " (" . $data['emp_id'] . ")";
if (!empty($solutionPreview)) {
    $notifMsg .= "\nวิธีแก้ไข: " . $solutionPreview . (mb_strlen($solution, 'UTF-8') > 80 ? '...' : '');
}

$notifRepo->create([
    'emp_id'  => $data['emp_id'],
    'work_id' => $historyId,
    'type'    => 'completed',
    'title'   => 'ปิดงานเสร็จสิ้น - ' . $data['full_name'],
    'message' => $notifMsg,
]);

// Redirect ตาม role
$role = $_SESSION['role'] ?? '';
if ($role === 'employee') {
    header("Location: ../employee_index.php");
} else {
    header("Location: ../index.php");
}
exit;
