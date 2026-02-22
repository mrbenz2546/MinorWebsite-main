<?php
// ===============================
// index.php | Dashboard หลัก
// ===============================
session_start();

include 'auth_guard.php';
requireRole(['admin','super_admin']);
include 'connect.php';

// ===============================
// วันนี้
// ===============================
$today = date('Y-m-d');

// ===============================
// Auto-sync: อัปเดต activity_status จากตารางงานวันนี้
// ===============================
include_once 'calendar/auto_update.php';

// ===============================
// STEP 1 : เตรียมค่าวันนี้
// ===============================
$escapedToday = $conn->real_escape_string($today);

// ===============================
// STEP 2 : งานล่าสุด / งานปัจจุบัน ต่อพนักงาน
// ===============================
$latestWorkByEmp = [];

$qLatest = $conn->query("
    SELECT emp_id, id AS work_id, place_name, start_time, 'planned' AS status
    FROM work
    WHERE status='planned'

    UNION ALL

    SELECT emp_id, id AS work_id, place_name, start_time, 'active' AS status
    FROM work
    WHERE status='active'

    UNION ALL

    SELECT emp_id, id AS work_id, place_name, end_time AS start_time, 'done' AS status
    FROM history

    ORDER BY start_time DESC
");

while ($row = $qLatest->fetch_assoc()) {
    if (!isset($latestWorkByEmp[$row['emp_id']])) {
        $latestWorkByEmp[$row['emp_id']] = $row;
    }
}

// ===============================
// STEP 2.5 : อุปกรณ์ของงาน active
// ===============================
$activeWorkDevices = [];
$qDevices = $conn->query("
    SELECT wd.work_id, wd.action, wd.device_type, wd.qty
    FROM work_devices wd
    JOIN work w ON wd.work_id = w.id
    WHERE w.status IN ('active','planned')
");
if ($qDevices) {
    while ($d = $qDevices->fetch_assoc()) {
        $activeWorkDevices[$d['work_id']][] = $d;
    }
}

// ===============================
// STEP 2.7 : งานคงเหลือ ต่อพนักงาน (planned + active ทั้งหมด ไม่จำกัดวัน)
// ===============================
$remainWorkByEmp = [];
$qRemainWork = $conn->query("
    SELECT w.id, w.emp_id, w.place_name, w.status, w.priority, w.category
    FROM work w
    WHERE w.status IN ('planned','active')
    ORDER BY FIELD(w.status,'active','planned'), FIELD(w.priority,'critical','high','normal','low')
");
while ($tw = $qRemainWork->fetch_assoc()) {
    $remainWorkByEmp[$tw['emp_id']][] = $tw;
}

$todayDoneByEmp = [];
$qTodayDone = $conn->query("
    SELECT h.emp_id, h.id, h.place_name, h.priority, h.category
    FROM history h
    WHERE DATE(h.end_time) = '$escapedToday'
    ORDER BY h.end_time DESC
");
while ($td = $qTodayDone->fetch_assoc()) {
    $todayDoneByEmp[$td['emp_id']][] = $td;
}

// ===============================
// STEP 3 : ดึงพนักงานทั้งหมด ยกเว้นคนที่มีตารางวันนี้เป็น H/V/P
// ===============================
$employees = $conn->query("
    SELECT ei.*
    FROM employee_info ei
    INNER JOIN employee_schedule es
        ON ei.emp_id = es.emp_id
        AND es.work_date = '$escapedToday'
        AND es.shift_code NOT IN ('H','V','P')
    ORDER BY ei.emp_id
");

// ===============================
// STEP 3.5 : รายชื่อพนักงานทั้งหมด (สำหรับ modal เปลี่ยนพนักงาน)
// ===============================
$allEmpList = $conn->query("SELECT emp_id, full_name FROM employee_info ORDER BY emp_id");

// ===============================
// STEP 4 : แผนงาน (planned)
// ===============================
$plannedWorks = $conn->query("
    SELECT
        w.id AS work_id,
        ei.emp_id,
        ei.full_name,
        w.place_name,
        w.start_time,
        w.priority,
        w.category,
        m.contact_name,
        m.contact_phone
    FROM work w
    JOIN employee_info ei ON w.emp_id = ei.emp_id
    LEFT JOIN map m ON w.map_id = m.id
    WHERE w.status='planned'
    ORDER BY FIELD(w.priority,'critical','high','normal','low'), w.start_time
");

// ===============================
// STEP 5 : งานที่กำลังทำ (active)
// ===============================
$activeWorks = $conn->query("
    SELECT
        w.id AS work_id,
        ei.emp_id,
        ei.full_name,
        w.place_name,
        w.start_time,
        w.priority,
        w.category,
        m.contact_name,
        m.contact_phone
    FROM work w
    JOIN employee_info ei ON w.emp_id = ei.emp_id
    LEFT JOIN map m ON w.map_id = m.id
    WHERE w.status='active'
    ORDER BY FIELD(w.priority,'critical','high','normal','low'), w.start_time DESC
");

?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>Dashboard | IT Support</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
    .plan-num { font-size: 1.4rem; font-weight: 800; display: inline-block; min-width: 28px; text-align: center; }
    .emp-table-updated { animation: fadeGlow 0.5s ease; }
    @keyframes fadeGlow { 0% { background: rgba(59,130,246,0.06); } 100% { background: transparent; } }
</style>
</head>

<body>

<div class="sticky-top">
<?php include 'layout/navbar.php'; ?>
</div>

<main class="container py-4">

<!-- ================= EMPLOYEE TABLE ================= -->
<h4>👥 พนักงานที่ทำงานวันนี้</h4>
<table class="table table-hover align-middle">
<thead class="table-dark">
<tr>
    <th>รหัส</th>
    <th>ชื่อ-นามสกุล</th>
    <th>สถานะงาน</th>
    <th>งานล่าสุด / งานปัจจุบัน</th>
    <th>งานคงเหลือ</th>
    <th>จัดการ</th>
</tr>
</thead>
<tbody id="empTableBody">
<?php while($e = $employees->fetch_assoc()):
    $empId = $e['emp_id'];
    $act = $e['activity_status'] ?? 'ทำงาน';

    // สถานะ badge — พนักงานที่แสดงคือทำงานวันนี้ทั้งหมด
    if ($act === 'OT') {
        $statusHtml = "<span class='badge bg-warning text-dark'>OT</span>";
    } else {
        $statusHtml = "<span class='badge bg-success'>ทำงาน</span>";
    }

    // งานล่าสุด + อุปกรณ์ + ปุ่มจัดการ
    $latestHtml = "<span class='text-muted'>-</span>";
    if (isset($latestWorkByEmp[$e['emp_id']])) {
        $lw = $latestWorkByEmp[$e['emp_id']];
        $wid = (int)$lw['work_id'];
        $placeName = htmlspecialchars($lw['place_name']);

        // แสดงอุปกรณ์
        $devHtml = '';
        if (isset($activeWorkDevices[$wid])) {
            $devHtml .= '<ul class="mb-0 ps-3 small">';
            foreach ($activeWorkDevices[$wid] as $dev) {
                $actionBadge = match($dev['action']) {
                    'spare'   => '<span class="badge bg-info">spare</span>',
                    'replace' => '<span class="badge bg-warning text-dark">replace</span>',
                    'return'  => '<span class="badge bg-secondary">return</span>',
                    default   => ''
                };
                $devHtml .= "<li>{$actionBadge} " . htmlspecialchars($dev['device_type'])
                           . " x {$dev['qty']}</li>";
            }
            $devHtml .= '</ul>';
        }

        if ($lw['status'] === 'planned') {
            $latestHtml = "<span class='badge bg-primary'>รอเริ่มงาน</span><br>{$placeName}"
                        . $devHtml
                        . "<form method='post' action='" . BASE_URL . "/work/start_work.php' class='mt-1'>"
                        . "<input type='hidden' name='work_id' value='{$wid}'>"
                        . "<button class='btn btn-sm btn-success'><i class='fas fa-play'></i> เริ่มงาน</button>"
                        . "</form>";
        } elseif ($lw['status'] === 'active') {
            $latestHtml = "<span class='badge bg-success'>กำลังทำ</span><br>{$placeName}"
                        . $devHtml
                        . "<form method='post' action='" . BASE_URL . "/work/end_work_save.php' class='mt-1'>"
                        . "<input type='hidden' name='work_id' value='{$wid}'>"
                        . "<button class='btn btn-sm btn-danger'><i class='fas fa-stop'></i> จบงาน</button>"
                        . "</form>";
        } else {
            $latestHtml = "<span class='badge bg-secondary'>ล่าสุด</span><br>{$placeName}";
        }
    }

    // ========= งานคงเหลือ (ทั้งหมด ไม่จำกัดวัน) =========
    $empRemainWork = $remainWorkByEmp[$empId] ?? [];
    $cntPlanned = count(array_filter($empRemainWork, fn($w) => $w['status'] === 'planned'));
    $cntActive  = count(array_filter($empRemainWork, fn($w) => $w['status'] === 'active'));
    $cntRemain  = $cntPlanned + $cntActive;

    $planHtml = '<span class="plan-num">' . $cntRemain . '</span>';
?>
<tr>
    <td><?= htmlspecialchars($e['emp_id']) ?></td>
    <td><strong><?= htmlspecialchars($e['full_name']) ?></strong></td>
    <td><?= $statusHtml ?></td>
    <td><?= $latestHtml ?></td>
    <td><?= $planHtml ?></td>
    <td>
        <a href="<?= BASE_URL ?>/employee/edit_employee.php?id=<?= urlencode($e['emp_id']) ?>" class="text-primary me-2">แก้ไข</a>
        <a href="<?= BASE_URL ?>/delete_data.php?id=<?= urlencode($e['emp_id']) ?>" class="text-danger" onclick="return confirm('ยืนยันลบพนักงาน <?= htmlspecialchars($e['full_name']) ?> ?')">ลบ</a>
    </td>
</tr>
<?php endwhile; ?>
</tbody>
</table>

<!-- ================= Quick Action ================= -->
<div class="d-flex justify-content-end mb-3 mt-2">
    <a href="<?= BASE_URL ?>/planning.php" class="btn btn-dark btn-lg shadow-sm">
        <i class="fas fa-plus-circle me-2"></i>มอบหมายงาน
    </a>
</div>

<!-- ================= PLANNED + ACTIVE (Side by Side) ================= -->
<div class="row g-3">

    <!-- PLANNED -->
    <div class="col-md-6">
        <div class="card h-100 border-0 shadow-sm">
            <div class="card-header bg-dark text-white d-flex align-items-center">
                <i class="fas fa-clipboard-list me-2"></i>
                <strong>แผนงาน (ยังไม่เริ่ม)</strong>
                <span class="badge bg-light text-dark ms-auto"><?= $plannedWorks->num_rows ?></span>
            </div>
            <div class="card-body p-0">
                <?php if ($plannedWorks->num_rows == 0): ?>
                    <div class="text-muted text-center py-4"><i class="fas fa-inbox me-1"></i>ไม่มีแผนงาน</div>
                <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php while($p=$plannedWorks->fetch_assoc()): ?>
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="fw-bold">
                                    <i class="fas fa-map-marker-alt text-secondary me-1"></i><?= htmlspecialchars($p['place_name']) ?>
                                    <?= priorityBadge($p['priority'] ?? 'normal') ?>
                                    <?php if (!empty($p['category'])): ?>
                                        <?= categoryBadge($p['category']) ?>
                                    <?php endif; ?>
                                </div>
                                <small class="text-muted">
                                    <i class="fas fa-user me-1"></i><?= htmlspecialchars($p['full_name']) ?>
                                    &nbsp;&middot;&nbsp;
                                    <i class="fas fa-clock me-1"></i><?= $p['start_time'] ?>
                                </small>
                                <?php if (!empty($p['contact_phone'])): ?>
                                <div class="small mt-1">
                                    <i class="fas fa-phone text-primary me-1"></i>
                                    <a href="tel:<?= htmlspecialchars($p['contact_phone']) ?>" class="text-decoration-none">
                                        <?= htmlspecialchars($p['contact_name'] ?? '') ?> <?= htmlspecialchars($p['contact_phone']) ?>
                                    </a>
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="d-flex gap-1">
                                <button class="btn btn-sm btn-outline-secondary" title="เปลี่ยนพนักงาน"
                                    onclick="openSwapModal(<?= $p['work_id'] ?>, '<?= htmlspecialchars(addslashes($p['full_name']), ENT_QUOTES) ?>', '<?= htmlspecialchars(addslashes($p['place_name']), ENT_QUOTES) ?>', '<?= $p['emp_id'] ?>')">
                                    <i class="fas fa-exchange-alt"></i>
                                </button>
                                <form method="post" action="work/start_work.php">
                                    <input type="hidden" name="work_id" value="<?= $p['work_id'] ?>">
                                    <button class="btn btn-sm btn-outline-dark">
                                        <i class="fas fa-play"></i> Start
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ACTIVE -->
    <div class="col-md-6">
        <div class="card h-100 border-0 shadow-sm">
            <div class="card-header text-white d-flex align-items-center" style="background:#343a40;">
                <i class="fas fa-tools me-2"></i>
                <strong>งานที่กำลังทำ</strong>
                <span class="badge bg-success ms-auto"><?= $activeWorks->num_rows ?></span>
            </div>
            <div class="card-body p-0">
                <?php if ($activeWorks->num_rows == 0): ?>
                    <div class="text-muted text-center py-4"><i class="fas fa-inbox me-1"></i>ไม่มีงานที่กำลังทำ</div>
                <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php while($a=$activeWorks->fetch_assoc()): ?>
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="fw-bold">
                                    <i class="fas fa-map-marker-alt text-secondary me-1"></i><?= htmlspecialchars($a['place_name']) ?>
                                    <?= priorityBadge($a['priority'] ?? 'normal') ?>
                                    <?php if (!empty($a['category'])): ?>
                                        <?= categoryBadge($a['category']) ?>
                                    <?php endif; ?>
                                </div>
                                <small class="text-muted">
                                    <i class="fas fa-user me-1"></i><?= htmlspecialchars($a['full_name']) ?>
                                    &nbsp;&middot;&nbsp;
                                    <i class="fas fa-clock me-1"></i><?= $a['start_time'] ?>
                                </small>
                                <?php if (!empty($a['contact_phone'])): ?>
                                <div class="small mt-1">
                                    <i class="fas fa-phone text-primary me-1"></i>
                                    <a href="tel:<?= htmlspecialchars($a['contact_phone']) ?>" class="text-decoration-none">
                                        <?= htmlspecialchars($a['contact_name'] ?? '') ?> <?= htmlspecialchars($a['contact_phone']) ?>
                                    </a>
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="d-flex gap-1">
                                <button class="btn btn-sm btn-outline-secondary" title="เปลี่ยนพนักงาน"
                                    onclick="openSwapModal(<?= $a['work_id'] ?>, '<?= htmlspecialchars(addslashes($a['full_name']), ENT_QUOTES) ?>', '<?= htmlspecialchars(addslashes($a['place_name']), ENT_QUOTES) ?>', '<?= $a['emp_id'] ?>')">
                                    <i class="fas fa-exchange-alt"></i>
                                </button>
                                <form method="post" action="work/end_work_save.php">
                                    <input type="hidden" name="work_id" value="<?= $a['work_id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger">
                                        <i class="fas fa-stop"></i> End
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>

</main>

<!-- ========== MODAL เปลี่ยนพนักงาน ========== -->
<div class="modal fade" id="swapModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title"><i class="fas fa-exchange-alt me-2"></i>เปลี่ยนพนักงาน</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="swapWorkId">
                <div class="mb-3">
                    <label class="form-label text-muted">งาน</label>
                    <div id="swapPlaceName" class="fw-bold"></div>
                </div>
                <div class="mb-3">
                    <label class="form-label text-muted">พนักงานปัจจุบัน</label>
                    <div id="swapCurrentEmp" class="fw-bold text-danger"></div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">เปลี่ยนเป็น <span class="text-danger">*</span></label>
                    <select class="form-select" id="swapNewEmp">
                        <option value="">-- เลือกพนักงานใหม่ --</option>
                        <?php while($emp = $allEmpList->fetch_assoc()): ?>
                            <option value="<?= $emp['emp_id'] ?>"><?= htmlspecialchars($emp['full_name']) ?> (<?= $emp['emp_id'] ?>)</option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                <button type="button" class="btn btn-success" onclick="confirmSwap()">
                    <i class="fas fa-check me-1"></i>ยืนยันเปลี่ยน
                </button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const swapModal = new bootstrap.Modal(document.getElementById('swapModal'));

function openSwapModal(workId, currentName, placeName, currentEmpId) {
    document.getElementById('swapWorkId').value = workId;
    document.getElementById('swapPlaceName').textContent = placeName;
    document.getElementById('swapCurrentEmp').textContent = currentName + ' (' + currentEmpId + ')';
    const sel = document.getElementById('swapNewEmp');
    sel.value = '';
    for (let opt of sel.options) { opt.hidden = (opt.value === currentEmpId); }
    swapModal.show();
}

function confirmSwap() {
    const workId = document.getElementById('swapWorkId').value;
    const newEmpId = document.getElementById('swapNewEmp').value;
    if (!newEmpId) { alert('กรุณาเลือกพนักงานใหม่'); return; }

    fetch('work/update_planned_emp_ajax.php', {
        method: 'POST',
        body: new URLSearchParams({ work_id: workId, emp_id: newEmpId })
    })
    .then(r => r.json())
    .then(data => {
        if (data.ok) { swapModal.hide(); location.reload(); }
        else { alert(data.msg || 'เกิดข้อผิดพลาด'); }
    })
    .catch(() => alert('เกิดข้อผิดพลาดในการเชื่อมต่อ'));
}

// =============================================
// Auto-Refresh: อัปเดตตารางพนักงานแบบ Real-time
// =============================================
function escHtml(str) {
    if (!str) return '';
    const d = document.createElement('div');
    d.textContent = str;
    return d.innerHTML;
}

function buildPlanHtml(emp) {
    const remain = emp.counts.planned + emp.counts.active;
    return `<span class="plan-num">${remain}</span>`;
}

function buildLatestHtml(emp) {
    if (!emp.latest) return '<span class="text-muted">-</span>';
    const lw = emp.latest;
    const wid = lw.work_id;
    const place = escHtml(lw.place_name);

    let devHtml = '';
    if (lw.devices && lw.devices.length > 0) {
        devHtml = '<ul class="mb-0 ps-3 small">';
        lw.devices.forEach(dev => {
            const ab = dev.action === 'spare' ? '<span class="badge bg-info">spare</span>'
                : dev.action === 'replace' ? '<span class="badge bg-warning text-dark">replace</span>'
                : dev.action === 'return' ? '<span class="badge bg-secondary">return</span>' : '';
            devHtml += `<li>${ab} ${escHtml(dev.device_type)} x ${dev.qty}</li>`;
        });
        devHtml += '</ul>';
    }

    if (lw.wstatus === 'planned') {
        return `<span class="badge bg-primary">รอเริ่มงาน</span><br>${place}${devHtml}
            <form method="post" action="${BASE_URL}/work/start_work.php" class="mt-1">
                <input type="hidden" name="work_id" value="${wid}">
                <button class="btn btn-sm btn-success"><i class="fas fa-play"></i> เริ่มงาน</button>
            </form>`;
    } else if (lw.wstatus === 'active') {
        return `<span class="badge bg-success">กำลังทำ</span><br>${place}${devHtml}
            <form method="post" action="${BASE_URL}/work/end_work_save.php" class="mt-1">
                <input type="hidden" name="work_id" value="${wid}">
                <button class="btn btn-sm btn-danger"><i class="fas fa-stop"></i> จบงาน</button>
            </form>`;
    } else {
        return `<span class="badge bg-secondary">ล่าสุด</span><br>${place}`;
    }
}

function refreshEmpTable() {
    fetch('work/get_emp_table_ajax.php')
        .then(r => r.json())
        .then(data => {
            if (!data.ok) return;
            const tbody = document.getElementById('empTableBody');
            if (!tbody) return;

            let html = '';
            data.employees.forEach(emp => {
                const statusHtml = emp.activity_status === 'OT'
                    ? `<span class="badge bg-warning text-dark">OT</span>`
                    : `<span class="badge bg-success">ทำงาน</span>`;

                html += `<tr class="emp-table-updated">
                    <td>${escHtml(emp.emp_id)}</td>
                    <td><strong>${escHtml(emp.full_name)}</strong></td>
                    <td>${statusHtml}</td>
                    <td>${buildLatestHtml(emp)}</td>
                    <td>${buildPlanHtml(emp)}</td>
                    <td>
                        <a href="${BASE_URL}/employee/edit_employee.php?id=${encodeURIComponent(emp.emp_id)}" class="text-primary me-2">แก้ไข</a>
                        <a href="${BASE_URL}/delete_data.php?id=${encodeURIComponent(emp.emp_id)}" class="text-danger" onclick="return confirm('ยืนยันลบพนักงาน ${escHtml(emp.full_name)} ?')">ลบ</a>
                    </td>
                </tr>`;
            });

            tbody.innerHTML = html;
        })
        .catch(err => console.error('Auto-refresh error:', err));
}

// Auto-refresh ทุก 15 วินาที
setInterval(refreshEmpTable, 15000);
</script>
</body>
</html>
