<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../connect.php';

$work_id = $_POST['work_id'] ?? '';
if (empty($work_id)) {
    die('ไม่พบรหัสงาน');
}

$end_time = date('Y-m-d H:i:s');

// ดึงข้อมูลงาน (work table มี place_name ตรง)
$stmt = $conn->prepare("
    SELECT w.*, ei.full_name
    FROM work w
    JOIN employee_info ei ON w.emp_id = ei.emp_id
    WHERE w.id = ?
");
$stmt->bind_param("i", $work_id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

if (!$data) {
    die('ไม่พบงาน');
}

// ย้ายไป history (emp_id, full_name, place_name, job_detail, start_time, end_time)
$ins = $conn->prepare("
    INSERT INTO history (emp_id, full_name, place_name, job_detail, start_time, end_time)
    VALUES (?, ?, ?, ?, ?, ?)
");
$ins->bind_param("ssssss",
    $data['emp_id'],
    $data['full_name'],
    $data['place_name'],
    $data['job_detail'],
    $data['start_time'],
    $end_time
);
$ins->execute();

// ลบงานจาก work
$del = $conn->prepare("DELETE FROM work WHERE id = ?");
$del->bind_param("i", $work_id);
$del->execute();

// อัปเดตสถานะพนักงาน
$upd = $conn->prepare("UPDATE employee_info SET work_status = 'ว่าง' WHERE emp_id = ?");
$upd->bind_param("s", $data['emp_id']);
$upd->execute();

// สร้าง Notification
$notifType  = 'completed';
$notifTitle = 'ปิดงานเสร็จสิ้น';
$notifMsg   = "งาน " . $data['place_name'] . " ปิดเสร็จสิ้นแล้ว โดย " . $data['full_name'];

$n = $conn->prepare("
    INSERT INTO notifications (emp_id, work_id, type, title, message, is_read, created_at)
    VALUES (?, ?, ?, ?, ?, 0, NOW())
");
$n->bind_param("sisss", $data['emp_id'], $work_id, $notifType, $notifTitle, $notifMsg);
$n->execute();

header("Location: ../map/map_overview.php");
exit;
