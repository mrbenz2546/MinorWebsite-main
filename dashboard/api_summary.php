<?php
header('Content-Type: application/json; charset=utf-8');
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../connect.php';

$workActive = $conn->query("SELECT COUNT(*) AS total FROM work WHERE status='active'")->fetch_assoc()['total'];
$workToday  = $conn->query("SELECT COUNT(*) AS total FROM history WHERE DATE(start_time) = CURDATE()")->fetch_assoc()['total'];
$empFree    = $conn->query("SELECT COUNT(*) AS total FROM employee_info WHERE work_status = 'ว่าง'")->fetch_assoc()['total'];
$empBusy    = $conn->query("SELECT COUNT(*) AS total FROM employee_info WHERE work_status = 'ไม่ว่าง'")->fetch_assoc()['total'];

echo json_encode([
    'work_active' => (int)$workActive,
    'work_today'  => (int)$workToday,
    'emp_free'    => (int)$empFree,
    'emp_busy'    => (int)$empBusy
], JSON_UNESCAPED_UNICODE);
