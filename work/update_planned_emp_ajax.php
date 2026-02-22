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

$work_id = (int)($_POST['work_id'] ?? 0);
$emp_id  = $_POST['emp_id'] ?? '';

if ($work_id <= 0 || $emp_id === '') {
    echo json_encode(['ok' => false, 'msg' => 'ข้อมูลไม่ครบ']);
    exit;
}

// ตรวจสอบงาน
$chk = $conn->prepare("SELECT id, emp_id, status FROM work WHERE id = ?");
$chk->bind_param("i", $work_id);
$chk->execute();
$row = $chk->get_result()->fetch_assoc();

if (!$row) {
    echo json_encode(['ok' => false, 'msg' => 'ไม่พบงานนี้']);
    exit;
}
if (!in_array($row['status'], ['planned', 'active'])) {
    echo json_encode(['ok' => false, 'msg' => 'เปลี่ยนได้เฉพาะงาน planned หรือ active เท่านั้น']);
    exit;
}

$oldEmpId = $row['emp_id'];
$status   = $row['status'];

// อัปเดตพนักงานในงาน
$stmt = $conn->prepare("UPDATE work SET emp_id = ? WHERE id = ?");
$stmt->bind_param("si", $emp_id, $work_id);

if ($stmt->execute() && $stmt->affected_rows > 0) {

    // ถ้าเป็นงาน active → ต้องสลับสถานะพนักงานด้วย
    if ($status === 'active') {
        // พนักงานเก่า → ว่าง (ถ้าไม่มีงาน active อื่นอยู่)
        $chkOld = $conn->prepare("SELECT COUNT(*) AS cnt FROM work WHERE emp_id = ? AND status = 'active'");
        $chkOld->bind_param("s", $oldEmpId);
        $chkOld->execute();
        $oldCnt = $chkOld->get_result()->fetch_assoc()['cnt'];
        if ($oldCnt == 0) {
            $updOld = $conn->prepare("UPDATE employee_info SET work_status = 'ว่าง' WHERE emp_id = ?");
            $updOld->bind_param("s", $oldEmpId);
            $updOld->execute();
        }

        // พนักงานใหม่ → ไม่ว่าง
        $updNew = $conn->prepare("UPDATE employee_info SET work_status = 'ไม่ว่าง' WHERE emp_id = ?");
        $updNew->bind_param("s", $emp_id);
        $updNew->execute();
    }

    // ดึงชื่อพนักงานใหม่
    $q = $conn->prepare("SELECT full_name FROM employee_info WHERE emp_id = ?");
    $q->bind_param("s", $emp_id);
    $q->execute();
    $emp = $q->get_result()->fetch_assoc();

    echo json_encode([
        'ok'        => true,
        'emp_id'    => $emp_id,
        'full_name' => $emp ? $emp['full_name'] : $emp_id
    ]);
} else {
    echo json_encode(['ok' => false, 'msg' => 'ไม่สามารถอัปเดตได้']);
}
