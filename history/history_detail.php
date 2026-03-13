<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin', 'super_admin']);
require_once __DIR__ . '/../connect.php';
require_once __DIR__ . '/../repositories/HistoryRepository.php';
require_once __DIR__ . '/../repositories/MapRepository.php';
require_once __DIR__ . '/../core/Database.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) die('ไม่พบรหัสงาน');

$histRepo = new HistoryRepository();
$mapRepo  = new MapRepository();
$db = Database::getInstance();

// ดึงข้อมูล history
$job = $histRepo->findById($id);
if (!$job) die('ไม่พบข้อมูลงาน');

// ดึงอุปกรณ์
$devices = $histRepo->getDevicesByHistoryId($id);

// ดึงรูปถ่าย
$photos = $db->fetchAll("SELECT * FROM work_photos WHERE history_id = ?", "i", [$id]);

// ดึง map link + contact
$mapLink = '';
$hContactName = '';
$hContactPhone = '';
if ($job['map_id']) {
    $mapData = $mapRepo->getContact((int)$job['map_id']);
    $mapLink = $mapData['link'];
    $hContactName = $mapData['name'];
    $hContactPhone = $mapData['phone'];
}

$pageTitle = "รายละเอียดงาน #{$id} | IT Support";
$pageCss = ['history-detail.css'];
$pageJs  = ['history-detail.js'];
require_once __DIR__ . '/../layout/header.php';
?>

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
                <?php if (!empty($job['note'])): ?>
                    <tr>
                        <th>หมายเหตุจากแอดมิน</th>
                        <td style="background:#fffbeb; color:#92400e;"><?= nl2br(htmlspecialchars($job['note'])) ?></td>
                    </tr>
                <?php endif; ?>
                <tr>
                    <th>วิธีแก้ไข (Solution)</th>
                    <td class="fw-bold text-primary"><?= nl2br(htmlspecialchars($job['solution'] ?? '-')) ?></td>
                </tr>
            </table>
        </div>
    </div>

    <!-- รูปถ่ายเช็คอิน -->
    <?php if (!empty($job['checkin_photo'])): ?>
        <div class="section-title"><i class="fas fa-camera me-1"></i> รูปถ่ายเช็คอิน</div>
        <div class="card mb-4">
            <div class="card-body">
                <div class="photo-gallery">
                    <img src="../uploads/checkin/<?= htmlspecialchars($job['checkin_photo']) ?>"
                        alt="checkin photo"
                        onclick="showPhoto(this.src)"
                        title="รูปเช็คอิน - <?= date('d/m/Y H:i', strtotime($job['start_time'])) ?>"
                        style="border-color: #3b82f6;">
                </div>
                <div class="mt-2 small text-muted">
                    <i class="fas fa-clock me-1"></i>เช็คอินเมื่อ <?= date('d/m/Y H:i', strtotime($job['start_time'])) ?> น.
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- อุปกรณ์ -->
    <?php if (!empty($devices)): ?>
        <div class="section-title"><i class="fas fa-tools"></i> อุปกรณ์ที่ใช้</div>
        <div class="card mb-4">
            <div class="card-body p-0">
                <table class="table table-bordered table-sm mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Action</th>
                            <th>ชื่ออุปกรณ์</th>
                            <th>จำนวน</th>
                        </tr>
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

<?php require_once __DIR__ . '/../layout/footer.php'; ?>