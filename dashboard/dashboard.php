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
$activeJobs  = $dashService->getActiveJobs();
$plannedJobs = $dashService->getPlannedJobs();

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

<!-- ===== Active + Planned Work ===== -->
<div class="row g-3 mb-4">
    <!-- Active Jobs -->
    <div class="col-lg-7">
        <div class="dash-card">
            <div class="card-head">
                <i class="fas fa-bolt text-warning"></i> งานที่กำลังดำเนินการ
                <span class="badge bg-primary ms-2"><?= $workActive ?></span>
            </div>
            <div class="card-body-inner p-0">
                <?php if (empty($activeJobs)): ?>
                    <div class="text-muted text-center py-4">ไม่มีงานที่กำลังดำเนินการ</div>
                <?php else: ?>
                <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead style="background:#f8f9fa;">
                        <tr>
                            <th class="ps-3">พนักงาน</th>
                            <th>สถานที่</th>
                            <th>เริ่มเวลา</th>
                            <th class="text-center">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($activeJobs as $job): ?>
                    <tr>
                        <td class="ps-3">
                            <strong><?= htmlspecialchars($job['full_name']) ?></strong>
                            <br><small class="text-muted"><?= htmlspecialchars($job['emp_id']) ?></small>
                        </td>
                        <td>
                            <?= htmlspecialchars($job['place_name']) ?>
                            <?php if ($job['job_detail']): ?>
                                <br><small class="text-muted"><?= htmlspecialchars($job['job_detail']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?= date('H:i', strtotime($job['start_time'])) ?> น.</td>
                        <td class="text-center">
                            <form action="<?= BASE_URL ?>/work/end_work_save.php" method="post" style="display:inline;">
                                <?= csrfField() ?>
                                <input type="hidden" name="work_id" value="<?= $job['work_id'] ?>">
                                <button class="btn btn-sm btn-danger" onclick="return confirm('ยืนยันปิดงานนี้?')">
                                    <i class="fas fa-stop-circle"></i> จบงาน
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Planned -->
    <div class="col-lg-5">
        <div class="dash-card mb-3">
            <div class="card-head">
                <i class="fas fa-calendar-check text-primary"></i> แผนงานรอเริ่ม
                <span class="badge bg-warning text-dark ms-2"><?= $workPlanned ?></span>
            </div>
            <div class="card-body-inner p-0">
                <?php if (empty($plannedJobs)): ?>
                    <div class="text-muted text-center py-3">ไม่มีแผนงาน</div>
                <?php else: ?>
                <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <tbody>
                    <?php foreach ($plannedJobs as $pj): ?>
                    <tr>
                        <td class="ps-3">
                            <strong><?= htmlspecialchars($pj['full_name']) ?></strong>
                            <br><small class="text-muted"><?= htmlspecialchars($pj['place_name']) ?></small>
                        </td>
                        <td class="text-end pe-3">
                            <small class="text-muted"><?= date('d/m H:i', strtotime($pj['start_time'])) ?></small>
                            <br>
                            <form action="<?= BASE_URL ?>/work/start_work.php" method="post" style="display:inline;">
                                <?= csrfField() ?>
                                <input type="hidden" name="work_id" value="<?= $pj['work_id'] ?>">
                                <button class="btn btn-sm btn-success"><i class="fas fa-play"></i> เริ่ม</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

</main>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
