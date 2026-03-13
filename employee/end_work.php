<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin','employee']);
require_once __DIR__ . '/../connect.php';
require_once __DIR__ . '/../repositories/WorkRepository.php';
require_once __DIR__ . '/../repositories/MapRepository.php';

$work_id = (int)($_GET['work_id'] ?? 0);
if ($work_id <= 0) {
    die('ไม่พบรหัสงาน');
}

$workRepo = new WorkRepository();
$mapRepo  = new MapRepository();

// ดึงข้อมูลงาน
$job = $workRepo->findById($work_id);

if (!$job || $job['status'] !== 'active') {
    die('ไม่พบงานนี้หรือถูกปิดแล้ว');
}

// ดึงอุปกรณ์
$devices = $workRepo->getDevicesByWorkId($work_id);

// คำนวณระยะเวลา
$startTs = strtotime($job['start_time']);
$nowTs   = time();
$diff    = $nowTs - $startTs;
$hours   = floor($diff / 3600);
$mins    = floor(($diff % 3600) / 60);

// ดึง map link + contact
$mapLink = '';
$contactName = '';
$contactPhone = '';
if ($job['map_id']) {
    $mapData = $mapRepo->getContact((int)$job['map_id']);
    $mapLink = $mapData['link'];
    $contactName = $mapData['name'];
    $contactPhone = $mapData['phone'];
}

// ดึงอุปกรณ์ประจำสาขา
$storeEquipment = [];
if ($job['map_id']) {
    $storeEquipment = $mapRepo->getActiveEquipment((int)$job['map_id']);
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ปิดงาน - <?= htmlspecialchars($job['place_name']) ?> | IT Support</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/end-work.css">
</head>
<body>

<div class="emp-navbar">
    <div class="nav-left"><i class="fas fa-clipboard-check"></i> ปิดงาน / จบ Service</div>
    <div class="nav-right">
        <a href="start_work.php"><i class="fas fa-arrow-left"></i> กลับ</a>
    </div>
</div>

<main class="container py-4">
<div class="close-card card">
    <div class="card-header bg-danger text-white py-3">
        <h5 class="mb-0"><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($job['place_name']) ?></h5>
    </div>

    <div class="card-body">
        <div class="section-title">ข้อมูลเวลา</div>
        <div class="row g-3 mb-4">
            <div class="col-6">
                <div class="time-box">
                    <div class="time-label">เช็คอิน</div>
                    <div class="time-value"><?= date('H:i', $startTs) ?></div>
                    <div class="time-label"><?= date('d/m/Y', $startTs) ?></div>
                </div>
            </div>
            <div class="col-6">
                <div class="time-box">
                    <div class="time-label">เวลาปิดงาน</div>
                    <div class="time-value"><?= date('H:i') ?></div>
                    <div class="time-label"><?= date('d/m/Y') ?></div>
                </div>
            </div>
        </div>

        <div class="section-title">ข้อมูลพนักงาน</div>
        <div class="row mb-3">
            <div class="col-sm-6">
                <strong>พนักงาน:</strong> <?= htmlspecialchars($job['full_name']) ?>
            </div>
            <div class="col-sm-6">
                <strong>รหัส:</strong> <?= htmlspecialchars($job['emp_id']) ?>
            </div>
        </div>

        <div class="section-title">ข้อมูลจากแผนงาน</div>
        <div class="d-flex flex-wrap gap-2 mb-3">
            <div><strong class="text-muted me-1">ความสำคัญ:</strong> <?= priorityBadge($job['priority'] ?? 'normal') ?></div>
            <?php if (!empty($job['category'])): ?>
            <div><strong class="text-muted me-1">ประเภทงาน:</strong> <?= categoryBadge($job['category']) ?></div>
            <?php endif; ?>
        </div>

        <?php if (!empty($job['note'])): ?>
        <div class="mb-3" style="background:#fffbeb; border:1px solid #f6ad55; border-radius:8px; padding:12px 16px;">
            <strong style="color:#c05621;"><i class="fas fa-sticky-note me-1"></i>หมายเหตุจากแอดมิน</strong>
            <div class="mt-1"><?= nl2br(htmlspecialchars($job['note'])) ?></div>
        </div>
        <?php endif; ?>

        <?php if ($contactName || $contactPhone): ?>
        <div class="mb-3" style="background:#f0f7ff; padding:12px 16px; border-radius:8px; border-left:3px solid #3b82f6;">
            <strong><i class="fas fa-address-book me-1"></i> ติดต่อสาขา</strong><br>
            <?php if ($contactName): ?>
                <span class="fw-bold"><?= htmlspecialchars($contactName) ?></span>
            <?php endif; ?>
            <?php if ($contactPhone): ?>
                <a href="tel:<?= htmlspecialchars($contactPhone) ?>" class="btn btn-sm btn-primary ms-2">
                    <i class="fas fa-phone"></i> <?= htmlspecialchars($contactPhone) ?>
                </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if (!empty($job['job_detail'])): ?>
        <div class="section-title">รายละเอียดงาน</div>
        <div class="mb-3">
            <div class="bg-light p-3 rounded"><?= nl2br(htmlspecialchars($job['job_detail'])) ?></div>
        </div>
        <?php endif; ?>

        <?php if (!empty($mapLink)): ?>
        <div class="mb-3">
            <a href="<?= htmlspecialchars($mapLink) ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                <i class="fas fa-map"></i> ดู Google Maps
            </a>
        </div>
        <?php endif; ?>

        <?php if (!empty($devices)): ?>
        <div class="section-title">อุปกรณ์ที่ใช้</div>
        <div class="mb-3">
            <table class="table table-sm table-bordered mt-2 device-table">
                <thead>
                    <tr><th>Action</th><th>ชื่ออุปกรณ์</th><th>จำนวน</th></tr>
                </thead>
                <tbody>
                <?php foreach ($devices as $d): ?>
                <tr>
                    <td class="device-<?= htmlspecialchars($d['action']) ?> fw-bold">
                        <?= ucfirst(htmlspecialchars($d['action'])) ?>
                    </td>
                    <td><?= htmlspecialchars($d['device_type']) ?></td>
                    <td><?= $d['qty'] ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <?php if (!empty($storeEquipment)): ?>
        <div class="section-title">อุปกรณ์ประจำสาขา</div>
        <div class="mb-3">
            <?php
            $eqGroups = [];
            foreach ($storeEquipment as $eq) { $eqGroups[$eq['group_name']][] = $eq; }
            foreach ($eqGroups as $gName => $items): ?>
                <div class="mb-2">
                    <span class="badge bg-dark"><?= htmlspecialchars($gName) ?></span>
                    <table class="table table-sm table-bordered mt-1 mb-0">
                        <thead class="table-light">
                            <tr><th>ประเภท</th><th>ยี่ห้อ/รุ่น</th><th>Serial</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td><?= htmlspecialchars($item['equipment_type']) ?></td>
                                <td><?= htmlspecialchars($item['brand_model'] ?? '') ?: '-' ?></td>
                                <td style="font-family:Consolas,monospace; font-size:0.85rem;"><?= htmlspecialchars($item['serial_number'] ?? '') ?: '-' ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <hr>

        <!-- Completion Form -->
        <form method="post" action="../work/end_work_save.php" id="endWorkForm" enctype="multipart/form-data">
            <?= csrfField() ?>
            <input type="hidden" name="work_id" value="<?= $job['id'] ?>">
            <input type="hidden" name="end_time" value="<?= date('Y-m-d H:i:s') ?>">

            <div class="section-title">วิธีแก้ไข / Solution</div>
            <div class="mb-3">
                <select name="solution" id="solutionSelect" class="form-select" required>
                    <option value="" disabled selected>-- เลือกวิธีแก้ไข --</option>
                    <option value="เปลี่ยนอุปกรณ์">เปลี่ยนอุปกรณ์</option>
                    <option value="ซ่อมอุปกรณ์">ซ่อมอุปกรณ์</option>
                    <option value="ติดตั้งใหม่">ติดตั้งใหม่</option>
                    <option value="ตั้งค่า / Config">ตั้งค่า / Config</option>
                    <option value="ซ่อมสาย / เดินสาย">ซ่อมสาย / เดินสาย</option>
                    <option value="อัปเดต Software">อัปเดต Software</option>
                    <option value="แก้ไขระบบเครือข่าย">แก้ไขระบบเครือข่าย</option>
                    <option value="ตรวจเช็ค / บำรุงรักษา">ตรวจเช็ค / บำรุงรักษา</option>
                    <option value="อื่นๆ">อื่นๆ</option>
                </select>
                <input type="text" name="solution_other" id="solutionOther" class="form-control mt-2" placeholder="ระบุวิธีแก้ไข..." style="display:none;">
            </div>

            <div class="section-title"><i class="fas fa-stamp me-1"></i> รูปใบงาน + ตราร้าน <span class="text-danger">*</span></div>
            <div class="photo-section required">
                <div class="section-label"><i class="fas fa-file-signature me-1"></i> ถ่ายรูปใบงานที่มีตราร้านปั๊ม</div>
                <div class="section-desc">ถ่ายรูปใบงานที่พนักงานเขียนแล้ว พร้อมตราปั๊มจากร้าน/สาขา (บังคับ อย่างน้อย 1 รูป)</div>
                <input type="file" name="stamp_photos[]" id="stampInput" class="form-control" accept="image/*" multiple>
                <small class="text-muted">ถ่ายรูป หรือเลือกจากคลัง</small>
                <div class="photo-preview" id="stampPreview"></div>
            </div>

            <div class="section-title"><i class="fas fa-tools me-1"></i> รูปงานที่แก้ไขเสร็จ <span class="text-muted fw-normal" style="font-size:0.8rem;">(ไม่บังคับ)</span></div>
            <div class="photo-section">
                <div class="section-label"><i class="fas fa-images me-1"></i> ถ่ายรูปอุปกรณ์/ฮาร์ดแวร์ที่แก้ไขเสร็จ</div>
                <div class="section-desc">ถ่ายรูปอุปกรณ์หรือฮาร์ดแวร์ที่ซ่อม/ติดตั้งเสร็จแล้ว</div>
                <input type="file" name="work_photos[]" id="photoInput" class="form-control" accept="image/*" multiple>
                <small class="text-muted">เลือกได้หลายรูป</small>
                <div class="photo-preview" id="photoPreview"></div>
            </div>

            <div class="d-grid gap-2 mt-4">
                <button type="submit" class="btn btn-danger btn-lg" onclick="return confirm('ยืนยันปิดงานที่ <?= htmlspecialchars($job['place_name']) ?>?')">
                    <i class="fas fa-check-circle"></i> ยืนยันปิดงาน - จบ Service
                </button>
                <a href="start_work.php" class="btn btn-outline-secondary">ยกเลิก</a>
            </div>
        </form>
    </div>
</div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/end-work.js?v=<?= filemtime(__DIR__ . '/../assets/js/end-work.js') ?>"></script>
</body>
</html>
