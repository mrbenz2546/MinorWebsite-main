<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin','employee']);
require_once __DIR__ . '/../connect.php';

$emp_id = $_SESSION['emp_id'] ?? '';
if (empty($emp_id)) {
    die('ไม่พบรหัสพนักงาน');
}

// ดึงข้อมูลพนักงาน
$empStmt = $conn->prepare("SELECT full_name FROM employee_info WHERE emp_id = ?");
$empStmt->bind_param("s", $emp_id);
$empStmt->execute();
$empInfo = $empStmt->get_result()->fetch_assoc();
$empName = $empInfo['full_name'] ?? '';

// ดึงงาน planned พร้อมอุปกรณ์
$stmt = $conn->prepare("
    SELECT w.id AS work_id, w.start_time, w.job_detail,
           w.place_name, w.map_id
    FROM work w
    WHERE w.emp_id = ? AND w.status = 'planned'
    ORDER BY w.start_time
");
$stmt->bind_param("s", $emp_id);
$stmt->execute();
$planned = $stmt->get_result();
$plannedRows = [];
while ($r = $planned->fetch_assoc()) {
    // ดึงอุปกรณ์ของงานนี้
    $dq = $conn->prepare("SELECT * FROM work_devices WHERE work_id = ?");
    $dq->bind_param("i", $r['work_id']);
    $dq->execute();
    $r['devices'] = $dq->get_result()->fetch_all(MYSQLI_ASSOC);
    // ดึง map link
    if ($r['map_id']) {
        $mq = $conn->prepare("SELECT google_map_link FROM map WHERE id = ?");
        $mq->bind_param("i", $r['map_id']);
        $mq->execute();
        $mapRow = $mq->get_result()->fetch_assoc();
        $r['map_link'] = $mapRow['google_map_link'] ?? '';
    } else {
        $r['map_link'] = '';
    }
    $plannedRows[] = $r;
}

// ดึงงาน active พร้อมอุปกรณ์
$stmt2 = $conn->prepare("
    SELECT w.id AS work_id, w.start_time, w.job_detail,
           w.place_name, w.map_id
    FROM work w
    WHERE w.emp_id = ? AND w.status = 'active'
");
$stmt2->bind_param("s", $emp_id);
$stmt2->execute();
$active = $stmt2->get_result();
$activeRows = [];
while ($r = $active->fetch_assoc()) {
    $dq = $conn->prepare("SELECT * FROM work_devices WHERE work_id = ?");
    $dq->bind_param("i", $r['work_id']);
    $dq->execute();
    $r['devices'] = $dq->get_result()->fetch_all(MYSQLI_ASSOC);
    if ($r['map_id']) {
        $mq = $conn->prepare("SELECT google_map_link FROM map WHERE id = ?");
        $mq->bind_param("i", $r['map_id']);
        $mq->execute();
        $mapRow = $mq->get_result()->fetch_assoc();
        $r['map_link'] = $mapRow['google_map_link'] ?? '';
    } else {
        $r['map_link'] = '';
    }
    $activeRows[] = $r;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>งานของฉัน | IT Support</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .emp-navbar { background: #c7f0ff; padding: 10px 24px; display: flex; justify-content: space-between; align-items: center; }
        .emp-navbar .nav-left { font-weight: 700; color: #333; }
        .emp-navbar .nav-left small { font-weight: 400; display: block; font-size: 0.85rem; }
        .emp-navbar .nav-right a { color: #333; text-decoration: none; margin-left: 16px; }
        .work-card { border-radius: 12px; border: 1px solid #e0e0e0; margin-bottom: 16px; overflow: hidden; }
        .work-card .card-header { font-weight: 600; }
        .device-badge { display: inline-block; padding: 3px 10px; border-radius: 20px; font-size: 0.8rem; margin: 2px; }
        .device-spare { background: #d4edda; color: #155724; }
        .device-replace { background: #fff3cd; color: #856404; }
        .device-return { background: #f8d7da; color: #721c24; }
        .time-display { font-size: 1.4rem; font-weight: 700; color: #333; }
        .section-title { font-size: 1.1rem; font-weight: 700; padding: 12px 0; border-bottom: 2px solid #f5c518; margin-bottom: 16px; }
    </style>
</head>
<body>

<!-- Navbar -->
<div class="emp-navbar">
    <div class="nav-left">
        <i class="fas fa-briefcase"></i> งานของฉัน
        <small>Technician : <?= htmlspecialchars($empName) ?></small>
    </div>
    <div class="nav-right">
        <a href="../employee_index.php"><i class="fas fa-home"></i> หน้าหลัก</a>
        <a href="../logout.php"><i class="fas fa-sign-out-alt"></i> ออก</a>
    </div>
</div>

<main class="container py-4">

<!-- ===== งานที่กำลังทำ (Active) ===== -->
<?php if (!empty($activeRows)): ?>
<div class="section-title"><i class="fas fa-bolt text-primary"></i> กำลังดำเนินการ</div>
<?php foreach ($activeRows as $row): ?>
<div class="work-card card border-primary">
    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
        <span><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($row['place_name']) ?></span>
        <span class="badge bg-light text-primary">Active</span>
    </div>
    <div class="card-body">
        <div class="row mb-2">
            <div class="col-sm-6">
                <small class="text-muted">เช็คอินเมื่อ</small>
                <div class="time-display"><?= date('H:i', strtotime($row['start_time'])) ?></div>
                <small class="text-muted"><?= date('d/m/Y', strtotime($row['start_time'])) ?></small>
            </div>
            <div class="col-sm-6">
                <small class="text-muted">ระยะเวลาทำงาน</small>
                <?php
                    $diff = time() - strtotime($row['start_time']);
                    $hours = floor($diff / 3600);
                    $mins  = floor(($diff % 3600) / 60);
                ?>
                <div class="time-display text-success"><?= $hours ?>ชม. <?= $mins ?>น.</div>
            </div>
        </div>

        <?php if (!empty($row['job_detail'])): ?>
        <div class="mb-2">
            <strong>รายละเอียดงาน:</strong>
            <div class="bg-light p-2 rounded"><?= nl2br(htmlspecialchars($row['job_detail'])) ?></div>
        </div>
        <?php endif; ?>

        <?php if (!empty($row['devices'])): ?>
        <div class="mb-2">
            <strong>อุปกรณ์:</strong>
            <div>
            <?php foreach ($row['devices'] as $d): ?>
                <span class="device-badge device-<?= htmlspecialchars($d['action']) ?>">
                    <?= ucfirst(htmlspecialchars($d['action'])) ?>: <?= htmlspecialchars($d['device_type']) ?>
                    <?= $d['device_name'] ? '('.$d['device_name'].')' : '' ?>
                    x<?= $d['qty'] ?>
                </span>
            <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($row['map_link'])): ?>
        <a href="<?= htmlspecialchars($row['map_link']) ?>" target="_blank" class="btn btn-sm btn-outline-primary mb-2">
            <i class="fas fa-map"></i> เปิด Google Maps
        </a>
        <?php endif; ?>

        <div class="mt-3">
            <a href="end_work.php?work_id=<?= $row['work_id'] ?>" class="btn btn-danger w-100">
                <i class="fas fa-stop-circle"></i> ปิดงาน / จบ Service
            </a>
        </div>
    </div>
</div>
<?php endforeach; ?>
<?php endif; ?>

<!-- ===== งานที่รอเริ่ม (Planned) ===== -->
<div class="section-title"><i class="fas fa-clock text-warning"></i> รอดำเนินการ (<?= count($plannedRows) ?>)</div>

<?php if (empty($plannedRows)): ?>
    <div class="alert alert-light text-center">ไม่มีงานที่รอเริ่ม</div>
<?php else: ?>
<?php foreach ($plannedRows as $row): ?>
<div class="work-card card">
    <div class="card-header bg-warning text-dark d-flex justify-content-between align-items-center">
        <span><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($row['place_name']) ?></span>
        <span class="badge bg-dark">รอเริ่ม</span>
    </div>
    <div class="card-body">
        <?php if ($row['start_time']): ?>
        <div class="mb-2">
            <small class="text-muted">กำหนดเวลา</small>
            <div><strong><?= date('d/m/Y H:i', strtotime($row['start_time'])) ?></strong></div>
        </div>
        <?php endif; ?>

        <?php if (!empty($row['job_detail'])): ?>
        <div class="mb-2">
            <strong>รายละเอียด:</strong> <?= htmlspecialchars($row['job_detail']) ?>
        </div>
        <?php endif; ?>

        <?php if (!empty($row['devices'])): ?>
        <div class="mb-2">
            <strong>อุปกรณ์:</strong>
            <?php foreach ($row['devices'] as $d): ?>
                <span class="device-badge device-<?= htmlspecialchars($d['action']) ?>">
                    <?= ucfirst(htmlspecialchars($d['action'])) ?>: <?= htmlspecialchars($d['device_type']) ?> x<?= $d['qty'] ?>
                </span>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if (!empty($row['map_link'])): ?>
        <a href="<?= htmlspecialchars($row['map_link']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary mb-2">
            <i class="fas fa-map"></i> ดูแผนที่
        </a>
        <?php endif; ?>

        <form method="post" action="../work/start_work.php" class="mt-2">
            <input type="hidden" name="work_id" value="<?= $row['work_id'] ?>">
            <button class="btn btn-success w-100" onclick="return confirm('ยืนยันเช็คอินเริ่มงานนี้?')">
                <i class="fas fa-play-circle"></i> เช็คอิน - เริ่มงาน
            </button>
        </form>
    </div>
</div>
<?php endforeach; ?>
<?php endif; ?>

</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
