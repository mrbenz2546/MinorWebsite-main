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

    // ข้อมูลบัญชี
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role = $_POST['role'] ?? 'employee';

    if (empty($emp_id) || empty($full_name) || empty($username) || empty($email) || empty($password)) {
        echo "<script>alert('กรุณากรอกข้อมูลให้ครบถ้วน'); window.history.back();</script>";
        exit();
    }

    if ($password !== $confirm_password) {
        echo "<script>alert('รหัสผ่านไม่ตรงกัน กรุณาตรวจสอบอีกครั้ง'); window.history.back();</script>";
        exit();
    }

    // ตรวจสอบว่ามีรหัสพนักงานนี้ในระบบหรือยัง
    $chk = $conn->prepare("SELECT emp_id FROM employee_info WHERE emp_id = ?");
    $chk->bind_param("s", $emp_id);
    $chk->execute();
    if ($chk->get_result()->num_rows > 0) {
        echo "<script>alert('ผิดพลาด: รหัสพนักงาน $emp_id มีอยู่ในระบบแล้ว!'); window.history.back();</script>";
        exit();
    }

    // ตรวจสอบว่า username ซ้ำหรือไม่
    $chkUser = $conn->prepare("SELECT id FROM account WHERE username = ?");
    $chkUser->bind_param("s", $username);
    $chkUser->execute();
    if ($chkUser->get_result()->num_rows > 0) {
        echo "<script>alert('ผิดพลาด: Username \"$username\" ถูกใช้งานแล้ว!'); window.history.back();</script>";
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

    // ใช้ transaction เพื่อบันทึกทั้ง employee_info และ account พร้อมกัน
    $conn->begin_transaction();
    try {
        // INSERT employee_info
        $stmt = $conn->prepare("
            INSERT INTO employee_info (emp_id, full_name, line_id, phone_number, profile_img, work_status, activity_status)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("sssssss", $emp_id, $full_name, $line_id, $phone_number, $img_name, $work_status, $activity_status);
        $stmt->execute();

        // INSERT account
        $stmtAcc = $conn->prepare("
            INSERT INTO account (emp_id, email, username, password, role, status)
            VALUES (?, ?, ?, ?, ?, 'active')
        ");
        $stmtAcc->bind_param("sssss", $emp_id, $email, $username, $password, $role);
        $stmtAcc->execute();

        $conn->commit();
        echo "<script>alert('เพิ่มพนักงานและสร้างบัญชีเรียบร้อยแล้ว!'); window.location='index.php';</script>";
    } catch (Exception $e) {
        $conn->rollback();
        echo "<script>alert('เกิดข้อผิดพลาด: " . addslashes($e->getMessage()) . "'); window.history.back();</script>";
    }
}
?>
