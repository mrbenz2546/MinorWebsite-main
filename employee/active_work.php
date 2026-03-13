<?php
require_once __DIR__ . '/_work_init.php';
$activeRows = enrichWorkRows($workRepo->getByEmployeeAndStatus($emp_id, 'active'), $workRepo, $mapRepo);
$pageTitle  = 'กำลังดำเนินการ';
$navIcon    = 'fas fa-tools';
?>
<!DOCTYPE html><html lang="th"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="<?= csrfToken() ?>">
<title><?= $pageTitle ?> | IT Support</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="../assets/css/start-work.css">
</head><body>
<div class="emp-navbar">
    <div class="nav-left"><i class="<?= $navIcon ?>"></i> <?= $pageTitle ?><small>Technician : <?= htmlspecialchars($empName) ?></small></div>
    <div class="nav-right">
        <a href="../employee_index.php"><i class="fas fa-home"></i> หน้าหลัก</a>
        <a href="../logout.php"><i class="fas fa-sign-out-alt"></i> ออก</a>
    </div>
</div>
<main class="container py-4">
<div class="section-title"><i class="fas fa-bolt text-primary"></i> กำลังดำเนินการ (<?= count($activeRows) ?>)</div>
<?php if (empty($activeRows)): ?>
    <div class="alert alert-light text-center">ไม่มีงานที่กำลังดำเนินการ</div>
<?php else: ?>
    <?php require __DIR__ . '/_card_active.php'; ?>
<?php endif; ?>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body></html>
