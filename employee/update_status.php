<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../connect.php';
require_once __DIR__ . '/../repositories/EmployeeRepository.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    verifyCsrf();
    $emp_id = $_POST['emp_id'] ?? '';
    $activity = $_POST['activity_status'] ?? '';
    $work = $_POST['work_status'] ?? null;

    if (empty($emp_id) || empty($activity)) {
        die('ข้อมูลไม่ครบ');
    }

    $empRepo = new EmployeeRepository();

    if ($activity == 'หยุด' || $activity == 'ลา') {
        $empRepo->updateActivityStatus($emp_id, $activity);
        $empRepo->updateWorkStatus($emp_id, 'ว่าง');
    } else {
        $work = $work ?? 'ว่าง';
        $empRepo->updateActivityStatus($emp_id, $activity);
        $empRepo->updateWorkStatus($emp_id, $work);
    }

    flashRedirect('อัปเดตสถานะเรียบร้อย', '../index.php');
}
