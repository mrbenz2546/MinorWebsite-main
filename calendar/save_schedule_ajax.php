<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin', 'super_admin']);
require_once __DIR__ . '/../connect.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'msg' => 'Invalid method']);
    exit;
}

$emp_id     = $_POST['emp_id'] ?? '';
$work_date  = $_POST['work_date'] ?? '';
$shift_code = $_POST['shift_code'] ?? '';

// ถ้า shift_code ว่าง = ลบรายการออก
if (empty($emp_id) || empty($work_date)) {
    echo json_encode(['ok' => false, 'msg' => 'ข้อมูลไม่ครบ']);
    exit;
}

// ลบรายการ (เคลียร์ช่อง)
if ($shift_code === '' || $shift_code === '-') {
    $stmt = $conn->prepare("DELETE FROM employee_schedule WHERE emp_id = ? AND work_date = ?");
    $stmt->bind_param("ss", $emp_id, $work_date);
    $stmt->execute();

    // ถ้าเป็นวันนี้ → reset activity_status
    if ($work_date === date('Y-m-d')) {
        $conn->prepare("UPDATE employee_info SET activity_status = 'ทำงาน' WHERE emp_id = ?")->execute([$emp_id]);
    }

    echo json_encode(['ok' => true, 'code' => '', 'color' => '#ffffff']);
    exit;
}

// กำหนด status จาก shift_code
if ($shift_code === 'H') {
    $status = 'หยุด';
} elseif ($shift_code === 'V' || $shift_code === 'P') {
    $status = 'ลา';
} elseif (strpos($shift_code, 'OT') !== false) {
    $status = 'OT';
} else {
    $status = 'ทำงาน';
}

$stmt = $conn->prepare("
    INSERT INTO employee_schedule (emp_id, work_date, shift_code, status_to_update)
    VALUES (?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE
        shift_code = VALUES(shift_code),
        status_to_update = VALUES(status_to_update)
");
$stmt->bind_param("ssss", $emp_id, $work_date, $shift_code, $status);

if ($stmt->execute()) {
    // ถ้าเป็นวันนี้ → อัปเดต activity_status ทันที
    if ($work_date === date('Y-m-d')) {
        $stmtU = $conn->prepare("UPDATE employee_info SET activity_status = ? WHERE emp_id = ?");
        $stmtU->bind_param("ss", $status, $emp_id);
        $stmtU->execute();
    }

    // ดึงสีของ shift_code
    $qColor = $conn->prepare("SELECT color_code FROM shift_settings WHERE shift_code = ?");
    $qColor->bind_param("s", $shift_code);
    $qColor->execute();
    $colorRow = $qColor->get_result()->fetch_assoc();
    $color = $colorRow ? $colorRow['color_code'] : '#ffffff';

    echo json_encode(['ok' => true, 'code' => $shift_code, 'color' => $color]);
} else {
    echo json_encode(['ok' => false, 'msg' => $conn->error]);
}
