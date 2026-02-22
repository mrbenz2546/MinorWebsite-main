<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../connect.php';

// รับค่าจากฟอร์ม
$map_id      = (int)($_POST['map_id'] ?? 0);
$job_detail  = $_POST['job_detail']  ?? '';
$start_time  = $_POST['start_time']  ?? '';
$emp_id      = $_POST['emp_id']      ?? '';
$work_status = $_POST['work_status'] ?? 'planned';
$priority    = $_POST['priority']    ?? 'normal';
$category    = $_POST['category']    ?? '';
$note        = $_POST['note']        ?? '';

if ($map_id === 0 || $start_time === '' || $emp_id === '') {
    die('ข้อมูลไม่ครบ');
}

// ดึง place_name จาก map
$mapRow = $conn->query("SELECT place_name FROM map WHERE id = $map_id")->fetch_assoc();
$placeName = $mapRow['place_name'] ?? '';

// ดึงชื่อพนักงาน
$empRow = $conn->prepare("SELECT full_name FROM employee_info WHERE emp_id = ?");
$empRow->bind_param("s", $emp_id);
$empRow->execute();
$empFullName = $empRow->get_result()->fetch_assoc()['full_name'] ?? $emp_id;

// STEP 1 : บันทึกงาน (work table: emp_id, map_id, place_name, job_detail, priority, category, note, start_time, status)
$stmt = $conn->prepare("
    INSERT INTO work (emp_id, map_id, place_name, job_detail, priority, category, note, start_time, status)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
");
$stmt->bind_param("sisssssss", $emp_id, $map_id, $placeName, $job_detail, $priority, $category, $note, $start_time, $work_status);
$stmt->execute();

$work_id = $conn->insert_id;

// STEP 2 : บันทึกอุปกรณ์ (work_devices: work_id, action, device_type, qty, device_name, note)
$devices = $_POST['devices'] ?? [];
if (!empty($devices)) {
    $dStmt = $conn->prepare("
        INSERT INTO work_devices (work_id, action, device_type, qty, device_name, note)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    foreach ($devices as $dev) {
        $action      = strtolower($dev['action'] ?? 'spare');
        $device_type = $dev['device_type'] ?? '';
        $qty         = (int)($dev['qty'] ?? 1);
        $device_name = $dev['device_name'] ?? '';
        $note        = $dev['note'] ?? '';

        if ($device_type === '') continue;

        $dStmt->bind_param("ississ", $work_id, $action, $device_type, $qty, $device_name, $note);
        $dStmt->execute();
    }
}

// STEP 3 : สร้าง Notification (type: assigned)
$notifTitle = "มอบหมายงานใหม่ - $empFullName";
$notifMsg   = "พนักงาน $empFullName ($emp_id) ได้รับงานที่ สาขา $placeName | รายละเอียด: $job_detail";
$notifType  = 'assigned';

$nStmt = $conn->prepare("
    INSERT INTO notifications (emp_id, work_id, type, title, message, is_read, created_at)
    VALUES (?, ?, ?, ?, ?, 0, NOW())
");
$nStmt->bind_param("sisss", $emp_id, $work_id, $notifType, $notifTitle, $notifMsg);
$nStmt->execute();

// ถ้าเริ่มทันที สร้าง notification เริ่มงาน + แจ้งเตือนใน started
if ($work_status === 'active') {
    // สร้าง notification started
    $startTitle = "เริ่มงาน - $empFullName";
    $startMsg   = "พนักงาน $empFullName ($emp_id) เริ่มงานที่ สาขา $placeName";
    $startType  = 'started';
    $nStmt2 = $conn->prepare("
        INSERT INTO notifications (emp_id, work_id, type, title, message, is_read, created_at)
        VALUES (?, ?, ?, ?, ?, 0, NOW())
    ");
    $nStmt2->bind_param("sisss", $emp_id, $work_id, $startType, $startTitle, $startMsg);
    $nStmt2->execute();

    // อัปเดตสถานะพนักงาน
    $upd = $conn->prepare("UPDATE employee_info SET work_status = 'ไม่ว่าง', activity_status = 'ทำงาน' WHERE emp_id = ?");
    $upd->bind_param("s", $emp_id);
    $upd->execute();
}

header("Location: ../planning.php");
exit;
