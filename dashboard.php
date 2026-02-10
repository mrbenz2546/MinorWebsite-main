<?php
session_start();

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

include 'auth_guard.php';
requireRole(['admin','super_admin']);
include 'connect.php';

/* ======================
   STEP 3 : ดึงข้อมูลสรุป
   ====================== */

// งานที่กำลังทำ
$workActive = $conn->query(
    "SELECT COUNT(*) AS total FROM work"
)->fetch_assoc()['total'];

// งานที่ทำวันนี้
$workToday = $conn->query("
    SELECT COUNT(*) AS total 
    FROM history 
    WHERE DATE(start_time) = CURDATE()
")->fetch_assoc()['total'];

// พนักงานว่าง
$empFree = $conn->query("
    SELECT COUNT(*) AS total 
    FROM employee_info 
    WHERE work_status = 'ว่าง'
")->fetch_assoc()['total'];

// พนักงานไม่ว่าง
$empBusy = $conn->query("
    SELECT COUNT(*) AS total 
    FROM employee_info 
    WHERE work_status = 'ไม่ว่าง'
")->fetch_assoc()['total'];

/* ======================
   STEP 5 / 6 : งานที่กำลังทำ
   ====================== */
$activeJobs = $conn->query("
    SELECT
        w.id AS work_id,
        w.start_time,
        w.place_name,
        ei.full_name
    FROM work w
    JOIN employee_info ei ON w.emp_id = ei.emp_id
    ORDER BY w.start_time DESC
");
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <link
  rel="stylesheet"
  href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
/>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

</head>
 
<body class="container py-4">

<h2 class="mb-4">📊 Dashboard ภาพรวมงาน</h2>

<!-- ======================
     STEP 4 : การ์ดสรุป
     ====================== -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <div>งานที่กำลังทำ</div>
                <h2><?= $workActive ?></h2>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body">
                <div>งานวันนี้</div>
                <h2><?= $workToday ?></h2>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card bg-light">
            <div class="card-body">
                <div>พนักงานว่าง</div>
                <h2><?= $empFree ?></h2>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card bg-light">
            <div class="card-body">
                <div>พนักงานไม่ว่าง</div>
                <h2><?= $empBusy ?></h2>
            </div>
        </div>
    </div>
</div>

<!-- ======================
     STEP 5 + STEP 6 : งานที่กำลังทำ + ปุ่ม End
     ====================== -->
<div class="card mb-4">
    <div class="card-header bg-dark text-white">
        🟢 งานที่กำลังทำ
    </div>

    <div class="card-body">
        <?php if ($activeJobs->num_rows == 0): ?>
            <div class="text-muted">ไม่มีงานที่กำลังทำ</div>
        <?php else: ?>
            <table class="table table-sm align-middle">
                <thead>
                    <tr>
                        <th>สถานที่</th>
                        <th>พนักงาน</th>
                        <th>เริ่มเวลา</th>
                        <th>จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($job = $activeJobs->fetch_assoc()): ?>
                        <tr>
                            <td><?= $job['place_name'] ?></td>
                            <td><?= $job['full_name'] ?></td>
                            <td><?= date('H:i', strtotime($job['start_time'])) ?></td>
                            <td>
                                <form action="work/end_work_save.php" method="post" style="display:inline;">
                                    <input type="hidden" name="work_id" value="<?= $job['work_id'] ?>">
                                    <input type="hidden" name="end_time" value="<?= date('Y-m-d H:i:s') ?>">
                                    <button 
                                        class="btn btn-sm btn-success"
                                        onclick="return confirm('ยืนยันการปิดงานนี้?')">
                                        ✓ End
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<!-- ======================
     ปุ่มลัด
     ====================== -->
<div class="text-center">
    <a href="index.php" class="btn btn-secondary">⬅ กลับหน้าหลัก</a>
</div>
<div class="card mb-4">
    <div class="card-header bg-dark text-white">
        🗺 แผนที่งานที่กำลังทำ
    </div>
    <div class="card-body p-0">
        <div id="map" style="height:450px; width:100%;"></div>
    </div>
</div>

<?php
$mapData = [];

$q = $conn->query("
    SELECT
        w.id AS work_id,
        w.emp_id,
        ei.full_name,
        w.place_name,
        m.lat,
        m.lng
    FROM work w
    JOIN employee_info ei ON w.emp_id = ei.emp_id
    LEFT JOIN map m ON w.map_id = m.id
");

while ($row = $q->fetch_assoc()) {
    $mapData[] = $row;
}
?>
<script>
const workMarkers = <?= json_encode($mapData, JSON_UNESCAPED_UNICODE); ?>;
</script>
<script>
const map = L.map('map').setView([13.7563, 100.5018], 11); // Bangkok

L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap'
}).addTo(map);

// ฟังก์ชันกำหนดสีหมุดตาม emp_id
function getColor(empId) {
    if (empId === 'EMP001') return 'blue';
    if (empId === 'EMP002') return 'green';
    if (empId === 'EMP003') return 'orange';
    return 'red';
}

workMarkers.forEach(item => {
    if (!item.lat || !item.lng) return;

    const icon = L.icon({
        iconUrl: `https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-${getColor(item.emp_id)}.png`,
        shadowUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-shadow.png',
        iconSize: [25, 41],
        iconAnchor: [12, 41],
        popupAnchor: [1, -34]
    });

    L.marker([item.lat, item.lng], { icon })
        .addTo(map)
        .bindPopup(`
            <b>${item.place_name}</b><br>
            พนักงาน: ${item.full_name}<br>
            รหัส: ${item.emp_id}
        `);
});
</script>

<link
  rel="stylesheet"
  href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
/>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

</body>
</html>
