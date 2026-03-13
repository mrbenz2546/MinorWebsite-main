<?php
// ===============================
// planning.php | ระบบวางแผนงาน (Pro Edition)
// ===============================
session_start();
require_once 'auth_guard.php';
requireRole(['admin','super_admin']);
require_once 'connect.php';
require_once __DIR__ . '/repositories/MapRepository.php';
require_once __DIR__ . '/repositories/EmployeeRepository.php';

$view = $_GET['view'] ?? 'today';
$todayOnly = isset($_GET['view']) && $_GET['view'] === 'today';
$filterEmpId = $_GET['emp_id'] ?? '';

$mapRepo = new MapRepository();
$empRepo = new EmployeeRepository();

// ดึงสถานที่ + พนักงาน
$mapArray      = $mapRepo->findAll();
$empArray      = $empRepo->findAll();
$usedGroups    = $mapRepo->getUsedGroupNames();
$usedTypes     = $mapRepo->getUsedEquipmentTypes();
$empJobCounts  = $empRepo->getJobCounts();
$pageTitle = 'แผนงาน';
$pageCss = ['planning.css'];
$pageJs  = ['planning.js'];
require_once __DIR__ . '/layout/header.php';
?>

<!-- Toast Container -->
<div class="toast-container" id="toastContainer"></div>

<main class="container py-4" data-view="<?= htmlspecialchars($view) ?>">
<?php if (!$todayOnly): ?>
<h4 class="mb-3"><i class="fas fa-clipboard-list"></i> วางแผนงาน</h4>

<!-- ================= EMPLOYEE OVERVIEW ================= -->
<div class="card mb-4" id="empOverviewCard" style="<?= $view==='employee'?'display:none;':'' ?>">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-2" style="border-bottom:1px solid #eee;">
        <span class="fw-bold" style="font-size:0.92rem;">
            <i class="fas fa-users me-2 text-primary"></i>พนักงาน
            <span class="badge bg-primary ms-1" style="font-size:0.72rem;"><?= count($empJobCounts) ?></span>
        </span>
        <span class="text-muted" style="font-size:0.75rem;">กดเพื่อดูงานรายคน</span>
    </div>
    <div class="card-body py-3">
        <div class="emp-grid">
            <?php
            $colors = ['#3b82f6','#16a34a','#d97706','#8b5cf6','#ec4899','#06b6d4','#f43f5e','#10b981','#6366f1','#f59e0b'];
            foreach ($empJobCounts as $i => $emp):
                $active = (int)$emp['active_count'];
                $planned = (int)$emp['planned_count'];
                $total = (int)$emp['total_count'];
                $initial = mb_substr($emp['full_name'], 0, 1);
                $bgColor = $colors[$i % count($colors)];
                $tileClass = $active > 0 ? 'has-active' : ($planned > 0 ? 'has-planned' : 'has-none');
            ?>
            <a class="emp-tile <?= $tileClass ?>" href="planning.php?view=today&emp_id=<?= urlencode($emp['emp_id']) ?>">
                <div class="emp-tile-info">
                    <div class="emp-tile-name"><?= htmlspecialchars($emp['full_name']) ?></div>
                </div>
                <?php if ($total > 0): ?>
                    <span class="badge rounded-pill <?= $active > 0 ? 'bg-success' : 'bg-warning text-dark' ?>" style="font-size:0.8rem; min-width:24px;"><?= $total ?></span>
                <?php else: ?>
                    <span class="badge rounded-pill bg-light text-muted" style="font-size:0.75rem;">ว่าง</span>
                <?php endif; ?>
                <i class="fas fa-chevron-right emp-tile-arrow"></i>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php endif; // !$todayOnly ?>

<!-- ================= TAB SWITCH ================= -->
<?php if (!$todayOnly): ?>
<ul class="nav nav-tabs mb-3" id="viewTabs">
    <li class="nav-item">
        <a class="nav-link <?= $view==='today'?'active':'' ?>" href="#" onclick="switchView('today'); return false;">
            <i class="fas fa-calendar-day"></i> Today Planning
        </a>
    </li>
</ul>

<?php endif; // !$todayOnly (tabs) ?>

<!-- ================= ADD WORK FORM (Collapsible) ================= -->
<?php if (!$todayOnly): ?>
<div class="card mb-4" id="addWorkCard">
    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center" style="cursor:pointer;" onclick="toggleAddForm()">
        <span><i class="fas fa-plus"></i> เพิ่มแผนงานใหม่</span>
        <i class="fas fa-chevron-down" id="addFormToggleIcon" style="transition: transform 0.3s;"></i>
    </div>
    <div class="card-body" id="addFormBody">
        <form id="addWorkForm" onsubmit="return submitAddWork(event)">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">สถานที่ <span class="text-danger">*</span></label>
                    <select name="map_id" class="form-select" id="mapSelect" required onchange="onMapChange()">
                        <option value="">-- เลือกสถานที่ --</option>
                        <?php foreach ($mapArray as $m): ?>
                            <option value="<?= $m['id'] ?>"
                                data-contact="<?= htmlspecialchars($m['contact_name'] ?? '') ?>"
                                data-phone="<?= htmlspecialchars($m['contact_phone'] ?? '') ?>">
                                <?= htmlspecialchars($m['place_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div id="contactPreview" class="mt-1 small" style="display:none;"></div>
                </div>
                <div class="col-md-3">
                    <label class="form-label">พนักงาน <span class="text-danger">*</span></label>
                    <select name="emp_id" class="form-select" id="empSelect" required>
                        <option value="">-- เลือกพนักงาน --</option>
                        <?php foreach ($empArray as $e): ?>
                            <option value="<?= $e['emp_id'] ?>"
                                data-status="<?= htmlspecialchars($e['work_status'] ?? 'ว่าง') ?>">
                                <?= htmlspecialchars($e['full_name']) ?> (<?= $e['emp_id'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div id="empStatusPreview" class="mt-1 small" style="display:none;"></div>
                </div>
                <div class="col-md-3">
                    <label class="form-label">วัน-เวลาเริ่ม <span class="text-danger">*</span></label>
                    <input type="datetime-local" name="start_time" class="form-control" id="startTimeInput" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">สถานะ</label>
                    <select name="work_status" class="form-select" id="workStatusSelect">
                        <option value="planned">Planned (วางแผน)</option>
                        <option value="active">Active (เริ่มทันที)</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">ความสำคัญ</label>
                    <select name="priority" class="form-select">
                        <option value="normal" selected>ปกติ</option>
                        <option value="low">ต่ำ</option>
                        <option value="high">ด่วน</option>
                        <option value="critical">ด่วนมาก</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">ประเภทงาน</label>
                    <select name="category" class="form-select">
                        <option value="">-- ไม่ระบุ --</option>
                        <option value="Hardware">Hardware</option>
                        <option value="Software">Software</option>
                        <option value="Network">Network</option>
                        <option value="ติดตั้ง">ติดตั้ง</option>
                        <option value="บำรุงรักษา">บำรุงรักษา</option>
                        <option value="อื่นๆ">อื่นๆ</option>
                    </select>
                </div>
                <div class="w-100"></div>
                <div class="col-md-7">
                    <label class="form-label">รายละเอียดงาน</label>
                    <textarea name="job_detail" class="form-control auto-resize" rows="2" placeholder="ระบุรายละเอียดงาน..." oninput="autoResize(this)"></textarea>
                </div>
                <div class="col-md-5">
                    <label class="form-label">หมายเหตุเพิ่มเติม</label>
                    <textarea name="note" class="form-control auto-resize" rows="2" placeholder="หมายเหตุ (ถ้ามี)" oninput="autoResize(this)"></textarea>
                </div>
            </div>

            <!-- ================= อุปกรณ์ที่ส่งไปกับงาน ================= -->
            <hr>
            <div class="eq-panel">
                <div class="eq-panel-head">
                    <h6><i class="fas fa-toolbox me-2"></i>อุปกรณ์ที่ส่งไปกับงาน <span class="badge bg-light text-dark ms-2" id="eqCountBadge">0</span></h6>
                    <span class="small opacity-75"><i class="fas fa-list me-1"></i>เลือกอุปกรณ์จากรายการ</span>
                </div>

                <!-- Dropdown Picker -->
                <div class="eq-picker">
                    <div class="d-flex gap-2 align-items-center flex-wrap">
                        <select class="form-select form-select-sm" id="deviceDropdown" style="max-width:230px;">
                            <option value="">-- เลือกประเภทอุปกรณ์ --</option>
                            <option value="CPU">CPU</option>
                            <option value="Monitor">Monitor</option>
                            <option value="Printer">Printer</option>
                            <option value="Barcode Scanner">Barcode Scanner</option>
                            <option value="UPS">UPS</option>
                            <option value="Cash Drawer">Cash Drawer</option>
                            <option value="Cash Reader">Cash Reader</option>
                            <option value="HUB Switch">HUB Switch</option>
                            <option value="Router">Router</option>
                            <option value="Access Point">Access Point</option>
                            <option value="Keyboard">Keyboard</option>
                            <option value="Mouse">Mouse</option>
                        </select>
                        <span class="text-muted small">← เลือกแล้วเพิ่มทันที</span>
                        <div class="vr mx-1" style="opacity:0.2;"></div>
                        <button type="button" class="btn btn-sm btn-outline-success px-3" id="btnAddDevice">
                            <i class="fas fa-plus me-1"></i>สร้างอุปกรณ์ใหม่
                        </button>
                    </div>
                    <!-- Custom device inline form (hidden by default) -->
                    <div id="customDeviceForm" style="display:none; margin-top:10px;">
                        <div class="d-flex gap-2 align-items-center flex-wrap p-3 rounded" style="background:#f0f7ff; border:1px dashed #90cdf4;">
                            <i class="fas fa-keyboard text-primary"></i>
                            <input type="text" id="customDeviceName" class="form-control form-control-sm" placeholder="ชื่ออุปกรณ์ เช่น Tablet, Camera..." style="max-width:260px;" maxlength="100">
                            <button type="button" class="btn btn-sm btn-success" id="btnConfirmCustom">
                                <i class="fas fa-check me-1"></i>เพิ่ม
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="btnCancelCustom">ยกเลิก</button>
                        </div>
                    </div>
                </div>

                <!-- Selected Items -->
                <div class="eq-selected-hdr">
                    <span><i class="fas fa-check-circle me-1 text-success"></i>อุปกรณ์ที่เลือกแล้ว <span class="badge bg-success ms-1" id="eqSelectedCount">0</span></span>
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="clearAllPicked()" style="font-size:0.75rem;" id="btnClearAll" hidden>
                        <i class="fas fa-trash me-1"></i>ล้างทั้งหมด
                    </button>
                </div>
                <div id="eqSelectedList">
                    <div class="eq-sel-empty" id="eqSelEmpty"><i class="fas fa-inbox me-1"></i>ยังไม่ได้เลือกอุปกรณ์</div>
                </div>
            </div>

            <!-- hidden inputs สำหรับ devices ที่เลือก -->
            <div id="device-container"></div>

            <hr>

            <div class="d-flex gap-2 align-items-center">
                <button type="submit" class="btn btn-primary" id="btnSubmitWork">
                    <i class="fas fa-save me-1"></i>บันทึกแผนงาน
                </button>
                <button type="reset" class="btn btn-outline-secondary" onclick="resetForm()">
                    <i class="fas fa-redo me-1"></i>ล้างฟอร์ม
                </button>
                <div class="spinner-border spinner-border-sm text-primary ms-2" id="addSpinner" style="display:none;"></div>
            </div>
        </form>
    </div>
</div>

<?php endif; // !$todayOnly (form) ?>

<?php if ($todayOnly):
    $empNameFilter = '';
    if ($filterEmpId !== '') {
        $empAll = $empRepo->findAll();
        foreach ($empAll as $e) {
            if ($e['emp_id'] === $filterEmpId) { $empNameFilter = $e['full_name']; break; }
        }
    }
?>
<!-- hidden: emp_id filter -->
<input type="hidden" id="filterEmpId" value="<?= htmlspecialchars($filterEmpId) ?>">

<!-- ================= FILTER BAR ================= -->
<div class="filter-bar" id="filterBar">
    <?php if ($empNameFilter !== ''): ?>
    <div class="d-flex align-items-center gap-2">
        <span class="badge bg-dark fs-6 px-3 py-2">
            <i class="fas fa-user me-1"></i><?= htmlspecialchars($empNameFilter) ?>
        </span>
        <a href="planning.php?view=today" class="btn btn-sm btn-outline-secondary">
            <i class="fas fa-times me-1"></i>ดูทั้งหมด
        </a>
    </div>
    <?php endif; ?>
    <div class="d-flex align-items-center gap-2" id="datePickerGroup">
        <label class="form-label mb-0 fw-bold small">วันที่:</label>
        <input type="date" class="form-control form-control-sm" id="filterDate" value="<?= date('Y-m-d') ?>" style="width:160px;" onchange="refreshTable()">
        <button type="button" class="btn btn-sm btn-outline-primary" onclick="setToday()">วันนี้</button>
    </div>
    <div class="d-flex align-items-center gap-2">
        <label class="form-label mb-0 fw-bold small">ค้นหา:</label>
        <input type="text" class="form-control form-control-sm" id="filterSearch" placeholder="ค้นหา สถานที่/พนักงาน/งาน..." style="width:220px;" oninput="debounceRefresh()">
    </div>
    <div class="ms-auto">
        <span id="resultCount" style="display:none;"></span>
    </div>
</div>

<!-- ================= TABLE AREA ================= -->
<div id="tableArea" class="mt-3">
    <div class="text-center py-5">
        <div class="spinner-border text-primary"></div>
        <div class="text-muted mt-2">กำลังโหลดข้อมูล...</div>
    </div>
</div>
<?php endif; ?>

</main>

<!-- ========== MODAL รูปเช็คอิน ========== -->
<div class="modal fade" id="checkinPhotoModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:12px; overflow:hidden;">
            <div class="modal-header bg-success text-white py-2">
                <h6 class="modal-title mb-0"><i class="fas fa-camera me-2"></i>รูปเช็คอิน</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center p-2">
                <img id="checkinPhotoImg" src="" alt="checkin photo" style="max-width:100%; max-height:70vh; border-radius:8px;">
            </div>
        </div>
    </div>
</div>

<!-- ========== Datalist ========== -->
<datalist id="groupList">
    <option value="PC Storeback">
    <option value="POS#1">
    <option value="POS#2">
    <option value="POS#3">
    <option value="POS#4">
    <?php foreach ($usedGroups as $g): ?>
        <option value="<?= htmlspecialchars($g['group_name']) ?>">
    <?php endforeach; ?>
</datalist>
<datalist id="typeList">
    <option value="CPU">
    <option value="Monitor">
    <option value="Printer">
    <option value="Barcode Scanner">
    <option value="UPS">
    <option value="Cash Drawer">
    <option value="Cash Reader">
    <option value="HUB Switch">
    <option value="Router">
    <option value="Access Point">
    <option value="Keyboard">
    <option value="Mouse">
    <?php foreach ($usedTypes as $t): ?>
        <option value="<?= htmlspecialchars($t['equipment_type']) ?>">
    <?php endforeach; ?>
</datalist>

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
                        <?php foreach ($empArray as $e): ?>
                            <option value="<?= $e['emp_id'] ?>"><?= htmlspecialchars($e['full_name']) ?> (<?= $e['emp_id'] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                <button type="button" class="btn btn-success" onclick="confirmSwap()" id="btnConfirmSwap">
                    <i class="fas fa-check me-1"></i>ยืนยันเปลี่ยน
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ========== MODAL ปิดงาน ========== -->
<div class="modal fade" id="endWorkModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="fas fa-stop-circle me-2"></i>ปิดงาน</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="endWorkId">
                <div class="end-work-info">
                    <div class="mb-1"><strong><i class="fas fa-map-marker-alt me-1"></i>สถานที่:</strong> <span id="endPlace"></span></div>
                    <div class="mb-1"><strong><i class="fas fa-user me-1"></i>พนักงาน:</strong> <span id="endEmpName"></span></div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">วิธีแก้ไข / สรุปงาน</label>
                    <textarea class="form-control" id="endSolution" rows="3" placeholder="ระบุวิธีแก้ไขหรือสรุปงาน..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                <button type="button" class="btn btn-danger" onclick="confirmEndWork()" id="btnConfirmEnd">
                    <i class="fas fa-stop-circle me-1"></i>ยืนยันปิดงาน
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ========== MODAL ยืนยันลบ ========== -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h6 class="modal-title"><i class="fas fa-trash me-2"></i>ยืนยันลบงาน</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <input type="hidden" id="deleteWorkId">
                <p>ต้องการลบงานที่ <strong id="deletePlace"></strong> ?</p>
                <p class="text-muted small">การลบจะไม่สามารถกู้คืนได้</p>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">ยกเลิก</button>
                <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete()" id="btnConfirmDelete">
                    <i class="fas fa-trash me-1"></i>ลบ
                </button>
            </div>
        </div>
    </div>
</div>

<?php if (($_GET['view'] ?? '') === 'today'): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const el = document.getElementById('tableArea');
    if (el) setTimeout(() => el.scrollIntoView({ behavior: 'smooth', block: 'start' }), 300);
});
</script>
<?php endif; ?>
<?php require_once __DIR__ . '/layout/footer.php'; ?>
