<?php
session_start();
require_once 'auth_guard.php';
requireRole(['admin','super_admin']);
require_once 'connect.php';

if (isset($_GET['id'])) {
    $id = $_GET['id'];

    $stmt = $conn->prepare("DELETE FROM employee_info WHERE emp_id = ?");
    $stmt->bind_param("s", $id);

    if ($stmt->execute()) {
        echo "<script>alert('ลบข้อมูลเรียบร้อยแล้ว'); window.location='index.php';</script>";
    } else {
        echo "Error deleting record: " . $conn->error;
    }
}
?>
