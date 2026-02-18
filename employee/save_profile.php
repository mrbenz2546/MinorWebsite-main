<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireLogin();
require_once __DIR__ . '/../connect.php';

$emp_id = $_SESSION['emp_id'] ?? '';
if (!$emp_id || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../employee_index.php");
    exit;
}

$stmt = $conn->prepare("SELECT * FROM employee_info WHERE emp_id = ?");
$stmt->bind_param("s", $emp_id);
$stmt->execute();
$emp = $stmt->get_result()->fetch_assoc();

if (!$emp) {
    header("Location: ../employee_index.php");
    exit;
}

$full_name    = trim($_POST['full_name'] ?? '');
$line_id      = trim($_POST['line_id'] ?? '');
$phone_number = trim($_POST['phone_number'] ?? '');

$profile_img = $emp['profile_img'] ?? 'default.png';
if (isset($_FILES['profile_img']) && $_FILES['profile_img']['error'] === UPLOAD_ERR_OK) {
    $ext = strtolower(pathinfo($_FILES['profile_img']['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png'];
    if (in_array($ext, $allowed)) {
        $filename = $emp_id . '.' . $ext;
        move_uploaded_file($_FILES['profile_img']['tmp_name'], __DIR__ . '/../uploads/' . $filename);
        $profile_img = $filename;
    }
}

$stmt = $conn->prepare("UPDATE employee_info SET full_name=?, line_id=?, phone_number=?, profile_img=? WHERE emp_id=?");
$stmt->bind_param("sssss", $full_name, $line_id, $phone_number, $profile_img, $emp_id);
$stmt->execute();

header("Location: ../employee_index.php?saved=1");
exit;
