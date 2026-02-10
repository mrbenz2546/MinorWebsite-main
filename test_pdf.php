<?php
session_start();
require_once 'auth_guard.php';
requireRole(['admin','super_admin']);
require_once 'connect.php';

$result = $conn->query("SELECT * FROM history ORDER BY end_time DESC LIMIT 10");
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>ทดสอบ PDF</title>
    <style>
        body { font-family: sans-serif; margin: 20px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #333; padding: 8px; text-align: left; }
        th { background: #333; color: #fff; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <h2>ทดสอบ PDF - ประวัติงานล่าสุด 10 รายการ</h2>
    <button class="no-print" onclick="window.print()">พิมพ์ / บันทึก PDF</button>
    <hr>
    <table>
        <tr><th>#</th><th>สถานที่</th><th>พนักงาน</th><th>รายละเอียด</th><th>เริ่ม</th><th>สิ้นสุด</th></tr>
        <?php $i=1; while($row=$result->fetch_assoc()): ?>
        <tr>
            <td><?= $i++ ?></td>
            <td><?= htmlspecialchars($row['place_name']) ?></td>
            <td><?= htmlspecialchars($row['full_name'] ?? '-') ?></td>
            <td><?= htmlspecialchars($row['job_detail'] ?? '-') ?></td>
            <td><?= $row['start_time'] ?></td>
            <td><?= $row['end_time'] ?></td>
        </tr>
        <?php endwhile; ?>
    </table>
</body>
</html>
