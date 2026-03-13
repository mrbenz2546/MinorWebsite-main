<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireLogin();
require_once __DIR__ . '/../connect.php';
require_once __DIR__ . '/../repositories/EmployeeRepository.php';

$emp_id = $_SESSION['emp_id'] ?? '';
if (!$emp_id || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../employee_index.php");
    exit;
}
verifyCsrf();

$empRepo = new EmployeeRepository();
$emp = $empRepo->findById($emp_id);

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

$empRepo->update($emp_id, [
    'full_name'    => $full_name,
    'line_id'      => $line_id,
    'phone_number' => $phone_number,
    'profile_img'  => $profile_img,
]);

header("Location: ../employee_index.php?saved=1");
exit;
