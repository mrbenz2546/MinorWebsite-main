<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../connect.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $emp_id = $_POST['emp_id'] ?? '';
    $work_date = $_POST['work_date'] ?? '';
    $shift_code = $_POST['shift_code'] ?? '';
    $job_name = $_POST['job_name'] ?? '';
    $job_location_link = $_POST['job_location_link'] ?? '';

    if (empty($emp_id) || empty($work_date) || empty($shift_code)) {
        die('ข้อมูลไม่ครบ');
    }

    // กำหนด status_to_update จาก shift_code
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
        INSERT INTO employee_schedule (emp_id, work_date, shift_code, status_to_update, job_name, job_location_link)
        VALUES (?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            shift_code = VALUES(shift_code),
            status_to_update = VALUES(status_to_update),
            job_name = VALUES(job_name),
            job_location_link = VALUES(job_location_link)
    ");
    $stmt->bind_param("ssssss", $emp_id, $work_date, $shift_code, $status, $job_name, $job_location_link);

    if ($stmt->execute()) {
        // ถ้าวันที่บันทึกเป็นวันนี้ → อัปเดต activity_status ทันที
        if ($work_date === date('Y-m-d')) {
            $stmtUpdate = $conn->prepare("UPDATE employee_info SET activity_status = ? WHERE emp_id = ?");
            $stmtUpdate->bind_param("ss", $status, $emp_id);
            $stmtUpdate->execute();
        }
        $ret_month = str_pad((int)($_POST['return_month'] ?? date('m')), 2, '0', STR_PAD_LEFT);
        $ret_year  = (int)($_POST['return_year'] ?? date('Y'));
        echo "<script>alert('บันทึกตารางงานแล้ว'); window.location='schedule_table.php?month={$ret_month}&year={$ret_year}';</script>";
    } else {
        echo "Error: " . $conn->error;
    }
}
?>
