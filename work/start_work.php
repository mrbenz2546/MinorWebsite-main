<?php
ob_start(); // บัฟเฟอร์ output เพื่อป้องกัน warning/notice ก่อน JSON
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin','employee']);
require_once __DIR__ . '/../connect.php';
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../repositories/WorkRepository.php';
require_once __DIR__ . '/../repositories/EmployeeRepository.php';
require_once __DIR__ . '/../repositories/NotificationRepository.php';

$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
       || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
       || !empty($_FILES['checkin_photo']);

verifyCsrf();
$work_id = (int)($_POST['work_id'] ?? 0);

if ($isAjax) {
    ob_clean(); // ล้าง warning ออกก่อนส่ง JSON
    header('Content-Type: application/json; charset=utf-8');
}

if ($work_id <= 0) {
    if ($isAjax) { echo json_encode(['ok' => false, 'msg' => 'ไม่พบรหัสงาน']); exit; }
    die('ไม่พบรหัสงาน');
}

// STEP 0 : อัปโหลดรูปเช็คอิน (ถ้ามี)
$photoFileName = null;
if (!empty($_FILES['checkin_photo']) && $_FILES['checkin_photo']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = __DIR__ . '/../uploads/checkin/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

    $allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/heic', 'image/heif'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($_FILES['checkin_photo']['tmp_name']);

    if (!in_array($mimeType, $allowedTypes)) {
        if ($isAjax) { echo json_encode(['ok' => false, 'msg' => 'รองรับเฉพาะไฟล์รูปภาพ (jpg, png, webp)']); exit; }
        die('ไฟล์ไม่ถูกต้อง');
    }

    if ($_FILES['checkin_photo']['size'] > 10 * 1024 * 1024) {
        if ($isAjax) { echo json_encode(['ok' => false, 'msg' => 'ไฟล์ใหญ่เกิน 10MB']); exit; }
        die('ไฟล์ใหญ่เกินไป');
    }

    $ext = match($mimeType) {
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        default      => 'jpg',
    };
    $photoFileName = 'checkin_' . $work_id . '_' . date('YmdHis') . '.' . $ext;

    if (!move_uploaded_file($_FILES['checkin_photo']['tmp_name'], $uploadDir . $photoFileName)) {
        if ($isAjax) { echo json_encode(['ok' => false, 'msg' => 'อัปโหลดรูปไม่สำเร็จ']); exit; }
        die('อัปโหลดรูปไม่สำเร็จ');
    }
}

// STEP 1 : เปลี่ยนสถานะ planned → active + บันทึกเวลาเช็คอินจริง + รูป
$db = Database::getInstance();
if ($photoFileName) {
    $affected = $db->execute(
        "UPDATE work SET status = 'active', start_time = NOW(), checkin_photo = ? WHERE id = ? AND status = 'planned'",
        "si", [$photoFileName, $work_id]
    );
} else {
    $affected = $db->execute(
        "UPDATE work SET status = 'active', start_time = NOW() WHERE id = ? AND status = 'planned'",
        "i", [$work_id]
    );
}

if ($affected > 0) {
    $workRepo  = new WorkRepository();
    $empRepo   = new EmployeeRepository();
    $notifRepo = new NotificationRepository();

    $data = $db->fetchOne("SELECT emp_id, place_name FROM work WHERE id = ?", "i", [$work_id]);

    if ($data) {
        // STEP 2 : อัปเดตสถานะพนักงาน
        $empRepo->setWorking($data['emp_id']);

        // STEP 3 : สร้าง Notification
        $notifRepo->create([
            'emp_id'  => $data['emp_id'],
            'work_id' => $work_id,
            'type'    => 'started',
            'title'   => 'เช็คอิน - เริ่มงาน',
            'message' => "พนักงาน (" . $data['emp_id'] . ") เช็คอินเริ่มงานที่ สาขา " . $data['place_name'],
        ]);
    }

    if ($isAjax) {
        echo json_encode(['ok' => true, 'msg' => 'เช็คอินสำเร็จ - ' . ($data['place_name'] ?? '')]);
        exit;
    }
} else {
    if ($isAjax) {
        echo json_encode(['ok' => false, 'msg' => 'ไม่สามารถเริ่มงานได้ (อาจเริ่มไปแล้ว)']);
        exit;
    }
}

// Redirect ตาม role (สำหรับ non-AJAX / admin)
$role = $_SESSION['role'] ?? '';
if ($role === 'employee') {
    header("Location: ../employee_index.php");
} else {
    header("Location: ../index.php");
}
exit;
