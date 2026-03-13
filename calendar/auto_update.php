<?php
require_once __DIR__ . '/../repositories/ScheduleRepository.php';
require_once __DIR__ . '/../repositories/EmployeeRepository.php';

$_autoToday = date('Y-m-d');

$schedRepo = new ScheduleRepository();
$empRepo   = new EmployeeRepository();

// ดึงแผนงานของวันนี้ทั้งหมด แล้วอัปเดต activity_status ให้ตรง
$todaySchedules = $schedRepo->getTodaySchedules($_autoToday);

foreach ($todaySchedules as $r) {
    $empRepo->updateActivityStatus($r['emp_id'], $r['status_to_update']);
}
?>
