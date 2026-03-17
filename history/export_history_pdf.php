<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../connect.php';
require_once __DIR__ . '/../core/Database.php';

$date   = $_GET['date']   ?? '';
$search = $_GET['search'] ?? '';
$db = Database::getInstance();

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
            h.note, h.solution, h.priority, h.start_time, h.end_time
     FROM history h
     $where
     ORDER BY h.end_time DESC",
    $types, $params
);

// ดึง devices ทั้งหมดในครั้งเดียว
$allIds = array_column($rows, 'id');
$devicesByHistory = [];
if ($allIds) {
    $in = implode(',', array_map('intval', $allIds));
    $devRows = $db->fetchAll("SELECT * FROM history_devices WHERE history_id IN ($in) ORDER BY history_id, id");
    foreach ($devRows as $d) {
        $devicesByHistory[(int)$d['history_id']][] = $d;
    }
}

$filename = 'history_' . date('Ymd_His') . '.pdf';
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>ประวัติงาน</title>
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;600;700&display=swap" rel="stylesheet">
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: 'Sarabun', Arial, sans-serif; font-size: 10px; background: #fff; padding: 16px; color: #111; }
#status { text-align: center; padding: 10px; font-size: 13px; color: #555; margin-bottom: 14px; }
.report-title { font-size: 13px; font-weight: 700; margin-bottom: 3px; }
.report-sub   { font-size: 10px; color: #555; margin-bottom: 10px; }
table { width: 100%; border-collapse: collapse; font-size: 9.5px; table-layout: fixed; }
col.c-no    { width: 3%; }
col.c-id    { width: 6%; }
col.c-place { width: 9%; }
col.c-name  { width: 8%; }
col.c-cat   { width: 7%; }
col.c-detail{ width: 14%; }
col.c-note  { width: 10%; }
col.c-sol   { width: 16%; }
col.c-dev   { width: 14%; }
col.c-start { width: 7%; }
col.c-end   { width: 7%; }
thead tr { background: #444; color: #fff; }
th { padding: 5px 5px; text-align: left; font-weight: 600; }
td { padding: 4px 5px; border: 1px solid #ccc; vertical-align: top; overflow-wrap: break-word; word-break: break-word; }
</style>
</head>
<body>

<div id="status">⏳ กำลังสร้าง PDF...</div>

<div id="content">
    <div class="report-title">ประวัติการปฏิบัติงาน</div>
    <div class="report-sub">
        วันที่ <?= $date ? date('d/m/Y', strtotime($date)) : 'ทั้งหมด' ?>
        · รวม <?= count($rows) ?> รายการ
        <?= $search ? " · ค้นหา: \"" . htmlspecialchars($search) . "\"" : "" ?>
        · ออกเมื่อ <?= date('d/m/Y H:i') ?>
    </div>

    <table>
        <colgroup>
            <col class="c-no"><col class="c-id"><col class="c-place"><col class="c-name">
            <col class="c-cat"><col class="c-detail"><col class="c-note"><col class="c-sol">
            <col class="c-dev"><col class="c-start"><col class="c-end">
        </colgroup>
        <thead>
            <tr>
                <th>#</th>
                <th>รหัส</th>
                <th>สถานที่</th>
                <th>พนักงาน</th>
                <th>ประเภท</th>
                <th>รายละเอียด</th>
                <th>หมายเหตุแอดมิน</th>
                <th>วิธีแก้ไข</th>
                <th>อุปกรณ์</th>
                <th>เริ่ม</th>
                <th>สิ้นสุด</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $i => $row):
            $devs = $devicesByHistory[(int)$row['id']] ?? [];
            $devText = implode(', ', array_map(fn($d) => ucfirst($d['action']) . ': ' . $d['device_type'] . ' x' . $d['qty'], $devs));
        ?>
        <tr>
            <td><?= $i + 1 ?></td>
            <td><?= htmlspecialchars($row['emp_id'] ?? '') ?></td>
            <td><?= htmlspecialchars($row['place_name']) ?></td>
            <td><?= htmlspecialchars($row['full_name'] ?? '-') ?></td>
            <td><?= htmlspecialchars($row['category'] ?? '-') ?></td>
            <td><?= htmlspecialchars($row['job_detail'] ?? '-') ?></td>
            <td><?= htmlspecialchars($row['note'] ?? '') ?></td>
            <td><?= htmlspecialchars($row['solution'] ?? '-') ?></td>
            <td><?= htmlspecialchars($devText ?: '-') ?></td>
            <td><?= date('d/m/Y H:i', strtotime($row['start_time'])) ?></td>
            <td><?= date('d/m/Y H:i', strtotime($row['end_time'])) ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<script>
window.onload = function() {
    html2pdf().set({
        margin: [8, 5, 8, 5],
        filename: '<?= $filename ?>',
        image: { type: 'jpeg', quality: 0.97 },
        html2canvas: { scale: 2, useCORS: true },
        jsPDF: { unit: 'mm', format: 'a4', orientation: 'landscape' }
    }).from(document.getElementById('content')).save().then(function() {
        document.getElementById('status').innerHTML =
            '✅ ดาวน์โหลดเสร็จสิ้น &nbsp;—&nbsp; <a href="history.php">← กลับหน้าประวัติ</a>';
    });
};
</script>
</body>
</html>
