<?php
if (session_status() === PHP_SESSION_NONE) session_start();

if (!defined('BASE_URL')) {
    require_once __DIR__ . '/../config.php';
}

$currentPage = basename($_SERVER['PHP_SELF']);
$role = $_SESSION['role'] ?? '';
$B = BASE_URL;

// นับจำนวนงานที่เช็คอิน (active + มีรูป)
$_checkinCount = 0;
if (in_array($role, ['admin', 'super_admin'])) {
    require_once __DIR__ . '/../repositories/WorkRepository.php';
    $_checkinCount = (new WorkRepository())->getActiveCheckinCount();
}
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="<?= $B ?>/index.php">
            <i class="fas fa-headset"></i> IT Support
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto">

                <li class="nav-item">
                    <a class="nav-link <?= $currentPage == 'index.php' ? 'active' : '' ?>" href="<?= $B ?>/index.php">
                        <i class="fas fa-home"></i> หน้าหลัก
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= strpos($_SERVER['PHP_SELF'], 'dashboard') !== false ? 'active' : '' ?>"
                        href="<?= $B ?>/dashboard/dashboard.php">
                        <i class="fas fa-chart-bar"></i> Dashboard
                    </a>
                </li>

                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle <?= in_array($currentPage, ['planning.php','today_closed.php']) ? 'active' : '' ?>"
                        href="#" data-bs-toggle="dropdown">
                        <i class="fas fa-clipboard-list"></i> แผนงาน
                    </a>
                    <ul class="dropdown-menu">
                        <li>
                            <a class="dropdown-item" href="<?= $B ?>/planning.php">
                                <i class="fas fa-clipboard-list me-2"></i>แผนงาน
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="<?= $B ?>/history/today_closed.php">
                                <i class="fas fa-check-circle text-success me-2"></i>งานที่เพิ่งปิดวันนี้
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item fw-semibold" href="<?= $B ?>/planning.php?view=today">
                                <i class="fas fa-calendar-day text-primary me-2"></i>แผนงานวันนี้
                            </a>
                        </li>
                    </ul>
                </li>

                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle <?= strpos($_SERVER['PHP_SELF'], '/map/') !== false ? 'active' : '' ?>"
                        href="#" data-bs-toggle="dropdown">
                        <i class="fas fa-map-marked-alt"></i> แผนที่
                    </a>
                    <ul class="dropdown-menu">
                        <li>
                            <a class="dropdown-item" href="<?= $B ?>/map/map_overview.php">
                                <i class="fas fa-map me-2"></i>แผนที่ภาพรวม
                            </a>
                        </li>
                        <?php if (in_array($role, ['admin', 'super_admin'])): ?>
                        <li>
                            <a class="dropdown-item" href="<?= $B ?>/map/manage_store.php">
                                <i class="fas fa-store me-2"></i>จัดการสถานที่
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= $currentPage == 'history.php' ? 'active' : '' ?>"
                        href="<?= $B ?>/history/history.php">
                        <i class="fas fa-history"></i> ประวัติงาน
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= $currentPage == 'schedule_table.php' ? 'active' : '' ?>"
                        href="<?= $B ?>/calendar/schedule_table.php">
                        <i class="fas fa-calendar-alt"></i> ตารางงาน
                    </a>
                </li>

                <?php if (in_array($role, ['admin', 'super_admin'])): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $B ?>/employee/employee_index.php">
                            <i class="fas fa-users"></i> พนักงาน
                        </a>
                    </li>
                <?php endif; ?>
            </ul>

            <ul class="navbar-nav align-items-center">
                <!-- Checkin Badge -->
                <?php if (in_array($role, ['admin', 'super_admin'])): ?>
                <li class="nav-item me-2">
                    <a class="nav-link position-relative <?= $currentPage == 'checkins.php' ? 'active' : '' ?>"
                       href="<?= $B ?>/work/checkins.php"
                       title="งานที่เช็คอิน">
                        <i class="fas fa-camera fa-lg"></i>
                        <?php if ($_checkinCount > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-success" style="font-size:0.65rem;">
                            <?= $_checkinCount ?>
                        </span>
                        <?php endif; ?>
                    </a>
                </li>
                <?php endif; ?>

                <!-- Notification Bell -->
                <li class="nav-item dropdown me-2">
                    <a class="nav-link position-relative" href="#" data-bs-toggle="dropdown" data-bs-auto-close="outside">
                        <i class="fas fa-bell fa-lg"></i>
                        <span id="notif-count" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="display:none; font-size:0.65rem;"></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow" style="width:360px; max-height:420px; overflow-y:auto;">
                        <li class="dropdown-header d-flex justify-content-between align-items-center">
                            <strong><i class="fas fa-bell"></i> แจ้งเตือน</strong>
                            <a href="#" class="text-primary small text-decoration-none" onclick="markAllRead(); return false;">อ่านทั้งหมด</a>
                        </li>
                        <li><hr class="dropdown-divider m-0"></li>
                        <div id="notif-list">
                            <li class="dropdown-item text-muted text-center py-3">กำลังโหลด...</li>
                        </div>
                    </ul>
                </li>

                <!-- User Dropdown -->
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                        <i class="fas fa-user-circle"></i>
                        <?= htmlspecialchars($_SESSION['username'] ?? 'Guest') ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li>
                            <?php if (in_array($role, ['admin','super_admin'])): ?>
                                <a class="dropdown-item" href="<?= $B ?>/employee/admin_profile.php">
                                    แก้ไขโปรไฟล์
                                </a>
                            <?php else: ?>
                                <a class="dropdown-item" href="<?= $B ?>/employee/employee_edit_profile.php">
                                    แก้ไขโปรไฟล์
                                </a>
                            <?php endif; ?>
                        </li>
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        <li>
                            <a class="dropdown-item text-danger" href="<?= $B ?>/logout.php">
                                ออกจากระบบ
                            </a>
                        </li>
                    </ul>
                </li>
            </ul>

        </div>
    </div>
</nav>

<script>
    const BASE_URL = '<?= $B ?>';
</script>
<script src="<?= $B ?>/assets/js/main.js"></script>