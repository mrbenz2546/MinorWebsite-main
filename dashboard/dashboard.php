<?php
// ========== Dashboard ==========
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../connect.php';
require_once __DIR__ . '/../services/DashboardService.php';

$pageTitle = 'Dashboard';
$pageCss   = ['dashboard.css'];
require_once __DIR__ . '/../layout/header.php';

// ========== ดึงข้อมูลผ่าน Service ==========
$dashService = new DashboardService();
$stats       = $dashService->getSummary();

$workActive  = $stats['work_active'];
$workPlanned = $stats['work_planned'];
$workToday   = $stats['work_today'];
$empTotal    = $stats['emp_total'];
$empFree     = $stats['emp_free'];
$empBusy     = $stats['emp_busy'];
?>

<main class="container-fluid py-3" style="max-width:1400px;">

<!-- ===== Header ===== -->
<div class="content-header d-flex justify-content-between align-items-center mb-3">
    <div>
        <h3><i class="fas fa-tachometer-alt"></i> Dashboard</h3>
    </div>
    <nav>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/index.php" class="text-decoration-none">Home</a></li>
            <li class="breadcrumb-item active">Dashboard</li>
        </ol>
    </nav>
</div>

<!-- ===== Stat Boxes Row ===== -->
<div class="row g-3 mb-4">
    <div class="col-lg-3 col-sm-6">
        <div class="small-box" style="background: linear-gradient(135deg, #3b82f6, #2563eb);">
            <div class="inner">
                <h3><?= $workActive ?></h3>
                <p>เเผนงานอยู่ในระหว่างดำเนินการ</p>
            </div>
            <i class="fas fa-tools icon"></i>
            <a href="<?= BASE_URL ?>/planning.php?view=today" class="footer-link">
                ดูรายละเอียด <i class="fas fa-arrow-circle-right"></i>
            </a>
        </div>
    </div>
    <div class="col-lg-3 col-sm-6">
        <div class="small-box" style="background: linear-gradient(135deg, #f59e0b, #d97706);">
            <div class="inner">
                <h3><?= $workPlanned ?></h3>
                <p>แผนงานรอเริ่ม</p>
            </div>
            <i class="fas fa-clipboard-list icon"></i>
            <a href="<?= BASE_URL ?>/planning.php" class="footer-link">
                ดูรายละเอียด <i class="fas fa-arrow-circle-right"></i>
            </a>
        </div>
    </div>
    <div class="col-lg-3 col-sm-6">
        <div class="small-box" style="background: linear-gradient(135deg, #22c55e, #16a34a);">
            <div class="inner">
                <h3><?= $workToday ?></h3>
                <p>งานเสร็จวันนี้</p>
            </div>
            <i class="fas fa-check-circle icon"></i>
            <a href="<?= BASE_URL ?>/history/history.php" class="footer-link">
                ดูรายละเอียด <i class="fas fa-arrow-circle-right"></i>
            </a>
        </div>
    </div>
    <div class="col-lg-3 col-sm-6">
        <div class="small-box" style="background: linear-gradient(135deg, #ef4444, #dc2626);">
            <div class="inner">
                <h3><?= $empTotal ?></h3>
                <p>พนักงานทั้งหมด</p>
            </div>
            <i class="fas fa-users icon"></i>
            <a href="<?= BASE_URL ?>/employee/employee_index.php" class="footer-link">
                ดูรายละเอียด <i class="fas fa-arrow-circle-right"></i>
            </a>
        </div>
    </div>
</div>

</main>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
