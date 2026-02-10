<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../connect.php';

$search = $_GET['search'] ?? '';
$where = '';
if ($search !== '') {
    $s = $conn->real_escape_string($search);
    $where = "WHERE place_name LIKE '%$s%' OR full_name LIKE '%$s%'";
}

$result = $conn->query("SELECT * FROM history $where ORDER BY end_time DESC");

header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=history_" . date('Ymd_His') . ".xls");

echo '<table border="1">';
echo '<tr><th>ลำดับ</th><th>รหัส</th><th>พนักงาน</th><th>สถานที่</th><th>รายละเอียด</th><th>เริ่ม</th><th>สิ้นสุด</th></tr>';

$i = 1;
while ($row = $result->fetch_assoc()) {
    echo '<tr>';
    echo '<td>' . $i++ . '</td>';
    echo '<td>' . htmlspecialchars($row['emp_id'] ?? '') . '</td>';
    echo '<td>' . htmlspecialchars($row['full_name'] ?? '') . '</td>';
    echo '<td>' . htmlspecialchars($row['place_name']) . '</td>';
    echo '<td>' . htmlspecialchars($row['job_detail'] ?? '-') . '</td>';
    echo '<td>' . $row['start_time'] . '</td>';
    echo '<td>' . $row['end_time'] . '</td>';
    echo '</tr>';
}
echo '</table>';
