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

    // จัดการรูปภาพ
    if (isset($_FILES['profile_img']) && $_FILES['profile_img']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['profile_img']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png'];
        if (in_array($ext, $allowed)) {
            $img_name = $emp_id . '.' . $ext;
            move_uploaded_file($_FILES['profile_img']['tmp_name'], './uploads/' . $img_name);

            $stmt = $conn->prepare("UPDATE employee_info SET full_name=?, line_id=?, phone_number=?, profile_img=? WHERE emp_id=?");
            $stmt->bind_param("sssss", $full_name, $line_id, $phone_number, $img_name, $emp_id);
        } else {
            $stmt = $conn->prepare("UPDATE employee_info SET full_name=?, line_id=?, phone_number=? WHERE emp_id=?");
            $stmt->bind_param("ssss", $full_name, $line_id, $phone_number, $emp_id);
        }
    } else {
        $stmt = $conn->prepare("UPDATE employee_info SET full_name=?, line_id=?, phone_number=? WHERE emp_id=?");
        $stmt->bind_param("ssss", $full_name, $line_id, $phone_number, $emp_id);
    }

    if ($stmt->execute()) {
        echo "<script>alert('แก้ไขข้อมูลสำเร็จ!'); window.location='index.php';</script>";
    } else {
        echo "Error updating record: " . $conn->error;
    }
}
?>
