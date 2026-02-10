<?php
$_autoToday = $conn->real_escape_string(date('Y-m-d'));

// ดึงแผนงานของวันนี้ทั้งหมด แล้วอัปเดต activity_status ให้ตรง
$_autoResult = $conn->query("SELECT emp_id, status_to_update FROM employee_schedule WHERE work_date = '$_autoToday'");

if ($_autoResult && $_autoResult->num_rows > 0) {
    $_autoRows = [];
    while ($r = $_autoResult->fetch_assoc()) {
        $_autoRows[] = $r;
    }
    $_autoResult->free();

    // อัปเดตทีละคน
    foreach ($_autoRows as $r) {
        $_eid = $conn->real_escape_string($r['emp_id']);
        $_stu = $conn->real_escape_string($r['status_to_update']);
        $conn->query("UPDATE employee_info SET activity_status = '$_stu' WHERE emp_id = '$_eid'");
    }
}
?>
