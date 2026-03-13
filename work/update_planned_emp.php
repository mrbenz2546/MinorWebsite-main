<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../connect.php';
require_once __DIR__ . '/../repositories/WorkRepository.php';

verifyCsrf();
$work_id = (int)($_POST['work_id'] ?? 0);
$emp_id  = $_POST['emp_id'] ?? '';

if ($work_id <= 0 || empty($emp_id)) {
    die('ข้อมูลไม่ครบ');
}

$workRepo = new WorkRepository();
$workRepo->updateEmployee($work_id, $emp_id);

header("Location: ../index.php");
exit;
