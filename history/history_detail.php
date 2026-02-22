<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../connect.php';

$id = $_GET['id'] ?? '';
if (empty($id)) die('ไม่พบรหัสงาน');

// ดึงข้อมูล history
$stmt = $conn->prepare("SELECT * FROM history WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$job = $stmt->get_result()->fetch_assoc();
if (!$job) die('ไม่พบข้อมูลงาน');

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
$hContactName = '';
$hContactPhone = '';
if ($job['map_id']) {
    $mq = $conn->prepare("SELECT google_map_link, place_name, contact_name, contact_phone FROM map WHERE id = ?");
    $mq->bind_param("i", $job['map_id']);
    $mq->execute();
    $mapRow = $mq->get_result()->fetch_assoc();
    $mapLink = $mapRow['google_map_link'] ?? '';
    $hContactName = $mapRow['contact_name'] ?? '';
    $hContactPhone = $mapRow['contact_phone'] ?? '';
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>รายละเอียดงาน #<?= $id ?> | IT Support</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .detail-table th { background: #f5f5f5; width: 200px; vertical-align: top; }
        .detail-table td { vertical-align: top; }
        .photo-gallery { display: flex; flex-wrap: wrap; gap: 12px; }
        .photo-gallery img { width: 150px; height: 150px; object-fit: cover; border-radius: 8px; border: 2px solid #dee2e6; cursor: pointer; transition: transform 0.2s; }
        .photo-gallery img:hover { transform: scale(1.05); }
        .section-title { font-weight: 700; font-size: 1rem; color: #333; border-left: 4px solid #0d6efd; padding-left: 10px; margin: 20px 0 12px; }
        .device-spare { color: #155724; }
        .device-replace { color: #856404; }
        .device-return { color: #721c24; }
        .modal-img { max-width: 100%; max-height: 80vh; }
    </style>
</head>
<body>

<div class="sticky-top">
<?php include __DIR__ . '/../layout/navbar.php'; ?>
</div>

<main class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4><i class="fas fa-file-alt"></i> รายละเอียดงาน #<?= $id ?></h4>
        <a href="history.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> กลับ</a>
    </div>

    <!-- ข้อมูลหลัก -->
    <div class="card mb-4">
        <div class="card-header bg-dark text-white">
            <h5 class="mb-0"><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($job['place_name']) ?></h5>
        </div>
        <div class="card-body">
            <table class="table table-bordered detail-table mb-0">
                <tr>
                    <th>พนักงาน</th>
                    <td><?= htmlspecialchars($job['full_name']) ?> (<?= htmlspecialchars($job['emp_id']) ?>)</td>
                </tr>
                <?php if ($hContactName || $hContactPhone): ?>
                <tr>
                    <th>ติดต่อสาขา</th>
                    <td><?= contactDisplay($hContactName, $hContactPhone) ?></td>
                </tr>
                <?php endif; ?>
                <tr>
                    <th>เวลาเริ่มงาน</th>
                    <td><?= date('d/m/Y H:i', strtotime($job['start_time'])) ?></td>
                </tr>
                <tr>
                    <th>เวลาปิดงาน</th>
                    <td><?= date('d/m/Y H:i', strtotime($job['end_time'])) ?></td>
                </tr>
                <tr>
                    <th>ระยะเวลา</th>
                    <td><span class="badge bg-success fs-6"><?= $dH ?> ชม. <?= $dM ?> นาที</span></td>
                </tr>
                <?php if (!empty($mapLink)): ?>
                <tr>
                    <th>สถานที่</th>
                    <td><a href="<?= htmlspecialchars($mapLink) ?>" target="_blank" class="btn btn-sm btn-outline-primary"><i class="fas fa-map"></i> ดู Google Maps</a></td>
                </tr>
                <?php endif; ?>
                <tr>
                    <th>ความสำคัญ</th>
                    <td><?= priorityBadge($job['priority'] ?? 'normal') ?></td>
                </tr>
                <tr>
                    <th>ประเภทงาน</th>
                    <td><?= categoryBadge($job['category'] ?? '') ?></td>
                </tr>
                <tr>
                    <th>รายละเอียดงาน</th>
                    <td><?= nl2br(htmlspecialchars($job['job_detail'] ?? '-')) ?></td>
                </tr>
                <tr>
                    <th>วิธีแก้ไข (Solution)</th>
                    <td class="fw-bold text-primary"><?= nl2br(htmlspecialchars($job['solution'] ?? '-')) ?></td>
                </tr>
            </table>
        </div>
    </div>

    <!-- อุปกรณ์ -->
    <?php if (!empty($devices)): ?>
    <div class="section-title"><i class="fas fa-tools"></i> อุปกรณ์ที่ใช้</div>
    <div class="card mb-4">
        <div class="card-body p-0">
            <table class="table table-bordered table-sm mb-0">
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
        </div>
    </div>
    <?php endif; ?>

    <!-- รูปใบงาน + ตราร้าน -->
    <?php
    $stampPhotos = array_filter($photos, fn($p) => ($p['photo_type'] ?? 'work') === 'stamp');
    $workPhotos  = array_filter($photos, fn($p) => ($p['photo_type'] ?? 'work') === 'work');
    ?>
    <?php if (!empty($stampPhotos)): ?>
    <div class="section-title"><i class="fas fa-stamp"></i> รูปใบงาน + ตราร้าน</div>
    <div class="card mb-4">
        <div class="card-body">
            <div class="photo-gallery">
                <?php foreach ($stampPhotos as $p): ?>
                <img src="../uploads/work_reports/<?= htmlspecialchars($p['file_name']) ?>"
                     alt="stamp photo"
                     onclick="showPhoto(this.src)"
                     title="ใบงาน+ตราร้าน - <?= date('d/m/Y H:i', strtotime($p['uploaded_at'])) ?>"
                     style="border-color: #ffc107;">
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- รูปงานที่แก้ไขเสร็จ -->
    <?php if (!empty($workPhotos)): ?>
    <div class="section-title"><i class="fas fa-tools"></i> รูปงานที่แก้ไขเสร็จ</div>
    <div class="card mb-4">
        <div class="card-body">
            <div class="photo-gallery">
                <?php foreach ($workPhotos as $p): ?>
                <img src="../uploads/work_reports/<?= htmlspecialchars($p['file_name']) ?>"
                     alt="work photo"
                     onclick="showPhoto(this.src)"
                     title="งานที่แก้ไข - <?= date('d/m/Y H:i', strtotime($p['uploaded_at'])) ?>">
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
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
