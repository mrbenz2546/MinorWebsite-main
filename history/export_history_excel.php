<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../connect.php';
require_once __DIR__ . '/../core/Database.php';

$date   = $_GET['date']   ?? '';
$search = $_GET['search'] ?? '';
$db = Database::getInstance();

// สร้าง WHERE conditions
$conditions = [];
$types  = '';
$params = [];
if ($date !== '') {
    $conditions[] = "DATE(h.end_time) = ?";
    $types  .= 's';
    $params[] = $date;
}
if ($search !== '') {
    $like = "%$search%";
    $conditions[] = "(h.place_name LIKE ? OR h.full_name LIKE ?)";
    $types  .= 'ss';
    $params[] = $like;
    $params[] = $like;
}
$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

$rows = $db->fetchAll(
    "SELECT h.id, h.emp_id, h.full_name, h.place_name, h.category, h.job_detail,
            h.note, h.solution, h.priority, h.start_time, h.end_time,
            GROUP_CONCAT(
                CONCAT(UPPER(hd.action), ': ', hd.device_type, ' x', hd.qty)
                ORDER BY hd.id SEPARATOR ' | '
            ) AS devices_text
     FROM history h
     LEFT JOIN history_devices hd ON hd.history_id = h.id
     $where
     GROUP BY h.id
     ORDER BY h.end_time DESC",
    $types, $params
);

// ส่ง header ให้ Excel รู้จัก UTF-8
header("Content-Type: application/vnd.ms-excel; charset=utf-8");
$fileDateStr = $date ?: date('Y-m-d');
header("Content-Disposition: attachment; filename=history_" . str_replace('-', '', $fileDateStr) . ".xls");
header("Cache-Control: no-cache, no-store, must-revalidate");

echo "\xEF\xBB\xBF"; // UTF-8 BOM
echo '<html xmlns:o="urn:schemas-microsoft-com:office:office"
      xmlns:x="urn:schemas-microsoft-com:office:excel"
      xmlns="http://www.w3.org/TR/REC-html40">';
echo '<head><meta charset="UTF-8">
<style>
    th { font-weight: bold; text-align: left; }
    td { vertical-align: top; }
</style></head><body>';

echo '<table border="1" cellpadding="4" cellspacing="0">';
echo '<tr>
    <th class="num-cell">#</th>
    <th>รหัสพนักงาน</th>
    <th>ชื่อพนักงาน</th>
    <th>สถานที่</th>
    <th>ประเภทงาน</th>
    <th>ความสำคัญ</th>
    <th>รายละเอียดงาน</th>
    <th>หมายเหตุจากแอดมิน</th>
    <th>วิธีแก้ไข (Solution)</th>
    <th>อุปกรณ์</th>
    <th>เวลาเริ่มงาน</th>
    <th>เวลาปิดงาน</th>
</tr>';

$priorityMap = ['critical'=>'ด่วนมาก','high'=>'ด่วน','normal'=>'ปกติ','low'=>'ต่ำ'];
$i = 1;
foreach ($rows as $row) {
    $priority = $priorityMap[$row['priority'] ?? 'normal'] ?? 'ปกติ';
    echo '<tr>';
    echo '<td>' . $i++ . '</td>';
    echo '<td>' . htmlspecialchars($row['emp_id'] ?? '') . '</td>';
    echo '<td>' . htmlspecialchars($row['full_name'] ?? '') . '</td>';
    echo '<td>' . htmlspecialchars($row['place_name']) . '</td>';
    echo '<td>' . htmlspecialchars($row['category'] ?? '-') . '</td>';
    echo '<td>' . $priority . '</td>';
    echo '<td>' . htmlspecialchars($row['job_detail'] ?? '-') . '</td>';
    echo '<td>' . htmlspecialchars($row['note'] ?? '') . '</td>';
    echo '<td>' . htmlspecialchars($row['solution'] ?? '-') . '</td>';
    echo '<td>' . htmlspecialchars($row['devices_text'] ?? '-') . '</td>';
    echo '<td>' . $row['start_time'] . '</td>';
    echo '<td>' . $row['end_time'] . '</td>';
    echo '</tr>';
}

echo '</table></body></html>';
