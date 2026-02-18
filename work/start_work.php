<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin','employee']);
require_once __DIR__ . '/../connect.php';

$work_id = $_POST['work_id'] ?? '';
if (empty($work_id)) {
    die('ไม่พบรหัสงาน');
}

// STEP 1 : เปลี่ยนสถานะ planned → active + บันทึกเวลาเช็คอินจริง
$stmt = $conn->prepare("UPDATE work SET status = 'active', start_time = NOW() WHERE id = ? AND status = 'planned'");
$stmt->bind_param("i", $work_id);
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
        $notifTitle = 'เช็คอิน - เริ่มงาน โดย ' . $data['full_name'];
        $notifMsg   = "พนักงาน " . $data['full_name'] . " (" . $data['emp_id'] . ") เช็คอินเริ่มงานที่ สาขา " . $data['place_name'];

        $n = $conn->prepare("
            INSERT INTO notifications (emp_id, work_id, type, title, message, is_read, created_at)
            VALUES (?, ?, ?, ?, ?, 0, NOW())
        ");
        $n->bind_param("sisss", $data['emp_id'], $work_id, $notifType, $notifTitle, $notifMsg);
        $n->execute();
    }
}

// Redirect ตาม role
$role = $_SESSION['role'] ?? '';
if ($role === 'employee') {
    header("Location: ../employee_index.php");
} else {
    header("Location: ../index.php");
}
exit;
