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
if ($row['status'] !== 'planned') {
    echo json_encode(['ok' => false, 'msg' => 'สามารถเริ่มได้เฉพาะงานที่มีสถานะ planned เท่านั้น']);
    exit;
}

// อัปเดตสถานะงาน
$now = date('Y-m-d H:i:s');
$stmt = $conn->prepare("UPDATE work SET status = 'active', start_time = ? WHERE id = ?");
$stmt->bind_param("si", $now, $work_id);

if (!$stmt->execute()) {
    echo json_encode(['ok' => false, 'msg' => 'อัปเดตไม่สำเร็จ']);
    exit;
}

// อัปเดตสถานะพนักงาน
$upd = $conn->prepare("UPDATE employee_info SET work_status = 'ไม่ว่าง', activity_status = 'ทำงาน' WHERE emp_id = ?");
$upd->bind_param("s", $row['emp_id']);
$upd->execute();

// สร้าง Notification
$notifTitle = "เริ่มงาน - " . $row['full_name'];
$notifMsg   = "พนักงาน " . $row['full_name'] . " (" . $row['emp_id'] . ") เริ่มงานที่ สาขา " . $row['place_name'];
$nStmt = $conn->prepare("
    INSERT INTO notifications (emp_id, work_id, type, title, message, is_read, created_at)
    VALUES (?, ?, 'started', ?, ?, 0, NOW())
");
$nStmt->bind_param("siss", $row['emp_id'], $work_id, $notifTitle, $notifMsg);
$nStmt->execute();

echo json_encode([
    'ok'       => true,
    'work_id'  => $work_id,
    'emp_name' => $row['full_name'],
    'place'    => $row['place_name'],
    'msg'      => "เริ่มงาน \"" . $row['place_name'] . "\" สำเร็จ"
]);
