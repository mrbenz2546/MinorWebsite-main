<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../connect.php';
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../repositories/MapRepository.php';
require_once __DIR__ . '/../repositories/WorkRepository.php';
require_once __DIR__ . '/../repositories/NotificationRepository.php';

verifyCsrf();
$job_name   = $_POST['job_name'] ?? '';
$emp_id     = $_POST['emp_id'] ?? '';
$lat        = $_POST['latitude'] ?? '';
$lng        = $_POST['longitude'] ?? '';

if (empty($job_name) || empty($emp_id)) {
    die('ข้อมูลไม่ครบ');
}

$db       = Database::getInstance();
$mapRepo  = new MapRepository();
$workRepo = new WorkRepository();
$notifRepo = new NotificationRepository();

// หาหรือสร้าง map record
$map_id = 0;
if ($lat !== '' && $lng !== '') {
    $existing = $db->fetchOne("SELECT id FROM map WHERE place_name = ?", "s", [$job_name]);

    if ($existing) {
        $map_id = $existing['id'];
    } else {
        $google_link = "https://www.google.com/maps?q=$lat,$lng";
        $map_id = $mapRepo->create([
            'place_name'      => $job_name,
            'lat'             => (float)$lat,
            'lng'             => (float)$lng,
            'google_map_link' => $google_link,
            'contact_name'    => '',
            'contact_phone'   => '',
        ]);
    }
}

// สร้างงานใน work table
$work_id = $workRepo->create([
    'emp_id'     => $emp_id,
    'map_id'     => $map_id,
    'place_name' => $job_name,
    'job_detail' => $job_name,
    'priority'   => 'normal',
    'category'   => '',
    'note'       => '',
    'start_time' => date('Y-m-d H:i:s'),
    'status'     => 'planned',
]);

// สร้าง Notification
$notifRepo->create([
    'emp_id'  => $emp_id,
    'work_id' => $work_id,
    'type'    => 'assigned',
    'title'   => 'มอบหมายงานใหม่',
    'message' => "ได้รับงานที่ $job_name",
]);

header("Location: dashboard.php");
exit;
