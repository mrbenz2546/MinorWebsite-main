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
           w.place_name, w.map_id, w.priority, w.category, w.note
    FROM work w
    WHERE w.emp_id = ? AND w.status = 'planned'
    ORDER BY FIELD(w.priority,'critical','high','normal','low'), w.start_time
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
    // ดึง map link + contact
    if ($r['map_id']) {
        $mq = $conn->prepare("SELECT google_map_link, contact_name, contact_phone FROM map WHERE id = ?");
        $mq->bind_param("i", $r['map_id']);
        $mq->execute();
        $mapRow = $mq->get_result()->fetch_assoc();
        $r['map_link'] = $mapRow['google_map_link'] ?? '';
        $r['contact_name'] = $mapRow['contact_name'] ?? '';
        $r['contact_phone'] = $mapRow['contact_phone'] ?? '';
        // ดึงอุปกรณ์ประจำสาขา
        $eqStmt = $conn->prepare("SELECT group_name, equipment_type, brand_model FROM store_equipment WHERE map_id = ? AND status = 'active' ORDER BY group_name, sort_order, id");
        $eqStmt->bind_param("i", $r['map_id']);
        $eqStmt->execute();
        $r['store_equipment'] = $eqStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    } else {
        $r['map_link'] = '';
        $r['contact_name'] = '';
        $r['contact_phone'] = '';
        $r['store_equipment'] = [];
    }
    $plannedRows[] = $r;
}

// ดึงงาน active พร้อมอุปกรณ์
$stmt2 = $conn->prepare("
    SELECT w.id AS work_id, w.start_time, w.job_detail,
           w.place_name, w.map_id, w.priority, w.category, w.note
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
        $mq = $conn->prepare("SELECT google_map_link, contact_name, contact_phone FROM map WHERE id = ?");
        $mq->bind_param("i", $r['map_id']);
        $mq->execute();
        $mapRow = $mq->get_result()->fetch_assoc();
        $r['map_link'] = $mapRow['google_map_link'] ?? '';
        $r['contact_name'] = $mapRow['contact_name'] ?? '';
        $r['contact_phone'] = $mapRow['contact_phone'] ?? '';
        // ดึงอุปกรณ์ประจำสาขา
        $eqStmt = $conn->prepare("SELECT group_name, equipment_type, brand_model FROM store_equipment WHERE map_id = ? AND status = 'active' ORDER BY group_name, sort_order, id");
        $eqStmt->bind_param("i", $r['map_id']);
        $eqStmt->execute();
        $r['store_equipment'] = $eqStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    } else {
        $r['map_link'] = '';
        $r['contact_name'] = '';
        $r['contact_phone'] = '';
        $r['store_equipment'] = [];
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
        .emp-navbar { background: linear-gradient(135deg, #1e3a5f, #2c5f8a); padding: 14px 24px; display: flex; justify-content: space-between; align-items: center; }
        .emp-navbar .nav-left { font-weight: 700; color: #fff; }
        .emp-navbar .nav-left small { font-weight: 400; display: block; font-size: 0.85rem; opacity: 0.8; }
        .emp-navbar .nav-right a { color: rgba(255,255,255,0.85); text-decoration: none; margin-left: 16px; transition: color 0.2s; }
        .emp-navbar .nav-right a:hover { color: #fff; }
        .work-card { border-radius: 12px; border: 1px solid #e0e0e0; margin-bottom: 16px; overflow: hidden; }
        .work-card .card-header { font-weight: 600; }
        .device-badge { display: inline-block; padding: 3px 10px; border-radius: 20px; font-size: 0.8rem; margin: 2px; }
        .device-spare { background: #d4edda; color: #155724; }
        .device-replace { background: #fff3cd; color: #856404; }
        .device-return { background: #f8d7da; color: #721c24; }
        .time-display { font-size: 1.4rem; font-weight: 700; color: #333; }
        .section-title { font-size: 1.1rem; font-weight: 700; padding: 12px 0; border-bottom: 2px solid #f5c518; margin-bottom: 16px; }
        .contact-box { background: #f0f7ff; padding: 10px 14px; border-radius: 8px; border-left: 3px solid #3b82f6; margin-bottom: 8px; }
        .contact-box a { text-decoration: none; }
        .info-tags { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 10px; }
        .admin-note { background: #fffbeb; border: 1px solid #f6ad55; border-radius: 8px; padding: 10px 14px; margin-bottom: 10px; font-size: 0.88rem; }
        .admin-note .note-label { font-weight: 700; color: #c05621; font-size: 0.8rem; }
        .priority-critical { border-left: 4px solid #e53e3e !important; }
        .priority-high { border-left: 4px solid #ed8936 !important; }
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
<?php $pClass = ($row['priority'] ?? '') === 'critical' ? 'priority-critical' : (($row['priority'] ?? '') === 'high' ? 'priority-high' : ''); ?>
<div class="work-card card border-primary <?= $pClass ?>">
    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
        <span><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($row['place_name']) ?></span>
        <div class="d-flex gap-2 align-items-center">
            <?= priorityBadge($row['priority'] ?? 'normal') ?>
            <span class="badge bg-light text-primary">Active</span>
        </div>
    </div>
    <div class="card-body">
        <!-- Priority / Category Tags -->
        <div class="info-tags">
            <?= priorityBadge($row['priority'] ?? 'normal') ?>
            <?php if (!empty($row['category'])): ?>
                <?= categoryBadge($row['category']) ?>
            <?php endif; ?>
        </div>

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
            <strong><i class="fas fa-clipboard-list me-1"></i>รายละเอียดงาน:</strong>
            <div class="bg-light p-2 rounded"><?= nl2br(htmlspecialchars($row['job_detail'])) ?></div>
        </div>
        <?php endif; ?>

        <?php if (!empty($row['note'])): ?>
        <div class="admin-note">
            <div class="note-label"><i class="fas fa-sticky-note me-1"></i>หมายเหตุจากแอดมิน</div>
            <?= nl2br(htmlspecialchars($row['note'])) ?>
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

        <?php if (!empty($row['contact_name']) || !empty($row['contact_phone'])): ?>
        <div class="contact-box mb-2">
            <small class="text-muted"><i class="fas fa-address-book"></i> ติดต่อสาขา</small>
            <?php if ($row['contact_name']): ?>
                <div class="fw-bold"><?= htmlspecialchars($row['contact_name']) ?></div>
            <?php endif; ?>
            <?php if ($row['contact_phone']): ?>
                <a href="tel:<?= htmlspecialchars($row['contact_phone']) ?>" class="btn btn-sm btn-primary mt-1">
                    <i class="fas fa-phone"></i> <?= htmlspecialchars($row['contact_phone']) ?>
                </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if (!empty($row['store_equipment'])): ?>
        <div class="mb-2">
            <button class="btn btn-sm btn-outline-info w-100" type="button" data-bs-toggle="collapse" data-bs-target="#equip-a-<?= $row['work_id'] ?>">
                <i class="fas fa-desktop"></i> อุปกรณ์ประจำสาขา (<?= count($row['store_equipment']) ?>)
            </button>
            <div class="collapse mt-1" id="equip-a-<?= $row['work_id'] ?>">
                <div class="card card-body p-2 small bg-light">
                    <?php
                    $groups = [];
                    foreach ($row['store_equipment'] as $eq) { $groups[$eq['group_name']][] = $eq; }
                    foreach ($groups as $gName => $items): ?>
                        <div class="fw-bold text-dark"><i class="fas fa-layer-group me-1"></i><?= htmlspecialchars($gName) ?></div>
                        <ul class="mb-1 ps-3">
                        <?php foreach ($items as $item): ?>
                            <li><?= htmlspecialchars($item['equipment_type']) ?>
                                <?php if ($item['brand_model']): ?>
                                    <span class="text-muted">- <?= htmlspecialchars($item['brand_model']) ?></span>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                        </ul>
                    <?php endforeach; ?>
                </div>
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
<?php
    $pClass2 = ($row['priority'] ?? '') === 'critical' ? 'priority-critical' : (($row['priority'] ?? '') === 'high' ? 'priority-high' : '');
    $headerBg = ($row['priority'] ?? '') === 'critical' ? 'bg-danger text-white' : (($row['priority'] ?? '') === 'high' ? 'bg-warning text-dark' : 'bg-warning text-dark');
?>
<div class="work-card card <?= $pClass2 ?>">
    <div class="card-header <?= $headerBg ?> d-flex justify-content-between align-items-center">
        <span><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($row['place_name']) ?></span>
        <div class="d-flex gap-2 align-items-center">
            <?= priorityBadge($row['priority'] ?? 'normal') ?>
            <span class="badge bg-dark">รอเริ่ม</span>
        </div>
    </div>
    <div class="card-body">
        <!-- Priority / Category Tags -->
        <div class="info-tags">
            <?= priorityBadge($row['priority'] ?? 'normal') ?>
            <?php if (!empty($row['category'])): ?>
                <?= categoryBadge($row['category']) ?>
            <?php endif; ?>
        </div>

        <?php if ($row['start_time']): ?>
        <div class="mb-2">
            <small class="text-muted"><i class="fas fa-calendar-alt me-1"></i>กำหนดเวลา</small>
            <div><strong><?= date('d/m/Y H:i', strtotime($row['start_time'])) ?></strong></div>
        </div>
        <?php endif; ?>

        <?php if (!empty($row['job_detail'])): ?>
        <div class="mb-2">
            <strong><i class="fas fa-clipboard-list me-1"></i>รายละเอียด:</strong>
            <div class="bg-light p-2 rounded mt-1"><?= nl2br(htmlspecialchars($row['job_detail'])) ?></div>
        </div>
        <?php endif; ?>

        <?php if (!empty($row['note'])): ?>
        <div class="admin-note">
            <div class="note-label"><i class="fas fa-sticky-note me-1"></i>หมายเหตุจากแอดมิน</div>
            <?= nl2br(htmlspecialchars($row['note'])) ?>
        </div>
        <?php endif; ?>

        <?php if (!empty($row['devices'])): ?>
        <div class="mb-2">
            <strong><i class="fas fa-toolbox me-1"></i>อุปกรณ์ที่เตรียมไป:</strong>
            <div class="mt-1">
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

        <?php if (!empty($row['contact_name']) || !empty($row['contact_phone'])): ?>
        <div class="contact-box mb-2">
            <small class="text-muted"><i class="fas fa-address-book"></i> ติดต่อสาขา</small>
            <?php if ($row['contact_name']): ?>
                <div class="fw-bold"><?= htmlspecialchars($row['contact_name']) ?></div>
            <?php endif; ?>
            <?php if ($row['contact_phone']): ?>
                <a href="tel:<?= htmlspecialchars($row['contact_phone']) ?>" class="btn btn-sm btn-outline-primary mt-1">
                    <i class="fas fa-phone"></i> <?= htmlspecialchars($row['contact_phone']) ?>
                </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if (!empty($row['store_equipment'])): ?>
        <div class="mb-2">
            <button class="btn btn-sm btn-outline-info w-100" type="button" data-bs-toggle="collapse" data-bs-target="#equip-p-<?= $row['work_id'] ?>">
                <i class="fas fa-desktop"></i> อุปกรณ์ประจำสาขา (<?= count($row['store_equipment']) ?>)
            </button>
            <div class="collapse mt-1" id="equip-p-<?= $row['work_id'] ?>">
                <div class="card card-body p-2 small bg-light">
                    <?php
                    $groups = [];
                    foreach ($row['store_equipment'] as $eq) { $groups[$eq['group_name']][] = $eq; }
                    foreach ($groups as $gName => $items): ?>
                        <div class="fw-bold text-dark"><i class="fas fa-layer-group me-1"></i><?= htmlspecialchars($gName) ?></div>
                        <ul class="mb-1 ps-3">
                        <?php foreach ($items as $item): ?>
                            <li><?= htmlspecialchars($item['equipment_type']) ?>
                                <?php if ($item['brand_model']): ?>
                                    <span class="text-muted">- <?= htmlspecialchars($item['brand_model']) ?></span>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                        </ul>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($row['map_link'])): ?>
        <a href="<?= htmlspecialchars($row['map_link']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary mb-2">
            <i class="fas fa-map"></i> ดูแผนที่
        </a>
        <?php endif; ?>

        <div class="mt-2">
            <button class="btn btn-success w-100" onclick="openCheckinModal(<?= $row['work_id'] ?>, '<?= htmlspecialchars(addslashes($row['place_name'])) ?>')">
                <i class="fas fa-camera me-1"></i> เช็คอิน - เริ่มงาน
            </button>
        </div>
    </div>
</div>
<?php endforeach; ?>
<?php endif; ?>

</main>

<!-- ===== Modal เช็คอิน ถ่ายรูป ===== -->
<div class="modal fade" id="checkinModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:16px; overflow:hidden;">
            <div class="modal-header" style="background:linear-gradient(135deg,#22c55e,#16a34a); color:#fff;">
                <h6 class="modal-title mb-0"><i class="fas fa-camera me-2"></i>เช็คอิน - ถ่ายรูปยืนยัน</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="checkinWorkId">
                <div class="text-center mb-3">
                    <div id="checkinPlaceName" class="fw-bold" style="font-size:1.1rem;"></div>
                    <small class="text-muted">ถ่ายรูปเพื่อยืนยันว่าถึงสถานที่แล้ว</small>
                </div>

                <!-- Camera capture -->
                <div class="text-center mb-3">
                    <label for="checkinPhoto" class="d-block" id="photoLabel" style="cursor:pointer;">
                        <div id="photoPlaceholder" style="width:100%; max-width:320px; height:220px; margin:0 auto; border:3px dashed #ccc; border-radius:12px; display:flex; flex-direction:column; align-items:center; justify-content:center; background:#f8f9fa; transition: all 0.2s;">
                            <i class="fas fa-camera fa-3x text-muted mb-2"></i>
                            <span class="text-muted fw-bold">กดเพื่อถ่ายรูป</span>
                            <small class="text-muted">หรือเลือกจากแกลเลอรี</small>
                        </div>
                        <img id="photoPreview" src="" alt="" style="display:none; width:100%; max-width:320px; max-height:300px; object-fit:cover; border-radius:12px; margin:0 auto; border:3px solid #22c55e;">
                    </label>
                    <input type="file" id="checkinPhoto" accept="image/*" capture="environment" style="display:none;" onchange="previewPhoto(this)">
                </div>

                <div id="checkinError" class="alert alert-warning small" style="display:none;">
                    <i class="fas fa-exclamation-triangle me-1"></i> กรุณาถ่ายรูปก่อนเช็คอิน
                </div>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                <button type="button" class="btn btn-success px-4" id="btnConfirmCheckin" onclick="submitCheckin()">
                    <i class="fas fa-check-circle me-1"></i> ยืนยันเช็คอิน
                </button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const checkinModal = new bootstrap.Modal(document.getElementById('checkinModal'));

function openCheckinModal(workId, placeName) {
    document.getElementById('checkinWorkId').value = workId;
    document.getElementById('checkinPlaceName').textContent = placeName;
    document.getElementById('checkinPhoto').value = '';
    document.getElementById('photoPreview').style.display = 'none';
    document.getElementById('photoPlaceholder').style.display = 'flex';
    document.getElementById('checkinError').style.display = 'none';
    document.getElementById('btnConfirmCheckin').disabled = false;
    checkinModal.show();
}

function previewPhoto(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('photoPreview').src = e.target.result;
            document.getElementById('photoPreview').style.display = 'block';
            document.getElementById('photoPlaceholder').style.display = 'none';
            document.getElementById('checkinError').style.display = 'none';
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function submitCheckin() {
    const workId = document.getElementById('checkinWorkId').value;
    const fileInput = document.getElementById('checkinPhoto');

    if (!fileInput.files || !fileInput.files[0]) {
        document.getElementById('checkinError').style.display = 'block';
        return;
    }

    const btn = document.getElementById('btnConfirmCheckin');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> กำลังอัปโหลด...';

    const formData = new FormData();
    formData.append('work_id', workId);
    formData.append('checkin_photo', fileInput.files[0]);

    fetch('../work/start_work.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(data => {
        if (data.ok) {
            checkinModal.hide();
            // Show success briefly then redirect
            document.body.innerHTML = '<div style="display:flex;align-items:center;justify-content:center;height:100vh;flex-direction:column;background:#f0fdf4;"><i class="fas fa-check-circle fa-4x text-success mb-3"></i><h4 class="text-success">เช็คอินสำเร็จ!</h4><p class="text-muted">' + data.msg + '</p></div>';
            setTimeout(() => { window.location.href = '../employee_index.php'; }, 1500);
        } else {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-check-circle me-1"></i> ยืนยันเช็คอิน';
            alert(data.msg || 'เกิดข้อผิดพลาด');
        }
    })
    .catch(() => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-check-circle me-1"></i> ยืนยันเช็คอิน';
        alert('เกิดข้อผิดพลาดในการเชื่อมต่อ');
    });
}
</script>
</body>
</html>
