<?php
// ===============================
// index.php | Dashboard หลัก
// ===============================
session_start();
require_once __DIR__ . '/auth_guard.php';
requireRole(['admin', 'super_admin']);
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

require_once __DIR__ . '/connect.php';
require_once __DIR__ . '/core/Database.php';
require_once __DIR__ . '/core/WorkStatus.php';
require_once __DIR__ . '/core/Routes.php';
require_once __DIR__ . '/repositories/WorkRepository.php';
require_once __DIR__ . '/repositories/EmployeeRepository.php';
require_once __DIR__ . '/repositories/HistoryRepository.php';

$pageTitle = 'Dashboard';
$pageCss   = ['index.css'];
$pageJs    = ['index.js'];
require_once __DIR__ . '/layout/header.php';

// ===============================
// Auto-sync: อัปเดต activity_status
// ===============================
$today = date('Y-m-d');
require_once __DIR__ . '/calendar/auto_update.php';

// ===============================
// ดึงข้อมูลผ่าน Repository
// ===============================
$workRepo = new WorkRepository();
$empRepo  = new EmployeeRepository();
$histRepo = new HistoryRepository();

// งานล่าสุด/ปัจจุบัน ต่อพนักงาน (UNION all statuses)
$latestWorkByEmp = [];
foreach ($workRepo->getLatestPerEmployee() as $row) {
    if (!isset($latestWorkByEmp[$row['emp_id']])) {
        $latestWorkByEmp[$row['emp_id']] = $row;
    }
}

// อุปกรณ์ active ต่อ work_id
$activeWorkDevices = [];
foreach ($workRepo->getActiveDevices() as $d) {
    $activeWorkDevices[$d['work_id']][] = $d;
}

// งานคงเหลือ (planned + active) ต่อพนักงาน
$remainWorkByEmp = [];
foreach ($workRepo->getRemainingByEmployee() as $tw) {
    $remainWorkByEmp[$tw['emp_id']][] = $tw;
}

// พนักงานที่ทำงานวันนี้
$employeesArr   = $empRepo->findByWorkDate($today);
$allEmpArr      = $empRepo->findAll();

// การ์ดแผนงาน + งานที่กำลังทำ (พร้อมข้อมูลติดต่อ)
$plannedWorksArr = $workRepo->findByStatusWithContact(WorkStatus::PLANNED);
$activeWorksArr  = $workRepo->findByStatusWithContact(WorkStatus::ACTIVE);
?>

<main class="container py-4">

<!-- ================= EMPLOYEE TABLE ================= -->
<h4 class="mb-2"><i class="fas fa-users me-2"></i>พนักงานที่ทำงานวันนี้</h4>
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
    $empId     = $e['emp_id'];
    $statusHtml = shiftBadge($e['shift_code'] ?? '');

    // ===== งานล่าสุด =====
    $latestHtml = "<span class='text-muted small'>-</span>";
    if (isset($latestWorkByEmp[$empId])) {
        $lw        = $latestWorkByEmp[$empId];
        $placeName = htmlspecialchars($lw['place_name']);
        $timeVal   = !empty($lw['start_time']) ? date('H:i', strtotime($lw['start_time'])) : '-';

        if ($lw['wstatus'] === WorkStatus::PLANNED) {
            $latestHtml = "<span class='badge bg-primary badge-work-status'>รอเริ่มงาน</span><br>"
                        . "<span class='fw-semibold small'>{$placeName}</span><br>"
                        . "<span class='text-muted work-time-label'><i class='fas fa-clock me-1'></i>เริ่ม {$timeVal} น.</span>";
        } elseif ($lw['wstatus'] === WorkStatus::ACTIVE) {
            $latestHtml = "<span class='badge bg-success badge-work-status'>กำลังทำ</span><br>"
                        . "<span class='fw-semibold small'>{$placeName}</span><br>"
                        . "<span class='text-muted work-time-label'><i class='fas fa-clock me-1'></i>เริ่ม {$timeVal} น.</span>";
        } else {
            $latestHtml = "<span class='badge bg-secondary badge-work-status'>จบงานแล้ว</span><br>"
                        . "<span class='fw-semibold small text-muted'>{$placeName}</span><br>"
                        . "<span class='text-muted work-time-label'><i class='fas fa-clock me-1'></i>จบ {$timeVal} น.</span>";
        }
    }

    // ===== งานคงเหลือ =====
    $empRemainWork = $remainWorkByEmp[$empId] ?? [];
    $cntRemain     = count($empRemainWork);
    $planHtml      = '<span class="plan-num">' . $cntRemain . '</span>';
?>
<tr>
    <td><?= htmlspecialchars($e['emp_id']) ?></td>
    <td><strong><?= htmlspecialchars($e['full_name']) ?></strong></td>
    <td><?= $statusHtml ?></td>
    <td><?= $latestHtml ?></td>
    <td><?= $planHtml ?></td>
    <td>
        <a href="<?= Routes::EMPLOYEE_EDIT ?>?id=<?= urlencode($empId) ?>" class="text-primary me-2">แก้ไข</a>
        <form action="<?= BASE_URL ?>/employee/delete_data.php" method="POST" style="display:inline;"
              onsubmit="return confirm('ยืนยันลบพนักงาน <?= htmlspecialchars($e['full_name']) ?> ?')">
            <?= csrfField() ?>
            <input type="hidden" name="id" value="<?= htmlspecialchars($empId) ?>">
            <button type="submit" class="btn btn-link text-danger p-0">ลบ</button>
        </form>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

<!-- ================= Quick Action ================= -->
<div class="d-flex justify-content-end gap-2 mb-3 mt-2">
    <a href="<?= Routes::PLANNING_TODAY ?>" class="btn btn-dark btn-lg shadow-sm">
        <i class="fas fa-calendar-day me-2"></i>แผนงานวันนี้
    </a>
    <a href="<?= Routes::PLANNING ?>" class="btn btn-dark btn-lg shadow-sm">
        <i class="fas fa-plus-circle me-2"></i>มอบหมายงาน
    </a>
</div>

<!-- ================= PLANNED + ACTIVE ================= -->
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
                                    <?= priorityBadge($p['priority'] ?? Priority::NORMAL) ?>
                                    <?php if (!empty($p['category'])): ?>
                                        <?= categoryBadge($p['category']) ?>
                                    <?php endif; ?>
                                </div>
                                <small class="text-muted">
                                    <i class="fas fa-user me-1"></i><?= htmlspecialchars($p['full_name']) ?>
                                    &nbsp;&middot;&nbsp;
                                    <i class="fas fa-clock me-1"></i><?= htmlspecialchars($p['start_time']) ?>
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
                                <a href="<?= Routes::PLANNING_TODAY ?>&emp_id=<?= urlencode($p['emp_id']) ?>"
                                   class="btn btn-sm btn-outline-secondary"
                                   title="ดูแผนงานวันนี้ของ <?= htmlspecialchars($p['full_name']) ?>">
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
            <div class="card-header bg-dark text-white d-flex align-items-center">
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
                                    <?= priorityBadge($a['priority'] ?? Priority::NORMAL) ?>
                                    <?php if (!empty($a['category'])): ?>
                                        <?= categoryBadge($a['category']) ?>
                                    <?php endif; ?>
                                </div>
                                <small class="text-muted">
                                    <i class="fas fa-user me-1"></i><?= htmlspecialchars($a['full_name']) ?>
                                    &nbsp;&middot;&nbsp;
                                    <i class="fas fa-clock me-1"></i><?= htmlspecialchars($a['start_time']) ?>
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
                                <a href="<?= Routes::PLANNING_TODAY ?>&emp_id=<?= urlencode($a['emp_id']) ?>"
                                   class="btn btn-sm btn-outline-secondary"
                                   title="ดูแผนงานวันนี้ของ <?= htmlspecialchars($a['full_name']) ?>">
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
                            <option value="<?= htmlspecialchars($emp['emp_id']) ?>">
                                <?= htmlspecialchars($emp['full_name']) ?> (<?= htmlspecialchars($emp['emp_id']) ?>)
                            </option>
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
