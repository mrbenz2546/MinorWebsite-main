<?php
header('Content-Type: application/json; charset=utf-8');
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../connect.php';
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../repositories/WorkRepository.php';
require_once __DIR__ . '/../repositories/EmployeeRepository.php';

$workRepo = new WorkRepository();
$empRepo  = new EmployeeRepository();
$db       = Database::getInstance();

$workActive = $workRepo->countByStatus('active');
$workToday  = (int)($db->fetchOne("SELECT COUNT(*) AS total FROM history WHERE DATE(start_time) = CURDATE()")['total'] ?? 0);
$empFree    = $empRepo->countByWorkStatus('ว่าง');
$empBusy    = $empRepo->countByWorkStatus('ไม่ว่าง');

echo json_encode([
    'work_active' => $workActive,
    'work_today'  => $workToday,
    'emp_free'    => $empFree,
    'emp_busy'    => $empBusy
], JSON_UNESCAPED_UNICODE);
