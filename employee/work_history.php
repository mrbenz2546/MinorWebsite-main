<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin','employee']);
require_once __DIR__ . '/../connect.php';
require_once __DIR__ . '/../repositories/EmployeeRepository.php';
require_once __DIR__ . '/../repositories/HistoryRepository.php';

$emp_id = $_SESSION['emp_id'] ?? '';
if (empty($emp_id)) {
    die('ไม่พบรหัสพนักงาน');
}

$empRepo  = new EmployeeRepository();
$histRepo = new HistoryRepository();

$empName = $empRepo->getFullName($emp_id);
$historyArr = $histRepo->getByEmployee($emp_id);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ประวัติงาน | IT Support</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/work-history.css">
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

<?php if (empty($historyArr)): ?>
    <div class="alert alert-light text-center">ยังไม่มีประวัติงาน</div>
<?php else: ?>
    <?php $i = 1; foreach ($historyArr as $row): ?>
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
    <?php endforeach; ?>
<?php endif; ?>

</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
