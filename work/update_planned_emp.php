<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../connect.php';

$work_id = $_POST['work_id'] ?? '';
$emp_id  = $_POST['emp_id']  ?? '';

if (empty($work_id) || empty($emp_id)) {
    die('ข้อมูลไม่ครบ');
}

$stmt = $conn->prepare("UPDATE work SET emp_id = ? WHERE id = ? AND status = 'planned'");
$stmt->bind_param("si", $emp_id, $work_id);
$stmt->execute();

header("Location: ../index.php");
exit;
