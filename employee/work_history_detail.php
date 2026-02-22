<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin','employee']);
require_once __DIR__ . '/../connect.php';

$id = $_GET['id'] ?? '';
$emp_id = $_SESSION['emp_id'] ?? '';
if (empty($id)) die('ไม่พบรหัสงาน');

// ดึงข้อมูล history (จำกัดเฉพาะงานของตัวเอง)
$stmt = $conn->prepare("SELECT * FROM history WHERE id = ? AND emp_id = ?");
$stmt->bind_param("is", $id, $emp_id);
$stmt->execute();
$job = $stmt->get_result()->fetch_assoc();
if (!$job) die('ไม่พบข้อมูลงานหรือไม่มีสิทธิ์เข้าถึง');

// คำนวณระยะเวลา
$diffSec = strtotime($job['end_time']) - strtotime($job['start_time']);
$dH = floor($diffSec / 3600);
$dM = floor(($diffSec % 3600) / 60);

// ดึงอุปกรณ์
$devStmt = $conn->prepare("SELECT * FROM history_devices WHERE history_id = ?");
$devStmt->bind_param("i", $id);
$devStmt->execute();
$devices = $devStmt->get_result()->fetch_all(MYSQLI_ASSOC);

// ดึงรูปถ่าย
$photoStmt = $conn->prepare("SELECT * FROM work_photos WHERE history_id = ?");
$photoStmt->bind_param("i", $id);
$photoStmt->execute();
$photos = $photoStmt->get_result()->fetch_all(MYSQLI_ASSOC);

// ดึง map link + contact
$mapLink = '';
$whContactName = '';
$whContactPhone = '';
if ($job['map_id']) {
    $mq = $conn->prepare("SELECT google_map_link, contact_name, contact_phone FROM map WHERE id = ?");
    $mq->bind_param("i", $job['map_id']);
    $mq->execute();
    $mapRow = $mq->get_result()->fetch_assoc();
    $mapLink = $mapRow['google_map_link'] ?? '';
    $whContactName = $mapRow['contact_name'] ?? '';
    $whContactPhone = $mapRow['contact_phone'] ?? '';
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายละเอียดงาน | IT Support</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .emp-navbar { background: linear-gradient(135deg, #1e3a5f, #2c5f8a); padding: 14px 24px; display: flex; justify-content: space-between; align-items: center; }
        .emp-navbar .nav-left { font-weight: 700; color: #fff; }
        .emp-navbar .nav-right a { color: rgba(255,255,255,0.85); text-decoration: none; margin-left: 16px; transition: color 0.2s; }
        .emp-navbar .nav-right a:hover { color: #fff; }
        .detail-card { border-radius: 16px; overflow: hidden; box-shadow: 0 2px 12px rgba(0,0,0,0.08); }
        .time-box { background: #f8f9fa; border-radius: 12px; padding: 16px; text-align: center; }
        .time-box .time-value { font-size: 1.5rem; font-weight: 700; }
        .time-box .time-label { font-size: 0.8rem; color: #666; }
        .duration-box { background: #e8f5e9; border-radius: 12px; padding: 16px; text-align: center; }
        .duration-box .time-value { font-size: 1.5rem; font-weight: 700; color: #2e7d32; }
        .section-title { font-weight: 700; font-size: 0.95rem; color: #333; border-left: 4px solid #2c5f8a; padding-left: 10px; margin: 16px 0 10px; }
        .device-spare { color: #155724; }
        .device-replace { color: #856404; }
        .device-return { color: #721c24; }
        .photo-gallery { display: flex; flex-wrap: wrap; gap: 10px; }
        .photo-gallery img { width: 100px; height: 100px; object-fit: cover; border-radius: 8px; border: 2px solid #dee2e6; cursor: pointer; }
        .modal-img { max-width: 100%; max-height: 80vh; }
    </style>
</head>
<body>

<div class="emp-navbar">
    <div class="nav-left"><i class="fas fa-file-alt"></i> รายละเอียดงาน</div>
    <div class="nav-right">
        <a href="work_history.php"><i class="fas fa-arrow-left"></i> กลับ</a>
        <a href="../employee_index.php"><i class="fas fa-home"></i> หน้าหลัก</a>
    </div>
</div>

<main class="container py-4">
<div class="detail-card card">
    <div class="card-header bg-dark text-white py-3">
        <h5 class="mb-0"><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($job['place_name']) ?></h5>
    </div>
    <div class="card-body">
        <!-- Timeline -->
        <div class="row g-2 mb-3">
            <div class="col-4">
                <div class="time-box">
                    <div class="time-label">เริ่มงาน</div>
                    <div class="time-value"><?= date('H:i', strtotime($job['start_time'])) ?></div>
                    <div class="time-label"><?= date('d/m/Y', strtotime($job['start_time'])) ?></div>
                </div>
            </div>
            <div class="col-4">
                <div class="time-box">
                    <div class="time-label">ปิดงาน</div>
                    <div class="time-value"><?= date('H:i', strtotime($job['end_time'])) ?></div>
                    <div class="time-label"><?= date('d/m/Y', strtotime($job['end_time'])) ?></div>
                </div>
            </div>
            <div class="col-4">
                <div class="duration-box">
                    <div class="time-label">ระยะเวลา</div>
                    <div class="time-value"><?= $dH ?>:<?= str_pad($dM, 2, '0', STR_PAD_LEFT) ?></div>
                    <div class="time-label">ชม.:นาที</div>
                </div>
            </div>
        </div>

        <?php if (!empty($mapLink)): ?>
        <div class="mb-3">
            <a href="<?= htmlspecialchars($mapLink) ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                <i class="fas fa-map"></i> ดู Google Maps
            </a>
        </div>
        <?php endif; ?>

        <div class="d-flex flex-wrap gap-2 mb-3">
            <div><strong class="text-muted me-1">ความสำคัญ:</strong> <?= priorityBadge($job['priority'] ?? 'normal') ?></div>
            <?php if (!empty($job['category'])): ?>
            <div><strong class="text-muted me-1">ประเภท:</strong> <?= categoryBadge($job['category']) ?></div>
            <?php endif; ?>
        </div>

        <?php if ($whContactName || $whContactPhone): ?>
        <div class="mb-3" style="background:#f0f7ff; padding:10px 14px; border-radius:8px; border-left:3px solid #3b82f6;">
            <small class="text-muted"><i class="fas fa-address-book"></i> ติดต่อสาขา</small>
            <?php if ($whContactName): ?>
                <div class="fw-bold"><?= htmlspecialchars($whContactName) ?></div>
            <?php endif; ?>
            <?php if ($whContactPhone): ?>
                <a href="tel:<?= htmlspecialchars($whContactPhone) ?>" class="text-decoration-none">
                    <i class="fas fa-phone"></i> <?= htmlspecialchars($whContactPhone) ?>
                </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if (!empty($job['job_detail'])): ?>
        <div class="section-title">รายละเอียดงาน</div>
        <div class="bg-light p-3 rounded mb-3"><?= nl2br(htmlspecialchars($job['job_detail'])) ?></div>
        <?php endif; ?>

        <?php if (!empty($job['solution'])): ?>
        <div class="section-title">วิธีแก้ไข (Solution)</div>
        <div class="bg-light p-3 rounded mb-3 text-primary fw-bold"><?= nl2br(htmlspecialchars($job['solution'])) ?></div>
        <?php endif; ?>

        <?php if (!empty($devices)): ?>
        <div class="section-title">อุปกรณ์ที่ใช้</div>
        <table class="table table-sm table-bordered mb-3">
            <thead class="table-light">
                <tr><th>Action</th><th>ประเภท</th><th>ชื่อ</th><th>จำนวน</th><th>หมายเหตุ</th></tr>
            </thead>
            <tbody>
            <?php foreach ($devices as $d): ?>
            <tr>
                <td class="device-<?= htmlspecialchars($d['action']) ?> fw-bold"><?= ucfirst(htmlspecialchars($d['action'])) ?></td>
                <td><?= htmlspecialchars($d['device_type']) ?></td>
                <td><?= htmlspecialchars($d['device_name'] ?? '-') ?></td>
                <td><?= $d['qty'] ?></td>
                <td><?= htmlspecialchars($d['note'] ?? '-') ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>

        <?php
        $stampPhotos = array_filter($photos, fn($p) => ($p['photo_type'] ?? 'work') === 'stamp');
        $workPhotos  = array_filter($photos, fn($p) => ($p['photo_type'] ?? 'work') === 'work');
        ?>
        <?php if (!empty($stampPhotos)): ?>
        <div class="section-title"><i class="fas fa-stamp me-1"></i> รูปใบงาน + ตราร้าน</div>
        <div class="photo-gallery mb-3">
            <?php foreach ($stampPhotos as $p): ?>
            <img src="../uploads/work_reports/<?= htmlspecialchars($p['file_name']) ?>"
                 alt="stamp photo"
                 onclick="showPhoto(this.src)"
                 style="border-color: #ffc107;">
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if (!empty($workPhotos)): ?>
        <div class="section-title"><i class="fas fa-tools me-1"></i> รูปงานที่แก้ไขเสร็จ</div>
        <div class="photo-gallery mb-3">
            <?php foreach ($workPhotos as $p): ?>
            <img src="../uploads/work_reports/<?= htmlspecialchars($p['file_name']) ?>"
                 alt="work photo"
                 onclick="showPhoto(this.src)">
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
</main>

<!-- Photo Modal -->
<div class="modal fade" id="photoModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content bg-dark">
            <div class="modal-body text-center p-2">
                <img id="modalImg" class="modal-img" src="" alt="photo">
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function showPhoto(src) {
    document.getElementById('modalImg').src = src;
    new bootstrap.Modal(document.getElementById('photoModal')).show();
}
</script>
</body>
</html>
