<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin','employee']);
require_once __DIR__ . '/../connect.php';

$emp_id = $_SESSION['emp_id'] ?? '';
if (empty($emp_id)) {
    die('ไม่พบรหัสพนักงาน');
}

$empStmt = $conn->prepare("SELECT full_name FROM employee_info WHERE emp_id = ?");
$empStmt->bind_param("s", $emp_id);
$empStmt->execute();
$empInfo = $empStmt->get_result()->fetch_assoc();
$empName = $empInfo['full_name'] ?? '';

// ดึงประวัติงานของพนักงานคนนี้
$hStmt = $conn->prepare("SELECT * FROM history WHERE emp_id = ? ORDER BY end_time DESC LIMIT 50");
$hStmt->bind_param("s", $emp_id);
$hStmt->execute();
$history = $hStmt->get_result();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ประวัติงาน | IT Support</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .emp-navbar { background: linear-gradient(135deg, #1e3a5f, #2c5f8a); padding: 14px 24px; display: flex; justify-content: space-between; align-items: center; }
        .emp-navbar .nav-left { font-weight: 700; color: #fff; }
        .emp-navbar .nav-left small { font-weight: 400; display: block; font-size: 0.85rem; opacity: 0.8; }
        .emp-navbar .nav-right a { color: rgba(255,255,255,0.85); text-decoration: none; margin-left: 16px; transition: color 0.2s; }
        .emp-navbar .nav-right a:hover { color: #fff; }
        .history-card { border-radius: 10px; border: 1px solid #e0e0e0; margin-bottom: 12px; }
        .history-card .card-body { padding: 16px; }
        .time-range { font-size: 0.85rem; color: #666; }
        .duration-badge { background: #e8f5e9; color: #2e7d32; padding: 2px 10px; border-radius: 12px; font-size: 0.8rem; font-weight: 600; }
    </style>
</head>
<body>

<div class="emp-navbar">
    <div class="nav-left">
        <i class="fas fa-history"></i> ประวัติงาน
        <small>Technician : <?= htmlspecialchars($empName) ?></small>
    </div>
    <div class="nav-right">
        <a href="../employee_index.php"><i class="fas fa-home"></i> หน้าหลัก</a>
        <a href="../logout.php"><i class="fas fa-sign-out-alt"></i> ออก</a>
    </div>
</div>

<main class="container py-4">

<?php if ($history->num_rows == 0): ?>
    <div class="alert alert-light text-center">ยังไม่มีประวัติงาน</div>
<?php else: ?>
    <?php $i = 1; while ($row = $history->fetch_assoc()):
        $diffSec = strtotime($row['end_time']) - strtotime($row['start_time']);
        $dH = floor($diffSec / 3600);
        $dM = floor(($diffSec % 3600) / 60);
    ?>
    <div class="history-card card">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <strong>#<?= $i++ ?></strong>
                    <span class="ms-2"><i class="fas fa-map-marker-alt text-danger"></i> <?= htmlspecialchars($row['place_name']) ?></span>
                    <?= priorityBadge($row['priority'] ?? 'normal') ?>
                    <?php if (!empty($row['category'])): ?>
                        <?= categoryBadge($row['category']) ?>
                    <?php endif; ?>
                </div>
                <span class="duration-badge"><?= $dH ?>ชม. <?= $dM ?>น.</span>
            </div>
            <div class="time-range mt-1">
                <i class="fas fa-clock"></i>
                <?= date('d/m/Y H:i', strtotime($row['start_time'])) ?> - <?= date('H:i', strtotime($row['end_time'])) ?>
            </div>
            <?php if (!empty($row['solution'])): ?>
            <div class="mt-1 small"><strong class="text-primary">Solution:</strong> <?= htmlspecialchars(mb_substr($row['solution'], 0, 80, 'UTF-8')) ?><?= mb_strlen($row['solution'], 'UTF-8') > 80 ? '...' : '' ?></div>
            <?php endif; ?>
            <div class="mt-2">
                <a href="work_history_detail.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-dark">
                    <i class="fas fa-eye"></i> ดูรายละเอียด
                </a>
            </div>
        </div>
    </div>
    <?php endwhile; ?>
<?php endif; ?>

</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
