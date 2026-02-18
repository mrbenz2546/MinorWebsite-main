<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin','employee']);
require_once __DIR__ . '/../connect.php';

$work_id  = $_POST['work_id'] ?? '';
$end_time = $_POST['end_time'] ?? date('Y-m-d H:i:s');
$notes    = $_POST['completion_notes'] ?? '';
$solution = $_POST['solution'] ?? '';

if (empty($work_id)) {
    die('ไม่พบรหัสงาน');
}

// STEP 1 : ดึงข้อมูลงาน
$stmt = $conn->prepare("
    SELECT w.*, ei.full_name
    FROM work w
    JOIN employee_info ei ON w.emp_id = ei.emp_id
    WHERE w.id = ?
");
$stmt->bind_param("i", $work_id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

if (!$data) {
    die('ไม่พบงานนี้');
}

// รวม notes เข้ากับ job_detail ถ้ามี
$jobDetail = $data['job_detail'] ?? '';
if ($notes !== '') {
    $jobDetail = $jobDetail . "\n[สรุปงาน] " . $notes;
}

$mapId = $data['map_id'] ? (int)$data['map_id'] : null;

// STEP 2 : ย้ายข้อมูลไป history (เพิ่ม solution, map_id)
$ins = $conn->prepare("
    INSERT INTO history (emp_id, full_name, place_name, job_detail, solution, start_time, end_time, map_id)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
");
$ins->bind_param("sssssssi",
    $data['emp_id'],
    $data['full_name'],
    $data['place_name'],
    $jobDetail,
    $solution,
    $data['start_time'],
    $end_time,
    $mapId
);
$ins->execute();
$historyId = $conn->insert_id;

// STEP 2.5 : Copy work_devices → history_devices
$devStmt = $conn->prepare("SELECT * FROM work_devices WHERE work_id = ?");
$devStmt->bind_param("i", $work_id);
$devStmt->execute();
$devices = $devStmt->get_result()->fetch_all(MYSQLI_ASSOC);

if (!empty($devices)) {
    $insDevice = $conn->prepare("
        INSERT INTO history_devices (history_id, action, device_type, qty, device_name, note)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    foreach ($devices as $d) {
        $insDevice->bind_param("ississ",
            $historyId,
            $d['action'],
            $d['device_type'],
            $d['qty'],
            $d['device_name'],
            $d['note']
        );
        $insDevice->execute();
    }
}

// STEP 2.6 : บันทึกรูปถ่ายงาน
if (isset($_FILES['work_photos']) && !empty($_FILES['work_photos']['name'][0])) {
    $uploadDir = __DIR__ . '/../uploads/work_reports/';
    $allowed = ['jpg', 'jpeg', 'png'];
    $maxSize = 5 * 1024 * 1024; // 5MB
    $maxFiles = 5;

    $insPhoto = $conn->prepare("
        INSERT INTO work_photos (history_id, file_name, uploaded_at)
        VALUES (?, ?, NOW())
    ");

    $fileCount = min(count($_FILES['work_photos']['name']), $maxFiles);
    for ($i = 0; $i < $fileCount; $i++) {
        if ($_FILES['work_photos']['error'][$i] !== UPLOAD_ERR_OK) continue;
        if ($_FILES['work_photos']['size'][$i] > $maxSize) continue;

        $ext = strtolower(pathinfo($_FILES['work_photos']['name'][$i], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed)) continue;

        $filename = $historyId . '_' . time() . '_' . $i . '.' . $ext;
        if (move_uploaded_file($_FILES['work_photos']['tmp_name'][$i], $uploadDir . $filename)) {
            $insPhoto->bind_param("is", $historyId, $filename);
            $insPhoto->execute();
        }
    }
}

// STEP 3 : ลบ work_devices และ work
$delDev = $conn->prepare("DELETE FROM work_devices WHERE work_id = ?");
$delDev->bind_param("i", $work_id);
$delDev->execute();

$del = $conn->prepare("DELETE FROM work WHERE id = ?");
$del->bind_param("i", $work_id);
$del->execute();

// STEP 4 : อัปเดตสถานะพนักงาน ไม่ว่าง → ว่าง
$upd = $conn->prepare("UPDATE employee_info SET work_status = 'ว่าง' WHERE emp_id = ?");
$upd->bind_param("s", $data['emp_id']);
$upd->execute();

// STEP 5 : สร้าง Notification (type: completed) พร้อม solution
$notifType  = 'completed';
$notifTitle = 'ปิดงานเสร็จสิ้น - ' . $data['full_name'];
$solutionPreview = mb_substr($solution, 0, 80, 'UTF-8');
$notifMsg = "งาน สาขา " . $data['place_name'] . " ปิดเสร็จสิ้นแล้ว โดย " . $data['full_name'] . " (" . $data['emp_id'] . ")";
if (!empty($solutionPreview)) {
    $notifMsg .= "\nวิธีแก้ไข: " . $solutionPreview . (mb_strlen($solution, 'UTF-8') > 80 ? '...' : '');
}

$n = $conn->prepare("
    INSERT INTO notifications (emp_id, work_id, type, title, message, is_read, created_at)
    VALUES (?, ?, ?, ?, ?, 0, NOW())
");
$n->bind_param("sisss", $data['emp_id'], $historyId, $notifType, $notifTitle, $notifMsg);
$n->execute();

// Redirect ตาม role
$role = $_SESSION['role'] ?? '';
if ($role === 'employee') {
    header("Location: ../employee_index.php");
} else {
    header("Location: ../index.php");
}
exit;
