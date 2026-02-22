<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../connect.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'msg' => 'Invalid method']);
    exit;
}

$work_id = (int)($_POST['work_id'] ?? 0);
$solution = $_POST['solution'] ?? '';

if ($work_id <= 0) {
    echo json_encode(['ok' => false, 'msg' => 'ไม่พบรหัสงาน']);
    exit;
}

// ดึงข้อมูลงาน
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
    echo json_encode(['ok' => false, 'msg' => 'ไม่พบงานนี้']);
    exit;
}
if ($data['status'] !== 'active') {
    echo json_encode(['ok' => false, 'msg' => 'สามารถปิดได้เฉพาะงานที่มีสถานะ active เท่านั้น']);
    exit;
}

$end_time = date('Y-m-d H:i:s');
$mapId = $data['map_id'] ? (int)$data['map_id'] : null;

// ย้ายข้อมูลไป history (รวม checkin_photo)
$checkinPhoto = $data['checkin_photo'] ?? null;
$ins = $conn->prepare("
    INSERT INTO history (emp_id, full_name, place_name, job_detail, priority, category, solution, start_time, end_time, map_id, checkin_photo)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
");
$ins->bind_param("sssssssssis",
    $data['emp_id'], $data['full_name'], $data['place_name'],
    $data['job_detail'], $data['priority'], $data['category'],
    $solution, $data['start_time'], $end_time, $mapId, $checkinPhoto
);
$ins->execute();
$historyId = $conn->insert_id;

// Copy work_devices → history_devices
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
            $historyId, $d['action'], $d['device_type'],
            $d['qty'], $d['device_name'], $d['note']
        );
        $insDevice->execute();
    }
}

// ลบ work_devices และ work
$delDev = $conn->prepare("DELETE FROM work_devices WHERE work_id = ?");
$delDev->bind_param("i", $work_id);
$delDev->execute();

$del = $conn->prepare("DELETE FROM work WHERE id = ?");
$del->bind_param("i", $work_id);
$del->execute();

// อัปเดตสถานะพนักงาน
$upd = $conn->prepare("UPDATE employee_info SET work_status = 'ว่าง', activity_status = 'ว่าง' WHERE emp_id = ?");
$upd->bind_param("s", $data['emp_id']);
$upd->execute();

// สร้าง Notification
$notifTitle = 'ปิดงานเสร็จสิ้น - ' . $data['full_name'];
$notifMsg = "งาน สาขา " . $data['place_name'] . " ปิดเสร็จสิ้นแล้ว โดย " . $data['full_name'];
$n = $conn->prepare("
    INSERT INTO notifications (emp_id, work_id, type, title, message, is_read, created_at)
    VALUES (?, ?, 'completed', ?, ?, 0, NOW())
");
$n->bind_param("siss", $data['emp_id'], $historyId, $notifTitle, $notifMsg);
$n->execute();

echo json_encode([
    'ok'         => true,
    'work_id'    => $work_id,
    'history_id' => $historyId,
    'emp_name'   => $data['full_name'],
    'place'      => $data['place_name'],
    'msg'        => "ปิดงาน \"" . $data['place_name'] . "\" เรียบร้อย"
]);
