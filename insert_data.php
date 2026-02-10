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
    $work_status = $_POST['work_status'] ?? 'ว่าง';
    $activity_status = $_POST['activity_status'] ?? 'ทำงาน';

    if (empty($emp_id) || empty($full_name)) {
        die('ข้อมูลไม่ครบ');
    }

    // ตรวจสอบว่ามีรหัสพนักงานนี้ในระบบหรือยัง
    $chk = $conn->prepare("SELECT emp_id FROM employee_info WHERE emp_id = ?");
    $chk->bind_param("s", $emp_id);
    $chk->execute();
    if ($chk->get_result()->num_rows > 0) {
        echo "<script>alert('ผิดพลาด: รหัสพนักงาน $emp_id มีอยู่ในระบบแล้ว!'); window.history.back();</script>";
        exit();
    }

    // จัดการรูปภาพ
    $img_name = "default.png";
    if (isset($_FILES['profile_img']) && $_FILES['profile_img']['error'] == 0) {
        $extension = pathinfo($_FILES['profile_img']['name'], PATHINFO_EXTENSION);
        $img_name = $emp_id . "." . $extension;
        $folder = "./uploads/" . $img_name;
        move_uploaded_file($_FILES['profile_img']['tmp_name'], $folder);
    }

    $stmt = $conn->prepare("
        INSERT INTO employee_info (emp_id, full_name, line_id, phone_number, profile_img, work_status, activity_status)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param("sssssss", $emp_id, $full_name, $line_id, $phone_number, $img_name, $work_status, $activity_status);

    if ($stmt->execute()) {
        echo "<script>alert('บันทึกข้อมูลเรียบร้อยแล้ว!'); window.location='index.php';</script>";
    } else {
        echo "Error: " . $conn->error;
    }
}
?>
