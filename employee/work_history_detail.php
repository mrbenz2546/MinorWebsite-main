<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin','employee']);
require_once __DIR__ . '/../connect.php';
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../repositories/HistoryRepository.php';
require_once __DIR__ . '/../repositories/MapRepository.php';

$id = (int)($_GET['id'] ?? 0);
$emp_id = $_SESSION['emp_id'] ?? '';
if ($id <= 0) die('ไม่พบรหัสงาน');

$histRepo = new HistoryRepository();
$mapRepo  = new MapRepository();
$db = Database::getInstance();

// ดึงข้อมูล history (จำกัดเฉพาะงานของตัวเอง)
$job = $histRepo->findByIdAndEmployee($id, $emp_id);
if (!$job) die('ไม่พบข้อมูลงานหรือไม่มีสิทธิ์เข้าถึง');

// ดึงอุปกรณ์
$devices = $histRepo->getDevicesByHistoryId($id);

// ดึงรูปถ่าย
$photos = $db->fetchAll("SELECT * FROM work_photos WHERE history_id = ?", "i", [$id]);

// ดึง map link + contact
$mapLink = '';
$whContactName = '';
$whContactPhone = '';
if ($job['map_id']) {
    $mapData = $mapRepo->getContact((int)$job['map_id']);
    $mapLink = $mapData['link'];
    $whContactName = $mapData['name'];
    $whContactPhone = $mapData['phone'];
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
    <link rel="stylesheet" href="../assets/css/work-history-detail.css">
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
            <div class="col-6">
                <div class="time-box">
                    <div class="time-label">เริ่มงาน</div>
                    <div class="time-value"><?= date('H:i', strtotime($job['start_time'])) ?></div>
                    <div class="time-label"><?= date('d/m/Y', strtotime($job['start_time'])) ?></div>
                </div>
            </div>
            <div class="col-6">
                <div class="time-box">
                    <div class="time-label">ปิดงาน</div>
                    <div class="time-value"><?= date('H:i', strtotime($job['end_time'])) ?></div>
                    <div class="time-label"><?= date('d/m/Y', strtotime($job['end_time'])) ?></div>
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

        <?php if (!empty($job['note'])): ?>
        <div class="mb-3" style="background:#fffbeb; border:1px solid #f6ad55; border-radius:8px; padding:12px 16px;">
            <strong style="color:#c05621;"><i class="fas fa-sticky-note me-1"></i>หมายเหตุจากแอดมิน</strong>
            <div class="mt-1"><?= nl2br(htmlspecialchars($job['note'])) ?></div>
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
                <tr><th>Action</th><th>ชื่ออุปกรณ์</th><th>จำนวน</th></tr>
            </thead>
            <tbody>
            <?php foreach ($devices as $d): ?>
            <tr>
                <td class="device-<?= htmlspecialchars($d['action']) ?> fw-bold"><?= ucfirst(htmlspecialchars($d['action'])) ?></td>
                <td><?= htmlspecialchars($d['device_type']) ?></td>
                <td><?= $d['qty'] ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>

        <?php /* รูปถ่ายเช็คอิน */ ?>
        <?php if (!empty($job['checkin_photo'])): ?>
        <div class="section-title"><i class="fas fa-camera me-1"></i> รูปถ่ายเช็คอิน</div>
        <div class="photo-gallery mb-3">
            <img src="../uploads/checkin/<?= htmlspecialchars($job['checkin_photo']) ?>"
                 alt="checkin photo"
                 onclick="showPhoto(this.src)"
                 title="รูปเช็คอิน - <?= date('d/m/Y H:i', strtotime($job['start_time'])) ?>"
                 style="border-color: #3b82f6;">
        </div>
        <p class="small text-muted mb-3">
            <i class="fas fa-clock me-1"></i>เช็คอินเมื่อ <?= date('d/m/Y H:i', strtotime($job['start_time'])) ?> น.
        </p>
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
<script src="../assets/js/work-history-detail.js"></script>
</body>
</html>
