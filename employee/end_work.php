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

// ดึง map link
$mapLink = '';
if ($job['map_id']) {
    $mq = $conn->prepare("SELECT google_map_link FROM map WHERE id = ?");
    $mq->bind_param("i", $job['map_id']);
    $mq->execute();
    $mapRow = $mq->get_result()->fetch_assoc();
    $mapLink = $mapRow['google_map_link'] ?? '';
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
        .emp-navbar { background: #f5c518; padding: 10px 24px; display: flex; justify-content: space-between; align-items: center; }
        .emp-navbar .nav-left { font-weight: 700; color: #333; }
        .emp-navbar .nav-right a { color: #333; text-decoration: none; margin-left: 16px; }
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
        <div class="row g-3 mb-4">
            <div class="col-4">
                <div class="time-box">
                    <div class="time-label">เช็คอิน</div>
                    <div class="time-value"><?= date('H:i', $startTs) ?></div>
                    <div class="time-label"><?= date('d/m/Y', $startTs) ?></div>
                </div>
            </div>
            <div class="col-4">
                <div class="time-box">
                    <div class="time-label">เวลาปิดงาน</div>
                    <div class="time-value"><?= date('H:i') ?></div>
                    <div class="time-label"><?= date('d/m/Y') ?></div>
                </div>
            </div>
            <div class="col-4">
                <div class="duration-box">
                    <div class="time-label">ระยะเวลารวม</div>
                    <div class="time-value"><?= $hours ?>:<?= str_pad($mins, 2, '0', STR_PAD_LEFT) ?></div>
                    <div class="time-label">ชั่วโมง:นาที</div>
                </div>
            </div>
        </div>

        <!-- Info -->
        <div class="row mb-3">
            <div class="col-sm-6">
                <strong>พนักงาน:</strong> <?= htmlspecialchars($job['full_name']) ?>
            </div>
            <div class="col-sm-6">
                <strong>รหัส:</strong> <?= htmlspecialchars($job['emp_id']) ?>
            </div>
        </div>

        <?php if (!empty($job['job_detail'])): ?>
        <div class="mb-3">
            <strong>รายละเอียดงาน:</strong>
            <div class="bg-light p-2 rounded"><?= nl2br(htmlspecialchars($job['job_detail'])) ?></div>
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
        <div class="mb-3">
            <strong><i class="fas fa-tools"></i> อุปกรณ์ที่ใช้:</strong>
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

        <hr>

        <!-- Completion Form -->
        <form method="post" action="../work/end_work_save.php" id="endWorkForm">
            <input type="hidden" name="work_id" value="<?= $job['id'] ?>">
            <input type="hidden" name="end_time" value="<?= date('Y-m-d H:i:s') ?>">

            <div class="mb-3">
                <label class="form-label fw-bold"><i class="fas fa-pen"></i> สรุปการทำงาน (ถ้ามี)</label>
                <textarea name="completion_notes" class="form-control" rows="3" placeholder="เช่น เปลี่ยน Router สำเร็จ, ติดตั้ง Access Point เสร็จ, ซ่อมสาย LAN..."></textarea>
            </div>

            <div class="d-grid gap-2">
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
</body>
</html>
