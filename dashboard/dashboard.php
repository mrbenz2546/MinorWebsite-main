<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../connect.php';

// ========== สถิติหลัก ==========
$workActive  = $conn->query("SELECT COUNT(*) AS total FROM work WHERE status='active'")->fetch_assoc()['total'];
$workPlanned = $conn->query("SELECT COUNT(*) AS total FROM work WHERE status='planned'")->fetch_assoc()['total'];
$workToday   = $conn->query("SELECT COUNT(*) AS total FROM history WHERE DATE(end_time) = CURDATE()")->fetch_assoc()['total'];
$empTotal    = $conn->query("SELECT COUNT(*) AS total FROM employee_info")->fetch_assoc()['total'];
$empFree     = $conn->query("SELECT COUNT(*) AS total FROM employee_info WHERE work_status = 'ว่าง'")->fetch_assoc()['total'];
$empBusy     = $conn->query("SELECT COUNT(*) AS total FROM employee_info WHERE work_status = 'ไม่ว่าง'")->fetch_assoc()['total'];

// ========== งาน Active ==========
$activeJobs = $conn->query("
    SELECT w.id AS work_id, w.start_time, w.place_name, w.job_detail,
           ei.full_name, ei.emp_id
    FROM work w
    JOIN employee_info ei ON w.emp_id = ei.emp_id
    WHERE w.status='active'
    ORDER BY w.start_time DESC
");

// ========== งาน Planned ==========
$plannedJobs = $conn->query("
    SELECT w.id AS work_id, w.start_time, w.place_name, w.job_detail,
           ei.full_name, ei.emp_id
    FROM work w
    JOIN employee_info ei ON w.emp_id = ei.emp_id
    WHERE w.status='planned'
    ORDER BY w.start_time ASC
");

?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | IT Support</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body { background: #f4f6f9; }
        .content-header { padding: 16px 0 8px; }
        .content-header h3 { font-weight: 700; color: #333; margin: 0; }
        .breadcrumb { margin: 0; font-size: 0.85rem; }

        /* ===== Info Boxes (AdminLTE style) ===== */
        .info-box {
            background: #fff;
            border-radius: 10px;
            padding: 0;
            display: flex;
            min-height: 90px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            transition: transform 0.15s, box-shadow 0.15s;
        }
        .info-box:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 16px rgba(0,0,0,0.12);
        }
        .info-box .icon-box {
            width: 80px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            color: #fff;
            flex-shrink: 0;
        }
        .info-box .content {
            padding: 14px 16px;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .info-box .content .number {
            font-size: 1.8rem;
            font-weight: 800;
            line-height: 1.1;
            color: #333;
        }
        .info-box .content .label {
            font-size: 0.82rem;
            color: #888;
            font-weight: 600;
            margin-top: 2px;
        }
        .info-box .more-info {
            display: block;
            text-align: center;
            padding: 6px;
            font-size: 0.78rem;
            color: rgba(255,255,255,0.85);
            background: rgba(0,0,0,0.1);
            text-decoration: none;
            transition: background 0.15s;
        }
        .info-box .more-info:hover {
            background: rgba(0,0,0,0.2);
            color: #fff;
        }

        /* ===== Small Box (colored full) ===== */
        .small-box {
            border-radius: 10px;
            padding: 20px;
            color: #fff;
            position: relative;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: transform 0.15s;
        }
        .small-box:hover { transform: translateY(-2px); }
        .small-box .inner h3 {
            font-size: 2.2rem;
            font-weight: 800;
            margin: 0;
            line-height: 1;
        }
        .small-box .inner p {
            font-size: 0.9rem;
            margin: 4px 0 0;
            opacity: 0.9;
        }
        .small-box .icon {
            position: absolute;
            top: 10px;
            right: 16px;
            font-size: 4rem;
            opacity: 0.15;
        }
        .small-box .footer-link {
            display: block;
            text-align: center;
            padding: 8px;
            margin: 16px -20px -20px;
            background: rgba(0,0,0,0.12);
            color: rgba(255,255,255,0.9);
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 600;
        }
        .small-box .footer-link:hover {
            background: rgba(0,0,0,0.2);
            color: #fff;
        }

        /* ===== Card styling ===== */
        .dash-card {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            overflow: hidden;
        }
        .dash-card .card-head {
            padding: 14px 20px;
            font-weight: 700;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 8px;
            border-bottom: 1px solid #f0f0f0;
        }
        .dash-card .card-head .tools {
            margin-left: auto;
            display: flex;
            gap: 6px;
        }
        .dash-card .card-head .tools a {
            color: #aaa;
            font-size: 0.85rem;
        }
        .dash-card .card-head .tools a:hover { color: #333; }
        .dash-card .card-body-inner { padding: 20px; }

        /* ===== Timeline / Activity ===== */
        .activity-item {
            display: flex;
            gap: 12px;
            padding: 10px 0;
            border-bottom: 1px solid #f5f5f5;
        }
        .activity-item:last-child { border-bottom: none; }
        .activity-item .act-icon {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            color: #fff;
            flex-shrink: 0;
        }
        .activity-item .act-text { flex: 1; font-size: 0.88rem; color: #555; }
        .activity-item .act-text strong { color: #333; }
        .activity-item .act-time { font-size: 0.75rem; color: #aaa; white-space: nowrap; }

        /* ===== Status table ===== */
        .status-table td { vertical-align: middle; }
        .status-dot {
            width: 10px; height: 10px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 6px;
        }

    </style>
</head>
<body>

<div class="sticky-top">
<?php include __DIR__ . '/../layout/navbar.php'; ?>
</div>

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
                <p>งานกำลังดำเนินการ</p>
            </div>
            <i class="fas fa-tools icon"></i>
            <a href="<?= BASE_URL ?>/index.php" class="footer-link">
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
                <?php if ($activeJobs->num_rows == 0): ?>
                    <div class="text-muted text-center py-4">ไม่มีงานที่กำลังดำเนินการ</div>
                <?php else: ?>
                <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead style="background:#f8f9fa;">
                        <tr>
                            <th class="ps-3">พนักงาน</th>
                            <th>สถานที่</th>
                            <th>เริ่มเวลา</th>
                            <th>ระยะเวลา</th>
                            <th class="text-center">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php while ($job = $activeJobs->fetch_assoc()):
                        $diff = time() - strtotime($job['start_time']);
                        $h = floor($diff / 3600);
                        $m = floor(($diff % 3600) / 60);
                        $duration = $h . ':' . str_pad($m, 2, '0', STR_PAD_LEFT);
                    ?>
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
                        <td>
                            <span class="badge bg-info text-dark" style="font-size:0.85rem; font-family:'Courier New',monospace;">
                                <?= $duration ?>
                            </span>
                        </td>
                        <td class="text-center">
                            <form action="<?= BASE_URL ?>/work/end_work_save.php" method="post" style="display:inline;">
                                <input type="hidden" name="work_id" value="<?= $job['work_id'] ?>">
                                <button class="btn btn-sm btn-danger" onclick="return confirm('ยืนยันปิดงานนี้?')">
                                    <i class="fas fa-stop-circle"></i> จบงาน
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Planned + Notifications -->
    <div class="col-lg-5">
        <!-- Planned -->
        <div class="dash-card mb-3">
            <div class="card-head">
                <i class="fas fa-calendar-check text-primary"></i> แผนงานรอเริ่ม
                <span class="badge bg-warning text-dark ms-2"><?= $workPlanned ?></span>
            </div>
            <div class="card-body-inner p-0">
                <?php if ($plannedJobs->num_rows == 0): ?>
                    <div class="text-muted text-center py-3">ไม่มีแผนงาน</div>
                <?php else: ?>
                <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <tbody>
                    <?php while ($pj = $plannedJobs->fetch_assoc()): ?>
                    <tr>
                        <td class="ps-3">
                            <strong><?= htmlspecialchars($pj['full_name']) ?></strong>
                            <br><small class="text-muted"><?= htmlspecialchars($pj['place_name']) ?></small>
                        </td>
                        <td class="text-end pe-3">
                            <small class="text-muted"><?= date('d/m H:i', strtotime($pj['start_time'])) ?></small>
                            <br>
                            <form action="<?= BASE_URL ?>/work/start_work.php" method="post" style="display:inline;">
                                <input type="hidden" name="work_id" value="<?= $pj['work_id'] ?>">
                                <button class="btn btn-sm btn-success"><i class="fas fa-play"></i> เริ่ม</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
                </div>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>

</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
