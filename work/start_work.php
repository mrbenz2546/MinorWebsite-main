<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin','employee']);
require_once __DIR__ . '/../connect.php';

$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
       || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
       || !empty($_FILES['checkin_photo']);

$work_id = $_POST['work_id'] ?? '';

if ($isAjax) {
    header('Content-Type: application/json; charset=utf-8');
}

if (empty($work_id)) {
    if ($isAjax) { echo json_encode(['ok' => false, 'msg' => 'ไม่พบรหัสงาน']); exit; }
    die('ไม่พบรหัสงาน');
}

// STEP 0 : อัปโหลดรูปเช็คอิน (ถ้ามี)
$photoFileName = null;
if (!empty($_FILES['checkin_photo']) && $_FILES['checkin_photo']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = __DIR__ . '/../uploads/checkin/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

    // Validate file type
    $allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/heic', 'image/heif'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($_FILES['checkin_photo']['tmp_name']);

    if (!in_array($mimeType, $allowedTypes)) {
        if ($isAjax) { echo json_encode(['ok' => false, 'msg' => 'รองรับเฉพาะไฟล์รูปภาพ (jpg, png, webp)']); exit; }
        die('ไฟล์ไม่ถูกต้อง');
    }

    // Validate file size (max 10MB)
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
if ($photoFileName) {
    $stmt = $conn->prepare("UPDATE work SET status = 'active', start_time = NOW(), checkin_photo = ? WHERE id = ? AND status = 'planned'");
    $stmt->bind_param("si", $photoFileName, $work_id);
} else {
    $stmt = $conn->prepare("UPDATE work SET status = 'active', start_time = NOW() WHERE id = ? AND status = 'planned'");
    $stmt->bind_param("i", $work_id);
}
$stmt->execute();

if ($stmt->affected_rows > 0) {
    // ดึงข้อมูลงาน
    $q = $conn->prepare("SELECT emp_id, place_name FROM work WHERE id = ?");
    $q->bind_param("i", $work_id);
    $q->execute();
    $data = $q->get_result()->fetch_assoc();

    if ($data) {
        // STEP 2 : อัปเดตสถานะพนักงาน ว่าง → ไม่ว่าง
        $upd = $conn->prepare("UPDATE employee_info SET work_status = 'ไม่ว่าง', activity_status = 'ทำงาน' WHERE emp_id = ?");
        $upd->bind_param("s", $data['emp_id']);
        $upd->execute();

        // STEP 3 : สร้าง Notification (type: started)
        $notifType  = 'started';
        $notifTitle = 'เช็คอิน - เริ่มงาน';
        $notifMsg   = "พนักงาน (" . $data['emp_id'] . ") เช็คอินเริ่มงานที่ สาขา " . $data['place_name'];

        $n = $conn->prepare("
            INSERT INTO notifications (emp_id, work_id, type, title, message, is_read, created_at)
            VALUES (?, ?, ?, ?, ?, 0, NOW())
        ");
        $n->bind_param("sisss", $data['emp_id'], $work_id, $notifType, $notifTitle, $notifMsg);
        $n->execute();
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
