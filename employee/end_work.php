<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin','employee']);
require_once __DIR__ . '/../connect.php';

$work_id = $_GET['work_id'] ?? '';
if (empty($work_id)) {
    die('ไม่พบรหัสงาน');
}

// ดึงข้อมูลงาน
$stmt = $conn->prepare("
    SELECT w.*, ei.full_name
    FROM work w
    JOIN employee_info ei ON w.emp_id = ei.emp_id
    WHERE w.id = ? AND w.status = 'active'
");
$stmt->bind_param("i", $work_id);
$stmt->execute();
$job = $stmt->get_result()->fetch_assoc();

if (!$job) {
    die('ไม่พบงานนี้หรือถูกปิดแล้ว');
}

// ดึงอุปกรณ์
$dStmt = $conn->prepare("SELECT * FROM work_devices WHERE work_id = ?");
$dStmt->bind_param("i", $work_id);
$dStmt->execute();
$devices = $dStmt->get_result()->fetch_all(MYSQLI_ASSOC);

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
    $mq = $conn->prepare("SELECT google_map_link, contact_name, contact_phone FROM map WHERE id = ?");
    $mq->bind_param("i", $job['map_id']);
    $mq->execute();
    $mapRow = $mq->get_result()->fetch_assoc();
    $mapLink = $mapRow['google_map_link'] ?? '';
    $contactName = $mapRow['contact_name'] ?? '';
    $contactPhone = $mapRow['contact_phone'] ?? '';
}

// ดึงอุปกรณ์ประจำสาขา
$storeEquipment = [];
if ($job['map_id']) {
    $eqStmt = $conn->prepare("SELECT group_name, equipment_type, brand_model, serial_number FROM store_equipment WHERE map_id = ? AND status = 'active' ORDER BY group_name, sort_order, id");
    $eqStmt->bind_param("i", $job['map_id']);
    $eqStmt->execute();
    $storeEquipment = $eqStmt->get_result()->fetch_all(MYSQLI_ASSOC);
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
    <style>
        .emp-navbar { background: linear-gradient(135deg, #1e3a5f, #2c5f8a); padding: 14px 24px; display: flex; justify-content: space-between; align-items: center; }
        .emp-navbar .nav-left { font-weight: 700; color: #fff; }
        .emp-navbar .nav-right a { color: rgba(255,255,255,0.85); text-decoration: none; margin-left: 16px; transition: color 0.2s; }
        .emp-navbar .nav-right a:hover { color: #fff; }
        .close-card { border-radius: 16px; overflow: hidden; box-shadow: 0 2px 12px rgba(0,0,0,0.08); }
        .time-box { background: #f8f9fa; border-radius: 12px; padding: 20px; text-align: center; }
        .time-box .time-value { font-size: 2rem; font-weight: 700; }
        .time-box .time-label { font-size: 0.85rem; color: #666; }
        .duration-box { background: #e8f5e9; border-radius: 12px; padding: 20px; text-align: center; }
        .duration-box .time-value { font-size: 2rem; font-weight: 700; color: #2e7d32; }
        .device-table th { background: #f5f5f5; }
        .device-spare { color: #155724; }
        .device-replace { color: #856404; }
        .device-return { color: #721c24; }
        .photo-preview { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 10px; }
        .photo-preview .preview-item { position: relative; width: 100px; height: 100px; border-radius: 8px; overflow: hidden; border: 2px solid #dee2e6; }
        .photo-preview .preview-item img { width: 100%; height: 100%; object-fit: cover; }
        .photo-preview .preview-item .remove-btn { position: absolute; top: 2px; right: 2px; background: rgba(220,53,69,0.9); color: #fff; border: none; border-radius: 50%; width: 22px; height: 22px; font-size: 12px; cursor: pointer; line-height: 1; }
        .section-title { font-weight: 700; font-size: 1rem; color: #333; border-left: 4px solid #dc3545; padding-left: 10px; margin-bottom: 12px; }

        /* Photo upload sections */
        .photo-section { border: 2px dashed #dee2e6; border-radius: 12px; padding: 16px; margin-bottom: 16px; transition: border-color 0.2s; }
        .photo-section:hover { border-color: #adb5bd; }
        .photo-section.required { border-color: #dee2e6; background: #fff; }
        .photo-section.required .section-label { color: #333; }
        .photo-section .section-label { font-weight: 700; font-size: 0.95rem; margin-bottom: 8px; }
        .photo-section .section-desc { font-size: 0.82rem; color: #666; margin-bottom: 10px; }
    </style>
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
    <!-- Header -->
    <div class="card-header bg-danger text-white py-3">
        <h5 class="mb-0"><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($job['place_name']) ?></h5>
    </div>

    <div class="card-body">
        <!-- Timeline -->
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

        <!-- Employee Info -->
        <div class="section-title">ข้อมูลพนักงาน</div>
        <div class="row mb-3">
            <div class="col-sm-6">
                <strong>พนักงาน:</strong> <?= htmlspecialchars($job['full_name']) ?>
            </div>
            <div class="col-sm-6">
                <strong>รหัส:</strong> <?= htmlspecialchars($job['emp_id']) ?>
            </div>
        </div>

        <!-- Priority / Category / Note from Planning -->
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

        <!-- Devices -->
        <?php if (!empty($devices)): ?>
        <div class="section-title">อุปกรณ์ที่ใช้</div>
        <div class="mb-3">
            <table class="table table-sm table-bordered mt-2 device-table">
                <thead>
                    <tr><th>Action</th><th>ประเภท</th><th>ชื่อ</th><th>จำนวน</th><th>หมายเหตุ</th></tr>
                </thead>
                <tbody>
                <?php foreach ($devices as $d): ?>
                <tr>
                    <td class="device-<?= htmlspecialchars($d['action']) ?> fw-bold">
                        <?= ucfirst(htmlspecialchars($d['action'])) ?>
                    </td>
                    <td><?= htmlspecialchars($d['device_type']) ?></td>
                    <td><?= htmlspecialchars($d['device_name'] ?? '-') ?></td>
                    <td><?= $d['qty'] ?></td>
                    <td><?= htmlspecialchars($d['note'] ?? '-') ?></td>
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
            <input type="hidden" name="work_id" value="<?= $job['id'] ?>">
            <input type="hidden" name="end_time" value="<?= date('Y-m-d H:i:s') ?>">

            <!-- Solution -->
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

            <!-- Photo Section 1: ใบงาน + ตราร้าน (บังคับ) -->
            <div class="section-title"><i class="fas fa-stamp me-1"></i> รูปใบงาน + ตราร้าน <span class="text-danger">*</span></div>
            <div class="photo-section required">
                <div class="section-label"><i class="fas fa-file-signature me-1"></i> ถ่ายรูปใบงานที่มีตราร้านปั๊ม</div>
                <div class="section-desc">ถ่ายรูปใบงานที่พนักงานเขียนแล้ว พร้อมตราปั๊มจากร้าน/สาขา (บังคับ อย่างน้อย 1 รูป)</div>
                <input type="file" name="stamp_photos[]" id="stampInput" class="form-control" accept="image/jpeg,image/png,image/*" capture="environment">
                <small class="text-muted">ถ่ายรูป หรือเลือกจากคลัง</small>
                <div class="photo-preview" id="stampPreview"></div>
            </div>

            <!-- Photo Section 2: รูปงานที่แก้ไขเสร็จ (ไม่บังคับ) -->
            <div class="section-title"><i class="fas fa-tools me-1"></i> รูปงานที่แก้ไขเสร็จ <span class="text-muted fw-normal" style="font-size:0.8rem;">(ไม่บังคับ)</span></div>
            <div class="photo-section">
                <div class="section-label"><i class="fas fa-images me-1"></i> ถ่ายรูปอุปกรณ์/ฮาร์ดแวร์ที่แก้ไขเสร็จ</div>
                <div class="section-desc">ถ่ายรูปอุปกรณ์หรือฮาร์ดแวร์ที่ซ่อม/ติดตั้งเสร็จแล้ว</div>
                <input type="file" name="work_photos[]" id="photoInput" class="form-control" accept="image/jpeg,image/png,image/*" capture="environment" multiple>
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
<script>
// === Solution: show text input when "อื่นๆ" selected ===
const solutionSelect = document.getElementById('solutionSelect');
const solutionOther = document.getElementById('solutionOther');

solutionSelect.addEventListener('change', function() {
    if (this.value === 'อื่นๆ') {
        solutionOther.style.display = '';
        solutionOther.required = true;
        solutionOther.focus();
    } else {
        solutionOther.style.display = 'none';
        solutionOther.required = false;
        solutionOther.value = '';
    }
});

// === Section 1: Stamp Photo (required) ===
const stampInput = document.getElementById('stampInput');
const stampPreview = document.getElementById('stampPreview');

stampInput.addEventListener('change', function() {
    stampPreview.innerHTML = '';
    const files = Array.from(this.files);
    if (files.length === 0) return;

    const reader = new FileReader();
    reader.onload = function(e) {
        const item = document.createElement('div');
        item.className = 'preview-item';
        item.innerHTML = '<img src="' + e.target.result + '" alt="stamp">';
        const removeBtn = document.createElement('button');
        removeBtn.type = 'button';
        removeBtn.className = 'remove-btn';
        removeBtn.innerHTML = '&times;';
        removeBtn.onclick = function() {
            stampInput.value = '';
            stampPreview.innerHTML = '';
        };
        item.appendChild(removeBtn);
        stampPreview.appendChild(item);
    };
    reader.readAsDataURL(files[0]);
});

// === Section 2: Work Photos (optional) ===
const photoInput = document.getElementById('photoInput');
const photoPreview = document.getElementById('photoPreview');
let workFiles = [];

photoInput.addEventListener('change', function() {
    photoPreview.innerHTML = '';
    workFiles = Array.from(this.files);
    renderWorkPreviews();
});

function renderWorkPreviews() {
    photoPreview.innerHTML = '';
    workFiles.forEach(function(file, idx) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const item = document.createElement('div');
            item.className = 'preview-item';
            item.innerHTML = '<img src="' + e.target.result + '" alt="preview">';
            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'remove-btn';
            removeBtn.innerHTML = '&times;';
            removeBtn.onclick = function() {
                workFiles.splice(idx, 1);
                updateWorkInput();
                renderWorkPreviews();
            };
            item.appendChild(removeBtn);
            photoPreview.appendChild(item);
        };
        reader.readAsDataURL(file);
    });
}

function updateWorkInput() {
    const dt = new DataTransfer();
    workFiles.forEach(function(f) { dt.items.add(f); });
    photoInput.files = dt.files;
}

// === Form Validation: stamp photo is required ===
document.getElementById('endWorkForm').addEventListener('submit', function(e) {
    const stampFiles = stampInput.files;
    if (!stampFiles || stampFiles.length === 0) {
        e.preventDefault();
        alert('กรุณาถ่ายรูปใบงาน + ตราร้าน ก่อนปิดงาน');
        stampInput.focus();
        return false;
    }
});
</script>
</body>
</html>
