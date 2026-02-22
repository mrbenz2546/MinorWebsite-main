<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../connect.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'msg' => 'Invalid method']);
    exit;
}

$work_id = (int)($_POST['work_id'] ?? 0);
if ($work_id <= 0) {
    echo json_encode(['ok' => false, 'msg' => 'ไม่พบรหัสงาน']);
    exit;
}

// ตรวจสอบงาน
$chk = $conn->prepare("SELECT w.*, ei.full_name FROM work w JOIN employee_info ei ON w.emp_id = ei.emp_id WHERE w.id = ?");
$chk->bind_param("i", $work_id);
$chk->execute();
$row = $chk->get_result()->fetch_assoc();

if (!$row) {
    echo json_encode(['ok' => false, 'msg' => 'ไม่พบงานนี้']);
    exit;
}
if ($row['status'] === 'active') {
    echo json_encode(['ok' => false, 'msg' => 'ไม่สามารถลบงานที่กำลังดำเนินการได้ กรุณาปิดงานก่อน']);
    exit;
}

// ลบ work_devices
$delDev = $conn->prepare("DELETE FROM work_devices WHERE work_id = ?");
$delDev->bind_param("i", $work_id);
$delDev->execute();

// ลบ work
$del = $conn->prepare("DELETE FROM work WHERE id = ?");
$del->bind_param("i", $work_id);
$del->execute();

echo json_encode([
    'ok'       => true,
    'work_id'  => $work_id,
    'place'    => $row['place_name'],
    'msg'      => "ลบงาน \"" . $row['place_name'] . "\" เรียบร้อย"
]);
