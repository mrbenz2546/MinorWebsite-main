<?php
// ===============================
// planning.php | ระบบวางแผนงาน
// ===============================
session_start();
require_once 'auth_guard.php';
requireRole(['admin','super_admin']);
require_once 'connect.php';

$view = $_GET['view'] ?? 'today'; // today | employee

// ดึงสถานที่ + พนักงาน (สำหรับฟอร์มเพิ่มงาน)
$maps = $conn->query("SELECT * FROM map ORDER BY place_name");
$empList = $conn->query("SELECT * FROM employee_info ORDER BY emp_id");

// ===============================
// MODE 1 : Today Planning
// ===============================
$todayWorks = [];
if ($view === 'today') {
    $q = $conn->query("
        SELECT
            w.id AS work_id, w.emp_id, w.map_id, w.job_detail,
            w.start_time, w.status, w.place_name,
            ei.full_name
        FROM work w
        JOIN employee_info ei ON w.emp_id = ei.emp_id
        WHERE DATE(w.start_time) = CURDATE()
        ORDER BY w.start_time
    ");

    while ($row = $q->fetch_assoc()) {
        $wid = $row['work_id'];
        $todayWorks[$wid] = $row;
        $todayWorks[$wid]['devices'] = [];
    }

    // LEFT JOIN work_devices
    if (!empty($todayWorks)) {
        $ids = implode(',', array_keys($todayWorks));
        $dq = $conn->query("
            SELECT * FROM work_devices WHERE work_id IN ($ids)
        ");
        while ($d = $dq->fetch_assoc()) {
            $todayWorks[$d['work_id']]['devices'][] = $d;
        }
    }
}

// ===============================
// MODE 2 : Employee Planning
// ===============================
$empWorks = [];
if ($view === 'employee') {
    $q = $conn->query("
        SELECT
            w.id AS work_id, w.emp_id, w.job_detail,
            w.start_time, w.status, w.place_name,
            ei.full_name
        FROM work w
        JOIN employee_info ei ON w.emp_id = ei.emp_id
        ORDER BY ei.emp_id, w.start_time
    ");

    $allWorkIds = [];
    while ($row = $q->fetch_assoc()) {
        $empWorks[$row['emp_id']]['info'] = [
            'emp_id' => $row['emp_id'],
            'full_name' => $row['full_name']
        ];
        $empWorks[$row['emp_id']]['works'][$row['work_id']] = $row;
        $empWorks[$row['emp_id']]['works'][$row['work_id']]['devices'] = [];
        $allWorkIds[] = $row['work_id'];
    }

    // LEFT JOIN work_devices
    if (!empty($allWorkIds)) {
        $ids = implode(',', $allWorkIds);
        $dq = $conn->query("SELECT * FROM work_devices WHERE work_id IN ($ids)");
        while ($d = $dq->fetch_assoc()) {
            foreach ($empWorks as &$emp) {
                if (isset($emp['works'][$d['work_id']])) {
                    $emp['works'][$d['work_id']]['devices'][] = $d;
                }
            }
            unset($emp);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>แผนงาน | IT Support</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="sticky-top">
<?php include 'layout/navbar.php'; ?>
</div>

<main class="container py-4">
<h4><i class="fas fa-clipboard-list"></i> วางแผนงาน</h4>

<!-- ================= TAB SWITCH ================= -->
<ul class="nav nav-tabs mb-3">
    <li class="nav-item">
        <a class="nav-link <?= $view==='today'?'active':'' ?>" href="planning.php?view=today">
            <i class="fas fa-calendar-day"></i> Today Planning
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $view==='employee'?'active':'' ?>" href="planning.php?view=employee">
            <i class="fas fa-users"></i> Employee Planning
        </a>
    </li>
</ul>

<!-- ================= ADD WORK FORM ================= -->
<div class="card mb-4">
    <div class="card-header bg-primary text-white"><i class="fas fa-plus"></i> เพิ่มแผนงานใหม่</div>
    <div class="card-body">
        <form method="post" action="work/add_work_save.php">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">สถานที่</label>
                    <select name="map_id" class="form-select" required>
                        <option value="">-- เลือก --</option>
                        <?php while($m = $maps->fetch_assoc()): ?>
                            <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['place_name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">พนักงาน</label>
                    <select name="emp_id" class="form-select" required>
                        <option value="">-- เลือก --</option>
                        <?php while($e = $empList->fetch_assoc()): ?>
                            <option value="<?= $e['emp_id'] ?>"><?= htmlspecialchars($e['full_name']) ?> (<?= $e['emp_id'] ?>)</option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">วัน-เวลาเริ่ม</label>
                    <input type="datetime-local" name="start_time" class="form-control" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">สถานะ</label>
                    <select name="work_status" class="form-select">
                        <option value="planned">Planned (วางแผน)</option>
                        <option value="active">Active (เริ่มทันที)</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">รายละเอียดงาน</label>
                    <input type="text" name="job_detail" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label">หมายเหตุเพิ่มเติม</label>
                    <input type="text" name="note" class="form-control" placeholder="หมายเหตุ (ถ้ามี)">
                </div>
            </div>

            <!-- Device Tracking -->
            <hr>
            <h6><i class="fas fa-microchip"></i> อุปกรณ์ที่เกี่ยวข้อง</h6>
            <div id="device-container"></div>
            <button type="button" class="btn btn-sm btn-outline-secondary mt-2" onclick="addDeviceRow()">
                <i class="fas fa-plus"></i> เพิ่มอุปกรณ์
            </button>
            <hr>

            <button type="submit" class="btn btn-primary mt-2"><i class="fas fa-save"></i> บันทึกแผนงาน</button>
        </form>
    </div>
</div>

<?php if ($view === 'today'): ?>
<!-- ================= TODAY VIEW ================= -->
<div class="card">
    <div class="card-header bg-dark text-white"><i class="fas fa-calendar-day"></i> แผนงานวันนี้ (<?= date('d/m/Y') ?>)</div>
    <div class="card-body">
        <?php if (empty($todayWorks)): ?>
            <div class="text-muted">ไม่มีแผนงานวันนี้</div>
        <?php else: ?>
        <table class="table table-bordered">
            <thead class="table-light">
                <tr><th>สถานที่</th><th>พนักงาน</th><th>เวลา</th><th>สถานะ</th><th>อุปกรณ์</th><th>จัดการ</th></tr>
            </thead>
            <tbody>
            <?php foreach ($todayWorks as $w): ?>
            <tr>
                <td><?= htmlspecialchars($w['place_name']) ?></td>
                <td><?= htmlspecialchars($w['full_name']) ?></td>
                <td><?= date('H:i', strtotime($w['start_time'])) ?></td>
                <td>
                    <span class="badge bg-<?= $w['status']==='active'?'success':($w['status']==='planned'?'warning':'secondary') ?>">
                        <?= $w['status'] ?>
                    </span>
                </td>
                <td>
                    <?php if (!empty($w['devices'])): ?>
                        <?php foreach ($w['devices'] as $d): ?>
                            <div class="device-row">
                                <span class="badge bg-info"><?= htmlspecialchars($d['action']) ?></span>
                                <?= htmlspecialchars($d['device_type']) ?>
                                <?php if ($d['qty'] > 1): ?> x<?= $d['qty'] ?><?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <span class="text-muted">-</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($w['status'] === 'planned'): ?>
                        <form method="post" action="work/start_work.php" style="display:inline;">
                            <input type="hidden" name="work_id" value="<?= $w['work_id'] ?>">
                            <button class="btn btn-sm btn-primary">Start</button>
                        </form>
                    <?php elseif ($w['status'] === 'active'): ?>
                        <form method="post" action="work/end_work_save.php" style="display:inline;">
                            <input type="hidden" name="work_id" value="<?= $w['work_id'] ?>">
                            <input type="hidden" name="end_time" value="<?= date('Y-m-d H:i:s') ?>">
                            <button class="btn btn-sm btn-danger">End</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<?php else: ?>
<!-- ================= EMPLOYEE VIEW ================= -->
<div class="card">
    <div class="card-header bg-dark text-white"><i class="fas fa-users"></i> แผนงานตามพนักงาน</div>
    <div class="card-body">
        <?php if (empty($empWorks)): ?>
            <div class="text-muted">ไม่มีแผนงาน</div>
        <?php else: ?>
            <?php foreach ($empWorks as $empData): ?>
            <div class="card mb-3">
                <div class="card-header">
                    <strong><?= htmlspecialchars($empData['info']['full_name']) ?></strong>
                    <span class="text-muted">(<?= htmlspecialchars($empData['info']['emp_id']) ?>)</span>
                </div>
                <div class="card-body p-2">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>สถานที่</th><th>เวลา</th><th>สถานะ</th><th>อุปกรณ์</th><th>จัดการ</th></tr></thead>
                        <tbody>
                        <?php foreach ($empData['works'] as $w): ?>
                        <tr>
                            <td><?= htmlspecialchars($w['place_name']) ?></td>
                            <td><?= $w['start_time'] ?></td>
                            <td>
                                <span class="badge bg-<?= $w['status']==='active'?'success':($w['status']==='planned'?'warning':'secondary') ?>">
                                    <?= $w['status'] ?>
                                </span>
                            </td>
                            <td>
                                <?php if (!empty($w['devices'])): ?>
                                    <?php foreach ($w['devices'] as $d): ?>
                                        <span class="badge bg-info"><?= htmlspecialchars($d['action']) ?></span>
                                        <?= htmlspecialchars($d['device_type']) ?>
                                        <?php if ($d['qty'] > 1): ?> x<?= $d['qty'] ?><?php endif; ?><br>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($w['status'] === 'planned'): ?>
                                    <form method="post" action="work/start_work.php" style="display:inline;">
                                        <input type="hidden" name="work_id" value="<?= $w['work_id'] ?>">
                                        <button class="btn btn-sm btn-primary">Start</button>
                                    </form>
                                <?php elseif ($w['status'] === 'active'): ?>
                                    <form method="post" action="work/end_work_save.php" style="display:inline;">
                                        <input type="hidden" name="work_id" value="<?= $w['work_id'] ?>">
                                        <input type="hidden" name="end_time" value="<?= date('Y-m-d H:i:s') ?>">
                                        <button class="btn btn-sm btn-danger">End</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/main.js"></script>
</body>
</html>
