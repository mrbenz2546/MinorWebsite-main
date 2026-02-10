<?php
session_start();
require_once 'auth_guard.php';
requireRole(['admin','super_admin']);
require_once 'connect.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $emp_id = $_POST['emp_id'] ?? '';
    $full_name = $_POST['full_name'] ?? '';
    $line_id = $_POST['line_id'] ?? '';
    $phone_number = $_POST['phone_number'] ?? '';

    if (empty($emp_id)) {
        die('ข้อมูลไม่ครบ');
    }

    $stmt = $conn->prepare("UPDATE employee_info SET full_name = ?, line_id = ?, phone_number = ? WHERE emp_id = ?");
    $stmt->bind_param("ssss", $full_name, $line_id, $phone_number, $emp_id);

    if ($stmt->execute()) {
        echo "<script>alert('แก้ไขข้อมูลสำเร็จ!'); window.location='index.php';</script>";
    } else {
        echo "Error updating record: " . $conn->error;
    }
}
?>
