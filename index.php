<?php
// ===============================
// index.php | Dashboard หลัก
// ===============================
session_start();
require_once __DIR__ . '/auth_guard.php';
requireRole(['admin','super_admin']);
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');
require_once __DIR__ . '/connect.php';
require_once __DIR__ . '/core/Database.php';
require_once __DIR__ . '/repositories/WorkRepository.php';
require_once __DIR__ . '/repositories/EmployeeRepository.php';
require_once __DIR__ . '/repositories/HistoryRepository.php';

$pageTitle = 'Dashboard';
$pageCss   = ['index.css'];
$pageJs    = ['index.js'];
require_once __DIR__ . '/layout/header.php';

// ===============================
// วันนี้
// ===============================
$today = date('Y-m-d');

// Auto-sync: อัปเดต activity_status จากตารางงานวันนี้
require_once __DIR__ . '/calendar/auto_update.php';

// ===============================
// ดึงข้อมูลผ่าน Repository
// ===============================
$db       = Database::getInstance();
$workRepo = new WorkRepository();
$empRepo  = new EmployeeRepository();
$histRepo = new HistoryRepository();

// STEP 2 : งานล่าสุด / งานปัจจุบัน ต่อพนักงาน
$latestWorkByEmp = [];
$qLatestAll = $db->fetchAll("
    SELECT emp_id, id AS work_id, place_name, start_time, 'planned' AS status FROM work WHERE status='planned'
    UNION ALL
    SELECT emp_id, id AS work_id, place_name, start_time, 'active' AS status FROM work WHERE status='active'
    UNION ALL
    SELECT emp_id, id AS work_id, place_name, end_time AS start_time, 'done' AS status FROM history
    ORDER BY start_time DESC
");
foreach ($qLatestAll as $row) {
    if (!isset($latestWorkByEmp[$row['emp_id']])) {
        $latestWorkByEmp[$row['emp_id']] = $row;
    }
}

// STEP 2.5 : อุปกรณ์ของงาน active
$activeDevicesRaw = $workRepo->getActiveDevices();
$activeWorkDevices = [];
foreach ($activeDevicesRaw as $d) {
    $activeWorkDevices[$d['work_id']][] = $d;
}

// STEP 2.7 : งานคงเหลือ ต่อพนักงาน
$remainRaw = $workRepo->getRemainingByEmployee();
$remainWorkByEmp = [];
foreach ($remainRaw as $tw) {
    $remainWorkByEmp[$tw['emp_id']][] = $tw;
}

// งานเสร็จวันนี้ ต่อพนักงาน
$todayDoneRaw = $histRepo->getCompletedTodayByEmployee($today);
$todayDoneByEmp = [];
foreach ($todayDoneRaw as $td) {
    $todayDoneByEmp[$td['emp_id']][] = $td;
}

// STEP 3 : ดึงพนักงานที่ทำงานวันนี้
$employeesArr = $empRepo->findByWorkDate($today);

// STEP 3.5 : รายชื่อพนักงานทั้งหมด (สำหรับ modal เปลี่ยนพนักงาน)
$allEmpArr = $empRepo->findAll();

// STEP 4 : แผนงาน (planned)
$plannedWorksArr = $db->fetchAll("
    SELECT w.id AS work_id, ei.emp_id, ei.full_name, w.place_name, w.start_time,
           w.priority, w.category, m.contact_name, m.contact_phone
    FROM work w
    JOIN employee_info ei ON w.emp_id = ei.emp_id
    LEFT JOIN map m ON w.map_id = m.id
    WHERE w.status='planned'
    ORDER BY FIELD(w.priority,'critical','high','normal','low'), w.start_time
");

// STEP 5 : งานที่กำลังทำ (active)
$activeWorksArr = $db->fetchAll("
    SELECT w.id AS work_id, ei.emp_id, ei.full_name, w.place_name, w.start_time,
           w.priority, w.category, m.contact_name, m.contact_phone
    FROM work w
    JOIN employee_info ei ON w.emp_id = ei.emp_id
    LEFT JOIN map m ON w.map_id = m.id
    WHERE w.status='active'
    ORDER BY FIELD(w.priority,'critical','high','normal','low'), w.start_time DESC
");
?>

<main class="container py-4">

<!-- ================= EMPLOYEE TABLE ================= -->
<h4> พนักงานที่ทำงานวันนี้</h4>
<table class="table table-hover align-middle">
<thead class="table-dark">
<tr>
    <th>รหัส</th>
    <th>ชื่อ-นามสกุล</th>
    <th>กะงาน</th>
    <th>งานล่าสุด / งานปัจจุบัน</th>
    <th>งานคงเหลือ</th>
    <th>จัดการ</th>
</tr>
</thead>
<tbody id="empTableBody">
<?php foreach ($employeesArr as $e):
    $empId = $e['emp_id'];
    $statusHtml = shiftBadge($e['shift_code'] ?? '');

    $latestHtml = "<span class='text-muted'>-</span>";
    if (isset($latestWorkByEmp[$e['emp_id']])) {
        $lw = $latestWorkByEmp[$e['emp_id']];
        $wid = (int)$lw['work_id'];
        $placeName = htmlspecialchars($lw['place_name']);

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
                        . $devHtml;
        } elseif ($lw['status'] === 'active') {
            $latestHtml = "<span class='badge bg-success'>กำลังทำ</span><br>{$placeName}"
                        . $devHtml;
        } else {
            $latestHtml = "<span class='badge bg-secondary'>ล่าสุด</span><br>{$placeName}";
        }
    }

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
        <form action="<?= BASE_URL ?>/employee/delete_data.php" method="POST" style="display:inline;" onsubmit="return confirm('ยืนยันลบพนักงาน <?= htmlspecialchars($e['full_name']) ?> ?')">
            <?= csrfField() ?>
            <input type="hidden" name="id" value="<?= htmlspecialchars($e['emp_id']) ?>">
            <button type="submit" class="btn btn-link text-danger p-0">ลบ</button>
        </form>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

<!-- ================= Quick Action ================= -->

<div class="d-flex justify-content-end gap-2 mb-3 mt-2">
    <a href="<?= BASE_URL ?>/planning.php?view=today" class="btn btn-dark btn-lg shadow-sm">
        <i class="fas fa-calendar-day me-2"></i>แผนงานวันนี้
    </a>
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
                <span class="badge bg-light text-dark ms-auto"><?= count($plannedWorksArr) ?></span>
            </div>
            <div class="card-body p-0">
                <?php if (empty($plannedWorksArr)): ?>
                    <div class="text-muted text-center py-4"><i class="fas fa-inbox me-1"></i>ไม่มีแผนงาน</div>
                <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($plannedWorksArr as $p): ?>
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
                                <a href="<?= BASE_URL ?>/planning.php?view=today&emp_id=<?= urlencode($p['emp_id']) ?>" class="btn btn-sm btn-outline-secondary" title="ดูแผนงานวันนี้ของ <?= htmlspecialchars($p['full_name']) ?>">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <button class="btn btn-sm btn-outline-secondary" title="เปลี่ยนพนักงาน"
                                    onclick="openSwapModal(<?= $p['work_id'] ?>, '<?= htmlspecialchars(addslashes($p['full_name']), ENT_QUOTES) ?>', '<?= htmlspecialchars(addslashes($p['place_name']), ENT_QUOTES) ?>', '<?= $p['emp_id'] ?>')">
                                    <i class="fas fa-exchange-alt"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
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
                <span class="badge bg-success ms-auto"><?= count($activeWorksArr) ?></span>
            </div>
            <div class="card-body p-0">
                <?php if (empty($activeWorksArr)): ?>
                    <div class="text-muted text-center py-4"><i class="fas fa-inbox me-1"></i>ไม่มีงานที่กำลังทำ</div>
                <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($activeWorksArr as $a): ?>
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
                                <a href="<?= BASE_URL ?>/planning.php?view=today&emp_id=<?= urlencode($a['emp_id']) ?>" class="btn btn-sm btn-outline-secondary" title="ดูแผนงานวันนี้ของ <?= htmlspecialchars($a['full_name']) ?>">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <button class="btn btn-sm btn-outline-secondary" title="เปลี่ยนพนักงาน"
                                    onclick="openSwapModal(<?= $a['work_id'] ?>, '<?= htmlspecialchars(addslashes($a['full_name']), ENT_QUOTES) ?>', '<?= htmlspecialchars(addslashes($a['place_name']), ENT_QUOTES) ?>', '<?= $a['emp_id'] ?>')">
                                    <i class="fas fa-exchange-alt"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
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
                        <?php foreach ($allEmpArr as $emp): ?>
                            <option value="<?= $emp['emp_id'] ?>"><?= htmlspecialchars($emp['full_name']) ?> (<?= $emp['emp_id'] ?>)</option>
                        <?php endforeach; ?>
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

<?php require_once __DIR__ . '/layout/footer.php'; ?>
