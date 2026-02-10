<?php
session_start();
require_once 'auth_guard.php';
requireRole(['admin','super_admin']);
require_once 'connect.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $emp_id = $_POST['emp_id'] ?? '';
    $activity = $_POST['activity_status'] ?? '';
    $work = $_POST['work_status'] ?? null;

    if (empty($emp_id) || empty($activity)) {
        die('ข้อมูลไม่ครบ');
    }

    if ($activity == 'หยุด' || $activity == 'ลา') {
        $stmt = $conn->prepare("UPDATE employee_info SET activity_status = ?, work_status = 'ว่าง' WHERE emp_id = ?");
        $stmt->bind_param("ss", $activity, $emp_id);
    } else {
        $work = $work ?? 'ว่าง';
        $stmt = $conn->prepare("UPDATE employee_info SET activity_status = ?, work_status = ? WHERE emp_id = ?");
        $stmt->bind_param("sss", $activity, $work, $emp_id);
    }

    if ($stmt->execute()) {
        header("Location: index.php");
        exit;
    } else {
        echo "Error: " . $conn->error;
    }
}
?>
