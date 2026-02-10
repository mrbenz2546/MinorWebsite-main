<?php
// ===============================
// index.php | Dashboard หลัก
// ===============================
session_start();

include 'auth_guard.php';
requireRole(['admin','super_admin']);
include 'connect.php';

// ===============================
// วันนี้
// ===============================
$today = date('Y-m-d');

// ===============================
// Auto-sync: อัปเดต activity_status จากตารางงานวันนี้
// ===============================
include_once 'calendar/auto_update.php';

// ===============================
// STEP 1 : เช็กพนักงานที่ "วันนี้หยุด / ลา" จากตาราง employee_schedule
// ===============================
$todayHoliday = [];
$todayShiftInfo = [];

// เช็คจาก employee_schedule (shift_code H, V, P = หยุด/ลา)
$escapedToday = $conn->real_escape_string($today);
$qSchedule = $conn->query("
    SELECT emp_id, shift_code, status_to_update
    FROM employee_schedule
    WHERE work_date = '$escapedToday' AND shift_code IN ('H','V','P')
");
if ($qSchedule) {
    while ($row = $qSchedule->fetch_assoc()) {
        $todayHoliday[$row['emp_id']] = true;
        $todayShiftInfo[$row['emp_id']] = $row['shift_code'];
    }
    $qSchedule->free();
}

// เช็คจาก employee_info ด้วย (กรณียังไม่มีตารางแต่ตั้งค่า activity_status ไว้)
$qHoliday = $conn->query("
    SELECT emp_id
    FROM employee_info
    WHERE activity_status IN ('หยุด','ลา')
");
if ($qHoliday) {
    while ($h = $qHoliday->fetch_assoc()) {
        $todayHoliday[$h['emp_id']] = true;
    }
}

// ===============================
// STEP 2 : งานล่าสุด / งานปัจจุบัน ต่อพนักงาน
// ===============================
$latestWorkByEmp = [];

$qLatest = $conn->query("
    SELECT emp_id, id AS work_id, place_name, start_time, 'planned' AS status
    FROM work
    WHERE status='planned'

    UNION ALL

    SELECT emp_id, id AS work_id, place_name, start_time, 'active' AS status
    FROM work
    WHERE status='active'

    UNION ALL

    SELECT emp_id, id AS work_id, place_name, end_time AS start_time, 'done' AS status
    FROM history

    ORDER BY start_time DESC
");

while ($row = $qLatest->fetch_assoc()) {
    if (!isset($latestWorkByEmp[$row['emp_id']])) {
        $latestWorkByEmp[$row['emp_id']] = $row;
    }
}

// ===============================
// STEP 2.5 : อุปกรณ์ของงาน active
// ===============================
$activeWorkDevices = [];
$qDevices = $conn->query("
    SELECT wd.work_id, wd.action, wd.device_type, wd.qty
    FROM work_devices wd
    JOIN work w ON wd.work_id = w.id
    WHERE w.status IN ('active','planned')
");
if ($qDevices) {
    while ($d = $qDevices->fetch_assoc()) {
        $activeWorkDevices[$d['work_id']][] = $d;
    }
}

// ===============================
// STEP 3 : ดึงพนักงานทั้งหมด
// ===============================
$employees = $conn->query("SELECT * FROM employee_info ORDER BY emp_id");

// ===============================
// STEP 4 : แผนงาน (planned)
// ===============================
$plannedWorks = $conn->query("
    SELECT
        w.id AS work_id,
        ei.emp_id,
        ei.full_name,
        w.place_name,
        w.start_time
    FROM work w
    JOIN employee_info ei ON w.emp_id = ei.emp_id
    WHERE w.status='planned'
    ORDER BY w.start_time
");

// ===============================
// STEP 5 : งานที่กำลังทำ (active)
// ===============================
$activeWorks = $conn->query("
    SELECT
        w.id AS work_id,
        ei.emp_id,
        ei.full_name,
        w.place_name,
        w.start_time
    FROM work w
    JOIN employee_info ei ON w.emp_id = ei.emp_id
    WHERE w.status='active'
    ORDER BY w.start_time DESC
");

// ===============================
// STEP 6 : งานบนแผนที่
// ===============================
$mapWorks = [];
$qMap = $conn->query("
    SELECT
        m.id AS map_id,
        w.place_name,
        m.lat,
        m.lng,
        w.id AS work_id,
        w.start_time,
        ei.emp_id,
        ei.full_name
    FROM work w
    LEFT JOIN map m ON w.map_id = m.id
    JOIN employee_info ei ON w.emp_id = ei.emp_id
    WHERE w.status='active'
");

while ($r = $qMap->fetch_assoc()) {
    $mapWorks[$r['map_id']]['place_name'] = $r['place_name'];
    $mapWorks[$r['map_id']]['lat'] = $r['lat'];
    $mapWorks[$r['map_id']]['lng'] = $r['lng'];
    $mapWorks[$r['map_id']]['workers'][] = $r;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>Dashboard | IT Support</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
</head>

<body>

<div class="sticky-top">
<?php include 'layout/navbar.php'; ?>
</div>

<main class="container py-4">

<!-- ================= EMPLOYEE TABLE ================= -->
<h4>👥 พนักงาน</h4>
<table class="table table-hover align-middle">
<thead class="table-dark">
<tr>
    <th>รหัส</th>
    <th>ชื่อ-นามสกุล</th>
    <th>สถานะงาน</th>
    <th>งานล่าสุด / งานปัจจุบัน</th>
    <th>จัดการ</th>
</tr>
</thead>
<tbody>
<?php while($e = $employees->fetch_assoc()):
    $isHoliday = isset($todayHoliday[$e['emp_id']]);

    // สถานะ badge (ให้ตารางงานวันนี้มีความสำคัญกว่า)
    $statusHtml = '-';
    $act = $e['activity_status'] ?? '';
    $empId = $e['emp_id'];

    if (isset($todayShiftInfo[$empId])) {
        // มีตารางงานวันนี้เป็น H/V/P → แสดงหยุด/ลา
        $sc = $todayShiftInfo[$empId];
        if ($sc === 'H') {
            $statusHtml = "<span class='badge bg-danger'>วันหยุด</span>";
        } elseif ($sc === 'V') {
            $statusHtml = "<span class='badge bg-danger'>พักร้อน</span>";
        } elseif ($sc === 'P') {
            $statusHtml = "<span class='badge bg-danger'>วันลา</span>";
        }
    } elseif ($act === 'หยุด' || $act === 'ลา') {
        $statusHtml = "<span class='badge bg-danger'>วัน{$act}</span>";
    } elseif ($act === 'OT') {
        $statusHtml = "<span class='badge bg-warning text-dark'>OT</span>";
    } elseif ($act === 'ทำงาน') {
        $statusHtml = "<span class='badge bg-success'>ทำงาน</span>";
    }

    // งานล่าสุด + อุปกรณ์ + ปุ่มจัดการ
    $latestHtml = "<span class='text-muted'>-</span>";
    if (isset($latestWorkByEmp[$e['emp_id']])) {
        $lw = $latestWorkByEmp[$e['emp_id']];
        $wid = (int)$lw['work_id'];
        $placeName = htmlspecialchars($lw['place_name']);

        // แสดงอุปกรณ์
        $devHtml = '';
        if (isset($activeWorkDevices[$wid])) {
            $devHtml .= '<ul class="mb-0 ps-3 small">';
            foreach ($activeWorkDevices[$wid] as $dev) {
                $actionBadge = match($dev['action']) {
                    'spare'   => '<span class="badge bg-info">spare</span>',
                    'replace' => '<span class="badge bg-warning text-dark">replace</span>',
                    'return'  => '<span class="badge bg-secondary">return</span>',
                    default   => ''
                };
                $devHtml .= "<li>{$actionBadge} " . htmlspecialchars($dev['device_type'])
                           . " x {$dev['qty']}</li>";
            }
            $devHtml .= '</ul>';
        }

        if ($lw['status'] === 'planned') {
            $latestHtml = "<span class='badge bg-primary'>รอเริ่มงาน</span><br>{$placeName}"
                        . $devHtml
                        . "<form method='post' action='" . BASE_URL . "/work/start_work.php' class='mt-1'>"
                        . "<input type='hidden' name='work_id' value='{$wid}'>"
                        . "<button class='btn btn-sm btn-success'><i class='fas fa-play'></i> เริ่มงาน</button>"
                        . "</form>";
        } elseif ($lw['status'] === 'active') {
            $latestHtml = "<span class='badge bg-success'>กำลังทำ</span><br>{$placeName}"
                        . $devHtml
                        . "<form method='post' action='" . BASE_URL . "/work/end_work_save.php' class='mt-1'>"
                        . "<input type='hidden' name='work_id' value='{$wid}'>"
                        . "<button class='btn btn-sm btn-danger'><i class='fas fa-stop'></i> จบงาน</button>"
                        . "</form>";
        } else {
            $latestHtml = "<span class='badge bg-secondary'>ล่าสุด</span><br>{$placeName}";
        }
    }
?>
<tr class="<?= $isHoliday ? 'table-danger' : '' ?>">
    <td><?= htmlspecialchars($e['emp_id']) ?></td>
    <td><strong><?= htmlspecialchars($e['full_name']) ?></strong></td>
    <td><?= $statusHtml ?></td>
    <td><?= $latestHtml ?></td>
    <td>
        <a href="<?= BASE_URL ?>/employee/edit_employee.php?id=<?= urlencode($e['emp_id']) ?>" class="text-primary me-2">แก้ไข</a>
        <a href="<?= BASE_URL ?>/delete_data.php?id=<?= urlencode($e['emp_id']) ?>" class="text-danger" onclick="return confirm('ยืนยันลบพนักงาน <?= htmlspecialchars($e['full_name']) ?> ?')">ลบ</a>
    </td>
</tr>
<?php endwhile; ?>
</tbody>
</table>

<hr>

<!-- ================= PLANNED ================= -->
<h5>🗂 แผนงาน (ยังไม่เริ่ม)</h5>
<table class="table table-sm table-bordered">
<?php while($p=$plannedWorks->fetch_assoc()): ?>
<tr>
<td><?= $p['full_name'] ?></td>
<td><?= $p['place_name'] ?></td>
<td><?= $p['start_time'] ?></td>
<td>
<form method="post" action="work/start_work.php">
<input type="hidden" name="work_id" value="<?= $p['work_id'] ?>">
<button class="btn btn-sm btn-primary">▶ Start</button>
</form>
</td>
</tr>
<?php endwhile; ?>
</table>

<hr>

<!-- ================= ACTIVE ================= -->
<h5>🟢 งานที่กำลังทำ</h5>
<table class="table table-sm table-bordered">
<?php while($a=$activeWorks->fetch_assoc()): ?>
<tr>
<td><?= $a['full_name'] ?></td>
<td><?= $a['place_name'] ?></td>
<td><?= $a['start_time'] ?></td>
<td>
<form method="post" action="work/end_work_save.php">
<input type="hidden" name="work_id" value="<?= $a['work_id'] ?>">
<button class="btn btn-sm btn-danger">⛔ End</button>
</form>
</td>
</tr>
<?php endwhile; ?>
</table>

<hr>

<!-- ================= MAP ================= -->
<h5>🗺 แผนที่งาน</h5>
<div id="map" style="height:400px"></div>

<script>
const mapData = <?= json_encode($mapWorks,JSON_UNESCAPED_UNICODE) ?>;
const map = L.map('map').setView([13.7563,100.5018],11);

L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(map);

Object.values(mapData).forEach(p=>{
    if(!p.lat) return;
    const m=L.marker([p.lat,p.lng]).addTo(map);
    let html=`<b>${p.place_name}</b><hr>`;
    p.workers.forEach(w=>{
        html+=`👤 ${w.full_name}<br>`;
    });
    m.bindPopup(html);
});
</script>

</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
