<?php
if (session_status() === PHP_SESSION_NONE) session_start();

if (!defined('BASE_URL')) {
    require_once __DIR__ . '/../config.php';
}

$currentPage = basename($_SERVER['PHP_SELF']);
$role = $_SESSION['role'] ?? '';
$B = BASE_URL;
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

                <li class="nav-item">
                    <a class="nav-link <?= $currentPage == 'planning.php' ? 'active' : '' ?>"
                        href="<?= $B ?>/planning.php">
                        <i class="fas fa-clipboard-list"></i> แผนงาน
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= $currentPage == 'map_overview.php' ? 'active' : '' ?>"
                        href="<?= $B ?>/map/map_overview.php">
                        <i class="fas fa-map-marked-alt"></i> แผนที่
                    </a>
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

            <ul class="navbar-nav">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                        <i class="fas fa-user-circle"></i>
                        <?= htmlspecialchars($_SESSION['username'] ?? 'Guest') ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li>
                            <a class="dropdown-item" href="<?= $B ?>/employee/employee_edit_profile.php">
                                แก้ไขโปรไฟล์
                            </a>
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