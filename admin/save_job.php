<?php
session_start();
include '../auth_guard.php';
requireRole(['admin','super_admin']);
include '../connect.php';

$job_name   = $_POST['job_name'] ?? '';
$emp_id     = $_POST['emp_id'] ?? '';
$lat        = $_POST['latitude'] ?? '';
$lng        = $_POST['longitude'] ?? '';

if (empty($job_name) || empty($emp_id)) {
    die('ข้อมูลไม่ครบ');
}

// หาหรือสร้าง map record
$map_id = 0;
if ($lat !== '' && $lng !== '') {
    // ตรวจสอบว่ามี map ที่ place_name ตรงกันหรือไม่
    $chk = $conn->prepare("SELECT id FROM map WHERE place_name = ?");
    $chk->bind_param("s", $job_name);
    $chk->execute();
    $existing = $chk->get_result()->fetch_assoc();

    if ($existing) {
        $map_id = $existing['id'];
    } else {
        $google_link = "https://www.google.com/maps?q=$lat,$lng";
        $ins = $conn->prepare("INSERT INTO map (place_name, lat, lng, google_map_link) VALUES (?, ?, ?, ?)");
        $ins->bind_param("ssss", $job_name, $lat, $lng, $google_link);
        $ins->execute();
        $map_id = $conn->insert_id;
    }
}

// สร้างงานใน work table
$start_time = date('Y-m-d H:i:s');
$status = 'planned';

$stmt = $conn->prepare("
    INSERT INTO work (emp_id, map_id, place_name, job_detail, start_time, status)
    VALUES (?, ?, ?, ?, ?, ?)
");
$stmt->bind_param("sissss", $emp_id, $map_id, $job_name, $job_name, $start_time, $status);
$stmt->execute();

$work_id = $conn->insert_id;

// สร้าง Notification
$notifTitle = 'มอบหมายงานใหม่';
$notifMsg   = "ได้รับงานที่ $job_name";
$notifType  = 'assigned';

$n = $conn->prepare("
    INSERT INTO notifications (emp_id, work_id, type, title, message, is_read, created_at)
    VALUES (?, ?, ?, ?, ?, 0, NOW())
");
$n->bind_param("sisss", $emp_id, $work_id, $notifType, $notifTitle, $notifMsg);
$n->execute();

header("Location: dashboard.php");
exit;
