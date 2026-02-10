<?php
// ไฟล์ fix + debug ชั่วคราว - ลบทิ้งหลังเช็คเสร็จ
require_once 'connect.php';
$today = date('Y-m-d');
echo "<h2>FIX & DEBUG</h2>";
echo "<p>วันนี้ = <b>$today</b></p>";

// ===== AUTO FIX 1: เพิ่ม UNIQUE KEY (ถ้ายังไม่มี) =====
$r3 = $conn->query("SHOW INDEX FROM employee_schedule WHERE Key_name = 'unique_emp_date'");
if (!$r3 || $r3->num_rows === 0) {
    // ลบแถวซ้ำก่อน
    $conn->query("DELETE e1 FROM employee_schedule e1 INNER JOIN employee_schedule e2 WHERE e1.id < e2.id AND e1.emp_id = e2.emp_id AND e1.work_date = e2.work_date");
    // เพิ่ม UNIQUE KEY
    if ($conn->query("ALTER TABLE employee_schedule ADD UNIQUE KEY `unique_emp_date` (`emp_id`, `work_date`)")) {
        echo "<p style='color:green; font-size:18px'>✅ เพิ่ม UNIQUE KEY สำเร็จ!</p>";
    } else {
        echo "<p style='color:red'>❌ เพิ่ม UNIQUE KEY ไม่ได้: " . $conn->error . "</p>";
    }
} else {
    echo "<p style='color:green'>✅ มี UNIQUE KEY อยู่แล้ว</p>";
}

// ===== AUTO FIX 2: เพิ่มข้อมูลทดสอบวันนี้ (EMP001=H, EMP002=V) =====
$conn->query("INSERT INTO employee_schedule (emp_id, work_date, shift_code, status_to_update) VALUES ('EMP001', '$today', 'H', 'หยุด') ON DUPLICATE KEY UPDATE shift_code='H', status_to_update='หยุด'");
$conn->query("INSERT INTO employee_schedule (emp_id, work_date, shift_code, status_to_update) VALUES ('EMP002', '$today', 'V', 'ลา') ON DUPLICATE KEY UPDATE shift_code='V', status_to_update='ลา'");
echo "<p style='color:green; font-size:18px'>✅ เพิ่ม EMP001=H (หยุด), EMP002=V (ลา) สำหรับวันนี้แล้ว</p>";

// ===== AUTO FIX 3: อัปเดต activity_status ใน employee_info =====
$conn->query("UPDATE employee_info SET activity_status = 'หยุด' WHERE emp_id = 'EMP001'");
$conn->query("UPDATE employee_info SET activity_status = 'ลา' WHERE emp_id = 'EMP002'");
echo "<p style='color:green; font-size:18px'>✅ อัปเดต activity_status: EMP001=หยุด, EMP002=ลา</p>";

echo "<hr>";

// ===== แสดงผลเช็ค =====
echo "<h3>ผลลัพธ์หลัง FIX:</h3>";

echo "<h4>1) employee_schedule วันนี้:</h4>";
$r1 = $conn->query("SELECT * FROM employee_schedule WHERE work_date = '$today'");
if (!$r1 || $r1->num_rows === 0) {
    echo "<p style='color:red'>ยังไม่มีข้อมูล!</p>";
} else {
    echo "<table border='1' cellpadding='5'><tr><th>id</th><th>emp_id</th><th>work_date</th><th>shift_code</th><th>status_to_update</th></tr>";
    while ($row = $r1->fetch_assoc()) {
        $bg = in_array($row['shift_code'], ['H','V','P']) ? 'background:#ffcccc' : '';
        echo "<tr style='$bg'><td>{$row['id']}</td><td>{$row['emp_id']}</td><td>{$row['work_date']}</td><td>{$row['shift_code']}</td><td>{$row['status_to_update']}</td></tr>";
    }
    echo "</table>";
}

echo "<h4>2) employee_info:</h4>";
$r2 = $conn->query("SELECT emp_id, full_name, activity_status FROM employee_info ORDER BY emp_id");
if ($r2) {
    echo "<table border='1' cellpadding='5'><tr><th>emp_id</th><th>full_name</th><th>activity_status</th></tr>";
    while ($row = $r2->fetch_assoc()) {
        $bg = in_array($row['activity_status'], ['หยุด','ลา']) ? 'background:#ffcccc' : '';
        echo "<tr style='$bg'><td>{$row['emp_id']}</td><td>{$row['full_name']}</td><td>{$row['activity_status']}</td></tr>";
    }
    echo "</table>";
}

echo "<hr>";
echo "<h3><a href='index.php'>👉 กลับไปหน้า index.php เพื่อดูผล</a></h3>";
?>
