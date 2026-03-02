<?php
// ===============================
// planning.php | ระบบวางแผนงาน (Pro Edition)
// ===============================
session_start();
require_once 'auth_guard.php';
requireRole(['admin','super_admin']);
require_once 'connect.php';

$view = $_GET['view'] ?? 'today';

// ดึงสถานที่ + พนักงาน
$maps = $conn->query("SELECT * FROM map ORDER BY place_name");
$mapArray = [];
while ($m = $maps->fetch_assoc()) {
    $mapArray[] = $m;
}

$empList = $conn->query("SELECT * FROM employee_info ORDER BY emp_id");
$empArray = [];
while ($e = $empList->fetch_assoc()) {
    $empArray[] = $e;
}

// ดึง group_name + equipment_type ที่เคยใช้
$usedGroups = $conn->query("SELECT DISTINCT group_name FROM store_equipment ORDER BY group_name");
$usedTypes  = $conn->query("SELECT DISTINCT equipment_type FROM store_equipment ORDER BY equipment_type");

// ดึงจำนวนงานแต่ละพนักงาน
$empJobCounts = [];
$empJobQ = $conn->query("
    SELECT ei.emp_id, ei.full_name,
        SUM(w.status = 'active') AS active_count,
        SUM(w.status = 'planned') AS planned_count,
        COUNT(w.id) AS total_count
    FROM employee_info ei
    LEFT JOIN work w ON ei.emp_id = w.emp_id
    GROUP BY ei.emp_id
    ORDER BY (SUM(w.status = 'active') + SUM(w.status = 'planned')) DESC, ei.full_name
");
while ($ej = $empJobQ->fetch_assoc()) {
    $empJobCounts[] = $ej;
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
    <style>
        /* ===== Toast ===== */
        .toast-container { position: fixed; top: 80px; right: 20px; z-index: 9999; }

        /* ===== Filter Bar ===== */
        .filter-bar { background: #f8f9fa; border-radius: 10px; padding: 12px 16px; margin-bottom: 16px; border: 1px solid #e2e8f0; display: flex; flex-wrap: wrap; gap: 0.5rem; align-items: center; }
        .filter-bar .form-control-sm, .filter-bar .form-select-sm { font-size: 0.82rem; }

        /* ===== Work Table ===== */
        .work-table th { font-size: 0.82rem; white-space: nowrap; vertical-align: middle; }
        .work-table td { font-size: 0.85rem; vertical-align: middle; }
        .work-table tr { transition: background 0.2s; }
        .work-table tr:hover { background: #f0f7ff !important; }
        .work-table tr.highlight-new { animation: highlightRow 2s ease; }
        @keyframes highlightRow { 0% { background: #c6f6d5; } 100% { background: transparent; } }
        .work-table tr.fade-out { animation: fadeOutRow 0.4s ease forwards; }
        @keyframes fadeOutRow { to { opacity: 0; transform: translateX(30px); } }

        /* ===== Action Buttons ===== */
        .btn-action { font-size: 0.78rem; padding: 3px 8px; border-radius: 6px; }

        /* ===== Employee Card (Simplified) ===== */
        .emp-card { border-radius: 10px; border: 1px solid #e2e8f0; margin-bottom: 14px; overflow: hidden; background: #fff; }
        .emp-card-hdr { padding: 10px 16px; background: #f8f9fa; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e2e8f0; }
        .emp-work-row { display: flex; align-items: center; gap: 12px; padding: 10px 16px; border-bottom: 1px solid #f0f0f0; transition: background 0.15s; }
        .emp-work-row:last-child { border-bottom: none; }
        .emp-work-row:hover { background: #f8fbff; }
        .emp-work-row.active { background: #f0fff4; border-left: 3px solid #38a169; }
        .emp-work-info { flex: 1; min-width: 0; }
        .emp-work-place { font-weight: 600; font-size: 0.9rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .emp-work-sub { font-size: 0.75rem; color: #888; margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .emp-work-eq { font-size: 0.8rem; white-space: nowrap; flex-shrink: 0; max-width: 200px; overflow: hidden; text-overflow: ellipsis; }
        .emp-work-actions { display: flex; gap: 4px; align-items: center; flex-shrink: 0; white-space: nowrap; }

        /* ===== Equipment Picker Panel ===== */
        .eq-panel { border-radius: 12px; overflow: hidden; border: 1px solid #cbd5e0; box-shadow: 0 2px 12px rgba(0,0,0,0.07); }
        .eq-panel-head { background: linear-gradient(135deg, #1a365d 0%, #2b6cb0 100%); color: #fff; padding: 12px 16px; display: flex; justify-content: space-between; align-items: center; }
        .eq-panel-head h6 { margin: 0; font-size: 0.92rem; font-weight: 600; }
        .eq-tab-bar { display: flex; background: #edf2f7; border-bottom: 2px solid #e2e8f0; }
        .eq-tab { flex: 1; text-align: center; padding: 10px 12px; font-size: 0.82rem; font-weight: 600; color: #718096; cursor: pointer; transition: all 0.2s; border-bottom: 3px solid transparent; }
        .eq-tab:hover { color: #2b6cb0; background: #f7fafc; }
        .eq-tab.active { color: #2b6cb0; border-bottom-color: #2b6cb0; background: #fff; }
        .eq-picker { padding: 14px 16px; }
        .eq-picker-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(90px, 1fr)); gap: 10px; }
        .eq-card { display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 12px 6px; border-radius: 10px; border: 2px solid #e2e8f0; background: #fff; cursor: pointer; transition: all 0.2s ease; user-select: none; min-height: 80px; }
        .eq-card:hover { border-color: #90cdf4; background: #ebf8ff; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(43,108,176,0.15); }
        .eq-card:active { transform: translateY(0); }
        .eq-card .eq-card-icon { width: 38px; height: 38px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1rem; color: #fff; margin-bottom: 6px; }
        .eq-card .eq-card-name { font-size: 0.72rem; font-weight: 600; color: #2d3748; text-align: center; line-height: 1.2; }
        .eq-selected-hdr { padding: 10px 16px; background: #edf2f7; border-top: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0; font-size: 0.82rem; font-weight: 700; color: #2d3748; display: flex; justify-content: space-between; align-items: center; }
        .eq-sel-item { display: flex; gap: 8px; align-items: center; padding: 8px 16px; border-bottom: 1px solid #f0f0f0; animation: eqSlideIn 0.25s ease; }
        .eq-sel-item:hover { background: #f7fafc; }
        @keyframes eqSlideIn { from { opacity: 0; transform: translateX(-10px); } to { opacity: 1; transform: translateX(0); } }
        .eq-sel-icon { width: 30px; height: 30px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 0.8rem; color: #fff; flex-shrink: 0; }
        .eq-sel-name { font-weight: 600; font-size: 0.82rem; color: #1a202c; flex: 1; min-width: 0; }
        .eq-sel-detail { font-size: 0.75rem; color: #718096; }
        .eq-sel-controls { display: flex; gap: 4px; align-items: center; flex-shrink: 0; }
        .eq-sel-controls .form-select-sm, .eq-sel-controls .form-control-sm { font-size: 0.76rem !important; padding: 2px 6px !important; }
        .eq-sel-empty { text-align: center; padding: 20px; color: #a0aec0; font-size: 0.85rem; }
        .eq-store-section { padding: 14px 16px; }
        .eq-store-row { display: flex; gap: 10px; align-items: flex-end; flex-wrap: wrap; margin-bottom: 12px; }
        .eq-store-item { display: flex; gap: 8px; align-items: center; padding: 8px 12px; border: 1px solid #e2e8f0; border-radius: 8px; cursor: pointer; transition: all 0.15s; }
        .eq-store-item:hover { border-color: #90cdf4; background: #ebf8ff; }
        .eq-store-item.picked { background: #c6f6d5; border-color: #38a169; }
        .eq-inline-form { background: #f0f7ff; border-top: 2px solid #90cdf4; padding: 12px 16px; }
        .eq-inline-form .form-control-sm, .eq-inline-form .form-select-sm { font-size: 0.82rem; }
        .eq-inline-form.editing { background: #fffbeb; border-top-color: #f6ad55; }
        .eq-form-title { font-size: 0.82rem; font-weight: 600; color: #2b6cb0; margin-bottom: 8px; }
        .eq-inline-form.editing .eq-form-title { color: #c05621; }

        /* ===== Collapse Animation ===== */
        .form-collapse { transition: max-height 0.4s ease, opacity 0.3s ease; overflow: hidden; }

        /* ===== Checkin Thumbnail ===== */
        .checkin-thumb { width: 32px; height: 32px; border-radius: 6px; object-fit: cover; border: 2px solid #38a169; cursor: pointer; vertical-align: middle; margin-left: 4px; transition: transform 0.15s, box-shadow 0.15s; }
        .checkin-thumb:hover { transform: scale(1.3); box-shadow: 0 2px 8px rgba(0,0,0,0.2); }

        /* ===== End Work Modal ===== */
        .end-work-info { background: #f8f9fa; border-radius: 8px; padding: 12px; margin-bottom: 12px; }

        /* ===== Employee Overview Grid ===== */
        .emp-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 12px; }
        .emp-tile {
            display: flex; align-items: center; gap: 12px;
            padding: 14px 16px;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
            color: inherit;
        }
        .emp-tile:hover {
            border-color: #3b82f6;
            box-shadow: 0 4px 15px rgba(59,130,246,0.12);
            transform: translateY(-2px);
            color: inherit;
        }
        .emp-tile.has-active { border-left: 3.5px solid #16a34a; }
        .emp-tile.has-planned { border-left: 3.5px solid #d97706; }
        .emp-tile.has-none { border-left: 3.5px solid #e2e8f0; }
        .emp-avatar {
            width: 40px; height: 40px;
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-weight: 700; font-size: 0.9rem;
            color: #fff; flex-shrink: 0;
        }
        .emp-tile-info { flex: 1; min-width: 0; }
        .emp-tile-name { font-weight: 700; font-size: 0.88rem; color: #1e293b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .emp-tile-badges { display: flex; gap: 4px; margin-top: 3px; flex-wrap: wrap; }
        .emp-tile-badges .badge { font-size: 0.68rem; font-weight: 600; padding: 2px 7px; border-radius: 6px; }
        .emp-tile-arrow { color: #cbd5e1; font-size: 0.8rem; transition: transform 0.2s; }
        .emp-tile:hover .emp-tile-arrow { transform: translateX(3px); color: #3b82f6; }
    </style>
</head>
<body>

<div class="sticky-top">
<?php include 'layout/navbar.php'; ?>
</div>

<!-- Toast Container -->
<div class="toast-container" id="toastContainer"></div>

<main class="container py-4">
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
            <a class="emp-tile <?= $tileClass ?>" href="#" onclick="goToEmployee('<?= htmlspecialchars($emp['full_name'], ENT_QUOTES) ?>'); return false;">
                <div class="emp-avatar" style="background:<?= $bgColor ?>;"><?= $initial ?></div>
                <div class="emp-tile-info">
                    <div class="emp-tile-name"><?= htmlspecialchars($emp['full_name']) ?></div>
                    <div class="emp-tile-badges">
                        <?php if ($active > 0): ?>
                            <span class="badge bg-success"><?= $active ?> Active</span>
                        <?php endif; ?>
                        <?php if ($planned > 0): ?>
                            <span class="badge bg-warning text-dark"><?= $planned ?> Planned</span>
                        <?php endif; ?>
                        <?php if ($total === 0): ?>
                            <span class="badge bg-light text-muted">ว่าง</span>
                        <?php endif; ?>
                    </div>
                </div>
                <i class="fas fa-chevron-right emp-tile-arrow"></i>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- ================= TAB SWITCH ================= -->
<ul class="nav nav-tabs mb-3" id="viewTabs">
    <li class="nav-item">
        <a class="nav-link <?= $view==='today'?'active':'' ?>" href="#" onclick="switchView('today'); return false;">
            <i class="fas fa-calendar-day"></i> Today Planning
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $view==='employee'?'active':'' ?>" href="#" onclick="switchView('employee'); return false;">
            <i class="fas fa-users"></i> Employee Planning
        </a>
    </li>
</ul>

<!-- ================= ADD WORK FORM (Collapsible) ================= -->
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
                <div class="col-md-6">
                    <label class="form-label">รายละเอียดงาน</label>
                    <input type="text" name="job_detail" class="form-control" placeholder="ระบุรายละเอียดงาน...">
                </div>
                <div class="col-md-6">
                    <label class="form-label">หมายเหตุเพิ่มเติม</label>
                    <input type="text" name="note" class="form-control" placeholder="หมายเหตุ (ถ้ามี)">
                </div>
            </div>

            <!-- ================= อุปกรณ์ที่ส่งไปกับงาน ================= -->
            <hr>
            <div class="eq-panel">
                <div class="eq-panel-head">
                    <h6><i class="fas fa-toolbox me-2"></i>อุปกรณ์ที่ส่งไปกับงาน <span class="badge bg-light text-dark ms-2" id="eqCountBadge">0</span></h6>
                    <span class="small opacity-75"><i class="fas fa-hand-pointer me-1"></i>กดเลือกอุปกรณ์ด้านล่าง</span>
                </div>

                <div class="eq-tab-bar">
                    <div class="eq-tab active" id="tabPicker" onclick="switchEqTab('picker')"><i class="fas fa-th me-1"></i>เลือกอุปกรณ์</div>
                    <div class="eq-tab" id="tabStore" onclick="switchEqTab('store')"><i class="fas fa-store me-1"></i>จากสาขา</div>
                </div>

                <!-- Tab 1: Item Picker Grid -->
                <div id="eqPickerSection" class="eq-picker">
                    <div class="eq-picker-grid">
                        <div class="eq-card" onclick="pickItem('CPU')">
                            <div class="eq-card-icon" style="background:#3182ce;"><i class="fas fa-microchip"></i></div>
                            <div class="eq-card-name">CPU</div>
                        </div>
                        <div class="eq-card" onclick="pickItem('Monitor')">
                            <div class="eq-card-icon" style="background:#319795;"><i class="fas fa-desktop"></i></div>
                            <div class="eq-card-name">Monitor</div>
                        </div>
                        <div class="eq-card" onclick="pickItem('Printer')">
                            <div class="eq-card-icon" style="background:#805ad5;"><i class="fas fa-print"></i></div>
                            <div class="eq-card-name">Printer</div>
                        </div>
                        <div class="eq-card" onclick="pickItem('Barcode Scanner')">
                            <div class="eq-card-icon" style="background:#dd6b20;"><i class="fas fa-barcode"></i></div>
                            <div class="eq-card-name">Scanner</div>
                        </div>
                        <div class="eq-card" onclick="pickItem('UPS')">
                            <div class="eq-card-icon" style="background:#e53e3e;"><i class="fas fa-car-battery"></i></div>
                            <div class="eq-card-name">UPS</div>
                        </div>
                        <div class="eq-card" onclick="pickItem('Cash Drawer')">
                            <div class="eq-card-icon" style="background:#38a169;"><i class="fas fa-cash-register"></i></div>
                            <div class="eq-card-name">Cash Drawer</div>
                        </div>
                        <div class="eq-card" onclick="pickItem('Cash Reader')">
                            <div class="eq-card-icon" style="background:#d69e2e;"><i class="fas fa-money-bill-wave"></i></div>
                            <div class="eq-card-name">Cash Reader</div>
                        </div>
                        <div class="eq-card" onclick="pickItem('Router')">
                            <div class="eq-card-icon" style="background:#5a67d8;"><i class="fas fa-wifi"></i></div>
                            <div class="eq-card-name">Router</div>
                        </div>
                        <div class="eq-card" onclick="pickItem('HUB Switch')">
                            <div class="eq-card-icon" style="background:#2b6cb0;"><i class="fas fa-network-wired"></i></div>
                            <div class="eq-card-name">HUB Switch</div>
                        </div>
                        <div class="eq-card" onclick="pickItem('Access Point')">
                            <div class="eq-card-icon" style="background:#00b5d8;"><i class="fas fa-broadcast-tower"></i></div>
                            <div class="eq-card-name">Access Point</div>
                        </div>
                        <div class="eq-card" onclick="pickItem('Keyboard')">
                            <div class="eq-card-icon" style="background:#718096;"><i class="fas fa-keyboard"></i></div>
                            <div class="eq-card-name">Keyboard</div>
                        </div>
                        <div class="eq-card" onclick="pickItem('Mouse')">
                            <div class="eq-card-icon" style="background:#718096;"><i class="fas fa-mouse"></i></div>
                            <div class="eq-card-name">Mouse</div>
                        </div>
                    </div>
                    <div class="d-flex gap-2 mt-3 align-items-center">
                        <input type="text" class="form-control form-control-sm" id="customItemName" placeholder="พิมพ์ชื่ออุปกรณ์อื่นๆ..." style="max-width:250px;">
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="pickCustomItem()"><i class="fas fa-plus me-1"></i>เพิ่ม</button>
                    </div>
                </div>

                <!-- Tab 2: Store Equipment -->
                <div id="eqStoreSection" class="eq-store-section" style="display:none;">
                    <div class="eq-store-row">
                        <div>
                            <label class="form-label mb-1" style="font-size:0.8rem; font-weight:600;">กลุ่มอุปกรณ์</label>
                            <select class="form-select form-select-sm" id="eqGroupSelect" onchange="onGroupChange()" style="min-width:200px;">
                                <option value="">-- เลือกสถานที่ก่อน --</option>
                            </select>
                        </div>
                        <button type="button" class="btn btn-sm btn-primary" onclick="openEquipForm()"><i class="fas fa-plus me-1"></i>เพิ่มอุปกรณ์สาขา</button>
                    </div>
                    <div id="storeEquipBody"></div>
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

                <!-- ฟอร์มเพิ่ม/แก้ไข อุปกรณ์สาขา -->
                <div id="eqAddForm" class="eq-inline-form" style="display:none;">
                    <input type="hidden" id="eqId" value="">
                    <div class="eq-form-title" id="eqFormTitle">
                        <i class="fas fa-plus-circle me-1"></i> เพิ่มอุปกรณ์ใหม่
                    </div>
                    <div class="row g-2">
                        <div class="col-6 col-md-3">
                            <input type="text" class="form-control form-control-sm" id="eqGroupName" list="groupList" placeholder="กลุ่ม เช่น POS#1">
                        </div>
                        <div class="col-6 col-md-3">
                            <input type="text" class="form-control form-control-sm" id="eqType" list="typeList" placeholder="ประเภท เช่น CPU">
                        </div>
                        <div class="col-6 col-md-3">
                            <input type="text" class="form-control form-control-sm" id="eqBrandModel" placeholder="ยี่ห้อ/รุ่น">
                        </div>
                        <div class="col-6 col-md-3">
                            <input type="text" class="form-control form-control-sm" id="eqSerial" placeholder="Serial Number">
                        </div>
                    </div>
                    <div class="row g-2 mt-1">
                        <div class="col-4 col-md-1">
                            <input type="number" class="form-control form-control-sm" id="eqQty" value="1" min="1" title="จำนวน">
                        </div>
                        <div class="col-4 col-md-2">
                            <select class="form-select form-select-sm" id="eqStatus">
                                <option value="active">ใช้งาน</option>
                                <option value="inactive">ไม่ใช้</option>
                                <option value="maintenance">ซ่อมบำรุง</option>
                            </select>
                        </div>
                        <div class="col-4 col-md-3">
                            <input type="text" class="form-control form-control-sm" id="eqNote" placeholder="หมายเหตุ">
                        </div>
                        <div class="col-4 col-md-1">
                            <input type="number" class="form-control form-control-sm" id="eqSortOrder" value="0" min="0" title="ลำดับ">
                        </div>
                        <div class="col-8 col-md-2 d-flex gap-1">
                            <button type="button" class="btn btn-sm btn-success flex-fill" onclick="saveEquip()"><i class="fas fa-save me-1"></i>บันทึก</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="cancelEquipForm()"><i class="fas fa-times"></i></button>
                        </div>
                    </div>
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

<!-- ================= FILTER BAR ================= -->
<div class="filter-bar" id="filterBar">
    <div class="d-flex align-items-center gap-2" id="datePickerGroup" style="<?= $view==='employee'?'display:none !important;':'' ?>">
        <label class="form-label mb-0 fw-bold small">วันที่:</label>
        <input type="date" class="form-control form-control-sm" id="filterDate" value="<?= date('Y-m-d') ?>" style="width:160px;" onchange="refreshTable()">
        <button type="button" class="btn btn-sm btn-outline-primary" onclick="setToday()">วันนี้</button>
    </div>
    <div class="d-flex align-items-center gap-2">
        <label class="form-label mb-0 fw-bold small">ค้นหา:</label>
        <input type="text" class="form-control form-control-sm" id="filterSearch" placeholder="ค้นหา สถานที่/พนักงาน/งาน..." style="width:220px;" oninput="debounceRefresh()">
    </div>
    <div class="ms-auto">
        <span class="badge bg-dark" id="resultCount">-</span>
    </div>
</div>

<!-- ================= TABLE AREA ================= -->
<div id="tableArea" class="mt-3">
    <div class="text-center py-5">
        <div class="spinner-border text-primary"></div>
        <div class="text-muted mt-2">กำลังโหลดข้อมูล...</div>
    </div>
</div>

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
    <?php if ($usedGroups): while ($g = $usedGroups->fetch_assoc()): ?>
        <option value="<?= htmlspecialchars($g['group_name']) ?>">
    <?php endwhile; endif; ?>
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
    <?php if ($usedTypes): while ($t = $usedTypes->fetch_assoc()): ?>
        <option value="<?= htmlspecialchars($t['equipment_type']) ?>">
    <?php endwhile; endif; ?>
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/main.js"></script>
<script>
// =============================================
// STATE
// =============================================
let currentView = '<?= $view ?>';
let currentMapId = null;
let pickedItems = [];
let pickIdx = 0;
let allGroupsData = [];
let refreshTimer = null;
let debounceTimer = null;

// =============================================
// INIT
// =============================================
document.addEventListener('DOMContentLoaded', () => {
    // ตั้งค่า datetime-local เป็นตอนนี้
    const now = new Date();
    now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
    document.getElementById('startTimeInput').value = now.toISOString().slice(0, 16);

    // ซ่อน form/summary/filter ถ้าเริ่มที่ employee view
    if (currentView === 'employee') {
        document.getElementById('addWorkCard').style.display = 'none';
        document.getElementById('summaryCards').style.display = 'none';
        document.getElementById('datePickerGroup').style.display = 'none';
    }

    // โหลดข้อมูลตาราง
    refreshTable();

    // Auto-refresh ทุก 30 วินาที
    refreshTimer = setInterval(refreshTable, 30000);
});

// =============================================
// TOAST NOTIFICATIONS
// =============================================
function showToast(message, type = 'success') {
    const container = document.getElementById('toastContainer');
    const icons = { success: 'fa-check-circle', error: 'fa-exclamation-circle', warning: 'fa-exclamation-triangle', info: 'fa-info-circle' };
    const bgs = { success: '#38a169', error: '#e53e3e', warning: '#dd6b20', info: '#3182ce' };

    const toast = document.createElement('div');
    toast.className = 'toast show align-items-center text-white border-0';
    toast.style.cssText = 'background:' + bgs[type] + '; min-width:300px; margin-bottom:8px; border-radius:10px; box-shadow:0 4px 16px rgba(0,0,0,0.2);';
    toast.innerHTML = '<div class="d-flex"><div class="toast-body"><i class="fas ' + icons[type] + ' me-2"></i>' + message + '</div><button type="button" class="btn-close btn-close-white me-2 m-auto" onclick="this.closest(\'.toast\').remove()"></button></div>';
    container.appendChild(toast);
    setTimeout(() => { toast.classList.add('fade'); setTimeout(() => toast.remove(), 300); }, 4000);
}

// =============================================
// VIEW SWITCH
// =============================================
function switchView(view) {
    currentView = view;
    document.querySelectorAll('#viewTabs .nav-link').forEach(el => el.classList.remove('active'));
    document.querySelectorAll('#viewTabs .nav-link')[view === 'today' ? 0 : 1].classList.add('active');
    const isToday = view === 'today';
    document.getElementById('datePickerGroup').style.display = isToday ? '' : 'none';
    document.getElementById('addWorkCard').style.display = isToday ? '' : 'none';
    document.getElementById('empOverviewCard').style.display = isToday ? '' : 'none';
    history.replaceState(null, '', 'planning.php?view=' + view);
    refreshTable();
}

function goToEmployee(name) {
    switchView('employee');
    document.getElementById('filterSearch').value = name;
    debounceRefresh();
}

// =============================================
// FILTER
// =============================================
function setToday() {
    document.getElementById('filterDate').value = new Date().toISOString().split('T')[0];
    refreshTable();
}

function clearFilters() {
    document.getElementById('filterSearch').value = '';
    if (currentView === 'today') {
        document.getElementById('filterDate').value = new Date().toISOString().split('T')[0];
    }
    refreshTable();
}

function debounceRefresh() {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(refreshTable, 300);
}

// =============================================
// REFRESH TABLE (AJAX)
// =============================================
function refreshTable() {
    const params = new URLSearchParams({
        view: currentView,
        search: document.getElementById('filterSearch').value,
    });
    if (currentView === 'today') {
        params.set('date', document.getElementById('filterDate').value);
    }

    fetch('work/get_works_ajax.php?' + params)
    .then(r => r.json())
    .then(data => {
        if (!data.ok) { showToast(data.msg || 'โหลดข้อมูลไม่สำเร็จ', 'error'); return; }

        // Update result count
        document.getElementById('resultCount').textContent = data.count + ' งาน';

        // Render table
        if (currentView === 'today') {
            renderTodayTable(data.works, data.date);
        } else {
            renderEmployeeTable(data.employees);
        }
    })
    .catch(err => {
        console.error(err);
        document.getElementById('tableArea').innerHTML = '<div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-2"></i>โหลดข้อมูลไม่สำเร็จ</div>';
    });
}

// =============================================
// RENDER: TODAY TABLE
// =============================================
function renderTodayTable(works, date) {
    const area = document.getElementById('tableArea');

    if (works.length === 0) {
        const d = new Date(date);
        area.innerHTML = '<div class="card"><div class="card-header bg-dark text-white"><i class="fas fa-calendar-day me-1"></i> แผนงานวันที่ ' + formatDateTH(date) + '</div><div class="card-body text-center text-muted py-5"><i class="fas fa-inbox fa-3x mb-3 d-block opacity-25"></i>ไม่มีแผนงานในวันที่เลือก</div></div>';
        return;
    }

    let html = '<div class="card"><div class="card-header bg-dark text-white d-flex justify-content-between"><span><i class="fas fa-calendar-day me-1"></i> แผนงานวันที่ ' + formatDateTH(date) + '</span><span class="badge bg-light text-dark">' + works.length + ' งาน</span></div>';
    html += '<div class="card-body p-0"><div class="table-responsive"><table class="table table-hover work-table mb-0">';
    html += '<thead class="table-light"><tr><th>#</th><th>สถานที่</th><th>ติดต่อสาขา</th><th>พนักงาน</th><th>เวลา</th><th>ความสำคัญ</th><th>ประเภท</th><th>รายละเอียด</th><th>สถานะ</th><th>อุปกรณ์</th><th style="min-width:180px;">จัดการ</th></tr></thead>';
    html += '<tbody>';

    works.forEach((w, i) => {
        html += '<tr id="work-row-' + w.work_id + '">';
        html += '<td class="text-muted">' + (i+1) + '</td>';
        html += '<td><strong>' + esc(w.place_name) + '</strong></td>';
        html += '<td class="small">' + renderContact(w.contact) + '</td>';
        html += '<td>' + esc(w.full_name) + '</td>';
        html += '<td>' + formatTime(w.start_time) + '</td>';
        html += '<td>' + priorityBadge(w.priority) + '</td>';
        html += '<td>' + categoryBadge(w.category) + '</td>';
        html += '<td class="small">' + esc(w.job_detail || '-') + '</td>';
        html += '<td>' + statusBadge(w.status) + renderCheckinPhoto(w.checkin_photo) + '</td>';
        html += '<td>' + renderDevices(w.devices) + '</td>';
        html += '<td>' + renderActions(w) + '</td>';
        html += '</tr>';
    });

    html += '</tbody></table></div></div></div>';
    area.innerHTML = html;
}

// =============================================
// RENDER: EMPLOYEE TABLE
// =============================================
function renderEmployeeTable(employees) {
    const area = document.getElementById('tableArea');

    if (!employees || employees.length === 0) {
        area.innerHTML = '<div class="text-center text-muted py-5"><i class="fas fa-inbox fa-3x mb-3 d-block opacity-25"></i>ไม่มีแผนงาน</div>';
        return;
    }

    let html = '';
    employees.forEach(emp => {
        const planned = emp.works.filter(w => w.status === 'planned').length;
        const active = emp.works.filter(w => w.status === 'active').length;

        html += '<div class="emp-card">';

        // Header
        html += '<div class="emp-card-hdr">';
        html += '<div class="d-flex align-items-center gap-2">';
        html += '<strong>' + esc(emp.info.full_name) + '</strong>';
        html += '<span class="text-muted" style="font-size:0.8rem;">' + esc(emp.info.emp_id) + '</span>';
        html += '</div>';
        html += '<div class="d-flex gap-1 align-items-center">';
        if (planned > 0) html += '<span class="badge bg-warning text-dark">' + planned + ' รอ</span>';
        if (active > 0) html += '<span class="badge bg-success">' + active + ' ทำ</span>';
        html += '</div></div>';

        // Work rows
        emp.works.forEach(w => {
            const isActive = w.status === 'active';
            html += '<div class="emp-work-row' + (isActive ? ' active' : '') + '" id="work-row-' + w.work_id + '">';

            // Left: info
            html += '<div class="emp-work-info">';
            html += '<div class="emp-work-place">' + esc(w.place_name) + ' ' + priorityBadge(w.priority);
            if (w.category) html += ' ' + categoryBadge(w.category);
            html += '</div>';

            // Sub-line: time + contact + detail
            let sub = '<i class="fas fa-clock me-1"></i>' + formatDateTime(w.start_time);
            if (w.contact && w.contact.phone) sub += ' &middot; <a href="tel:' + esc(w.contact.phone) + '" class="text-decoration-none"><i class="fas fa-phone"></i> ' + esc(w.contact.phone) + '</a>';
            if (w.job_detail) sub += ' &middot; ' + esc(w.job_detail);
            html += '<div class="emp-work-sub">' + sub + '</div>';
            html += '</div>';

            // Middle: equipment
            html += '<div class="emp-work-eq">' + renderDevicesCompact(w.devices) + '</div>';

            // Right: status + actions
            html += '<div class="emp-work-actions">';
            html += statusBadge(w.status) + renderCheckinPhoto(w.checkin_photo) + ' ';
            if (w.status === 'planned') {
                html += '<button class="btn btn-sm btn-outline-secondary btn-action" onclick="openSwapModal(' + w.work_id + ',\'' + escAttr(w.full_name) + '\',\'' + escAttr(w.place_name) + '\',\'' + escAttr(w.emp_id) + '\')"><i class="fas fa-exchange-alt"></i></button> ';
                html += '<button class="btn btn-sm btn-primary btn-action" onclick="startWork(' + w.work_id + ',\'' + escAttr(w.place_name) + '\')"><i class="fas fa-play me-1"></i>Start</button> ';
                html += '<button class="btn btn-sm btn-outline-danger btn-action" onclick="openDeleteModal(' + w.work_id + ',\'' + escAttr(w.place_name) + '\')"><i class="fas fa-trash"></i></button>';
            } else if (w.status === 'active') {
                html += '<button class="btn btn-sm btn-danger btn-action" onclick="openEndModal(' + w.work_id + ',\'' + escAttr(w.place_name) + '\',\'' + escAttr(w.full_name) + '\')"><i class="fas fa-stop me-1"></i>End</button>';
            }
            html += '</div>';

            html += '</div>';
        });

        html += '</div>';
    });

    area.innerHTML = html;
}

function renderDevicesCompact(devices) {
    if (!devices || devices.length === 0) return '';
    return devices.map(d => {
        const colors = { spare: 'info', replace: 'warning', return: 'danger' };
        return '<span class="badge bg-' + (colors[d.action] || 'secondary') + '" style="font-size:0.7rem;">' + esc(d.action) + '</span> ' + esc(d.device_type) + (d.qty > 1 ? ' x' + d.qty : '');
    }).join(', ');
}

// =============================================
// RENDER HELPERS
// =============================================
function renderContact(c) {
    if (!c || (!c.name && !c.phone)) return '<span class="text-muted">-</span>';
    let h = '';
    if (c.name) h += '<i class="fas fa-user-tie me-1"></i>' + esc(c.name);
    if (c.name && c.phone) h += ' &middot; ';
    if (c.phone) h += '<a href="tel:' + esc(c.phone) + '" class="text-decoration-none"><i class="fas fa-phone me-1"></i>' + esc(c.phone) + '</a>';
    return h;
}

function renderCheckinPhoto(photo) {
    if (!photo) return '';
    const src = 'uploads/checkin/' + esc(photo);
    return ' <img src="' + src + '" class="checkin-thumb" onclick="showCheckinPhoto(\'' + escAttr('uploads/checkin/' + photo) + '\')" title="กดเพื่อดูรูปเช็คอิน">';
}

function showCheckinPhoto(src) {
    document.getElementById('checkinPhotoImg').src = src;
    new bootstrap.Modal(document.getElementById('checkinPhotoModal')).show();
}

function renderDevices(devices) {
    if (!devices || devices.length === 0) return '<span class="text-muted">-</span>';
    return devices.map(d => {
        const actionColors = { spare: 'info', replace: 'warning', return: 'danger' };
        return '<div class="device-row mb-1"><span class="badge bg-' + (actionColors[d.action] || 'secondary') + '">' + esc(d.action) + '</span> ' + esc(d.device_type) + (d.qty > 1 ? ' x' + d.qty : '') + '</div>';
    }).join('');
}

function renderActions(w) {
    let html = '<div class="d-flex flex-wrap gap-1">';
    if (w.status === 'planned') {
        html += '<button class="btn btn-sm btn-outline-secondary btn-action" onclick="openSwapModal(' + w.work_id + ', \'' + escAttr(w.full_name) + '\', \'' + escAttr(w.place_name) + '\', \'' + escAttr(w.emp_id) + '\')"><i class="fas fa-exchange-alt"></i></button>';
        html += '<button class="btn btn-sm btn-primary btn-action" onclick="startWork(' + w.work_id + ', \'' + escAttr(w.place_name) + '\')"><i class="fas fa-play me-1"></i>Start</button>';
        html += '<button class="btn btn-sm btn-outline-danger btn-action" onclick="openDeleteModal(' + w.work_id + ', \'' + escAttr(w.place_name) + '\')"><i class="fas fa-trash"></i></button>';
    } else if (w.status === 'active') {
        html += '<button class="btn btn-sm btn-danger btn-action" onclick="openEndModal(' + w.work_id + ', \'' + escAttr(w.place_name) + '\', \'' + escAttr(w.full_name) + '\')"><i class="fas fa-stop me-1"></i>End</button>';
    }
    html += '</div>';
    return html;
}

function priorityBadge(p) {
    const map = { critical: ['danger', 'ด่วนมาก'], high: ['warning text-dark', 'ด่วน'], normal: ['primary', 'ปกติ'], low: ['secondary', 'ต่ำ'] };
    const [cls, text] = map[p] || ['primary', 'ปกติ'];
    return '<span class="badge bg-' + cls + '">' + text + '</span>';
}

function categoryBadge(c) {
    if (!c) return '<span class="text-muted">-</span>';
    return '<span class="badge bg-dark">' + esc(c) + '</span>';
}

function statusBadge(s) {
    const map = { active: ['success', 'Active'], planned: ['warning text-dark', 'Planned'] };
    const [cls, text] = map[s] || ['secondary', s];
    return '<span class="badge bg-' + cls + '">' + text + '</span>';
}

function formatTime(dt) {
    if (!dt) return '-';
    return dt.substring(11, 16);
}

function formatDateTime(dt) {
    if (!dt) return '-';
    const d = new Date(dt.replace(' ', 'T'));
    return ('0'+d.getDate()).slice(-2) + '/' + ('0'+(d.getMonth()+1)).slice(-2) + ' ' + ('0'+d.getHours()).slice(-2) + ':' + ('0'+d.getMinutes()).slice(-2);
}

function formatDateTH(dateStr) {
    const d = new Date(dateStr);
    const months = ['ม.ค.','ก.พ.','มี.ค.','เม.ย.','พ.ค.','มิ.ย.','ก.ค.','ส.ค.','ก.ย.','ต.ค.','พ.ย.','ธ.ค.'];
    return d.getDate() + ' ' + months[d.getMonth()] + ' ' + (d.getFullYear() + 543);
}

// =============================================
// ADD WORK FORM (AJAX)
// =============================================
function submitAddWork(e) {
    e.preventDefault();
    const form = document.getElementById('addWorkForm');
    const btn = document.getElementById('btnSubmitWork');
    const spinner = document.getElementById('addSpinner');

    btn.disabled = true;
    spinner.style.display = '';

    const formData = new FormData(form);

    fetch('work/add_work_ajax.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(data => {
        btn.disabled = false;
        spinner.style.display = 'none';

        if (data.ok) {
            showToast(data.msg, 'success');
            resetForm();
            refreshTable();
        } else {
            showToast(data.msg || 'เกิดข้อผิดพลาด', 'error');
        }
    })
    .catch(() => {
        btn.disabled = false;
        spinner.style.display = 'none';
        showToast('เกิดข้อผิดพลาดในการเชื่อมต่อ', 'error');
    });

    return false;
}

function resetForm() {
    document.getElementById('addWorkForm').reset();
    pickedItems = [];
    pickIdx = 0;
    currentMapId = null;
    renderSelectedList();
    document.getElementById('contactPreview').style.display = 'none';
    document.getElementById('empStatusPreview').style.display = 'none';
    const gs = document.getElementById('eqGroupSelect');
    gs.innerHTML = '<option value="">-- เลือกสถานที่ก่อน --</option>';
    gs.disabled = true;
    document.getElementById('storeEquipBody').innerHTML = '';
    document.getElementById('eqAddForm').style.display = 'none';

    // Reset datetime to now
    const now = new Date();
    now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
    document.getElementById('startTimeInput').value = now.toISOString().slice(0, 16);
}

function toggleAddForm() {
    const body = document.getElementById('addFormBody');
    const icon = document.getElementById('addFormToggleIcon');
    if (body.style.display === 'none') {
        body.style.display = '';
        icon.style.transform = 'rotate(0deg)';
    } else {
        body.style.display = 'none';
        icon.style.transform = 'rotate(180deg)';
    }
}

// =============================================
// START WORK (AJAX)
// =============================================
function startWork(workId, placeName) {
    if (!confirm('ยืนยันเริ่มงาน "' + placeName + '" ?')) return;

    fetch('work/start_work_ajax.php', {
        method: 'POST',
        body: new URLSearchParams({ work_id: workId })
    })
    .then(r => r.json())
    .then(data => {
        if (data.ok) {
            showToast(data.msg, 'success');
            refreshTable();
        } else {
            showToast(data.msg || 'เกิดข้อผิดพลาด', 'error');
        }
    })
    .catch(() => showToast('เกิดข้อผิดพลาดในการเชื่อมต่อ', 'error'));
}

// =============================================
// END WORK (MODAL + AJAX)
// =============================================
const endWorkModal = new bootstrap.Modal(document.getElementById('endWorkModal'));

function openEndModal(workId, placeName, empName) {
    document.getElementById('endWorkId').value = workId;
    document.getElementById('endPlace').textContent = placeName;
    document.getElementById('endEmpName').textContent = empName;
    document.getElementById('endSolution').value = '';
    endWorkModal.show();
}

function confirmEndWork() {
    const workId = document.getElementById('endWorkId').value;
    const solution = document.getElementById('endSolution').value;
    const btn = document.getElementById('btnConfirmEnd');
    btn.disabled = true;

    fetch('work/end_work_ajax.php', {
        method: 'POST',
        body: new URLSearchParams({ work_id: workId, solution: solution })
    })
    .then(r => r.json())
    .then(data => {
        btn.disabled = false;
        if (data.ok) {
            endWorkModal.hide();
            showToast(data.msg, 'success');

            // Animate row removal
            const row = document.getElementById('work-row-' + workId);
            if (row) {
                row.classList.add('fade-out');
                setTimeout(() => refreshTable(), 400);
            } else {
                refreshTable();
            }
        } else {
            showToast(data.msg || 'เกิดข้อผิดพลาด', 'error');
        }
    })
    .catch(() => {
        btn.disabled = false;
        showToast('เกิดข้อผิดพลาดในการเชื่อมต่อ', 'error');
    });
}

// =============================================
// DELETE WORK (MODAL + AJAX)
// =============================================
const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));

function openDeleteModal(workId, placeName) {
    document.getElementById('deleteWorkId').value = workId;
    document.getElementById('deletePlace').textContent = placeName;
    deleteModal.show();
}

function confirmDelete() {
    const workId = document.getElementById('deleteWorkId').value;
    const btn = document.getElementById('btnConfirmDelete');
    btn.disabled = true;

    fetch('work/delete_work_ajax.php', {
        method: 'POST',
        body: new URLSearchParams({ work_id: workId })
    })
    .then(r => r.json())
    .then(data => {
        btn.disabled = false;
        if (data.ok) {
            deleteModal.hide();
            showToast(data.msg, 'success');

            const row = document.getElementById('work-row-' + workId);
            if (row) {
                row.classList.add('fade-out');
                setTimeout(() => refreshTable(), 400);
            } else {
                refreshTable();
            }
        } else {
            showToast(data.msg || 'เกิดข้อผิดพลาด', 'error');
        }
    })
    .catch(() => {
        btn.disabled = false;
        showToast('เกิดข้อผิดพลาดในการเชื่อมต่อ', 'error');
    });
}

// =============================================
// SWAP EMPLOYEE (MODAL + AJAX)
// =============================================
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
    if (!newEmpId) { showToast('กรุณาเลือกพนักงานใหม่', 'warning'); return; }

    const btn = document.getElementById('btnConfirmSwap');
    btn.disabled = true;

    fetch('work/update_planned_emp_ajax.php', {
        method: 'POST',
        body: new URLSearchParams({ work_id: workId, emp_id: newEmpId })
    })
    .then(r => r.json())
    .then(data => {
        btn.disabled = false;
        if (data.ok) {
            swapModal.hide();
            showToast('เปลี่ยนพนักงานเป็น ' + data.full_name + ' สำเร็จ', 'success');
            refreshTable();
        } else {
            showToast(data.msg || 'เกิดข้อผิดพลาด', 'error');
        }
    })
    .catch(() => {
        btn.disabled = false;
        showToast('เกิดข้อผิดพลาดในการเชื่อมต่อ', 'error');
    });
}

// =============================================
// MAP SELECTION → Contact + Store Equipment
// =============================================
function onMapChange() {
    const sel = document.getElementById('mapSelect');
    const preview = document.getElementById('contactPreview');
    const opt = sel.options[sel.selectedIndex];

    if (opt && opt.value) {
        const name = opt.dataset.contact || '';
        const phone = opt.dataset.phone || '';
        if (name || phone) {
            let html = '<i class="fas fa-address-book text-primary me-1"></i>';
            if (name) html += '<strong>' + name + '</strong>';
            if (name && phone) html += ' &middot; ';
            if (phone) html += '<a href="tel:' + phone + '"><i class="fas fa-phone"></i> ' + phone + '</a>';
            preview.innerHTML = html;
            preview.style.display = 'block';
        } else {
            preview.style.display = 'none';
        }
        currentMapId = opt.value;
        loadStoreEquipment(opt.value);
    } else {
        preview.style.display = 'none';
        currentMapId = null;
        document.getElementById('eqAddForm').style.display = 'none';
        const gs = document.getElementById('eqGroupSelect');
        gs.innerHTML = '<option value="">-- เลือกสถานที่ก่อน --</option>';
        gs.disabled = true;
        document.getElementById('storeEquipBody').innerHTML = '<div class="text-center text-muted py-3"><i class="fas fa-store me-1"></i>เลือกสถานที่ก่อนเพื่อดูอุปกรณ์สาขา</div>';
    }
}

// =============================================
// EMPLOYEE SELECT → Status Preview
// =============================================
document.getElementById('empSelect').addEventListener('change', function() {
    const opt = this.options[this.selectedIndex];
    const preview = document.getElementById('empStatusPreview');
    preview.style.display = 'none';
});

// =============================================
// EQUIPMENT PICKER
// =============================================
function getEquipIcon(type) {
    const t = (type || '').toLowerCase();
    if (t.includes('cpu') || t.includes('pc') || t.includes('computer')) return { icon: 'fa-microchip', bg: '#3182ce' };
    if (t.includes('monitor') || t.includes('จอ')) return { icon: 'fa-desktop', bg: '#319795' };
    if (t.includes('print') || t.includes('พริ้น')) return { icon: 'fa-print', bg: '#805ad5' };
    if (t.includes('barcode') || t.includes('scanner')) return { icon: 'fa-barcode', bg: '#dd6b20' };
    if (t.includes('ups') || t.includes('battery')) return { icon: 'fa-car-battery', bg: '#e53e3e' };
    if (t.includes('cash drawer') || t.includes('ลิ้นชัก')) return { icon: 'fa-cash-register', bg: '#38a169' };
    if (t.includes('cash reader') || t.includes('นับแบงค์')) return { icon: 'fa-money-bill-wave', bg: '#d69e2e' };
    if (t.includes('router')) return { icon: 'fa-wifi', bg: '#5a67d8' };
    if (t.includes('access point') || t.includes('ap')) return { icon: 'fa-broadcast-tower', bg: '#00b5d8' };
    if (t.includes('switch') || t.includes('hub')) return { icon: 'fa-network-wired', bg: '#2b6cb0' };
    if (t.includes('keyboard')) return { icon: 'fa-keyboard', bg: '#718096' };
    if (t.includes('mouse')) return { icon: 'fa-mouse', bg: '#718096' };
    return { icon: 'fa-hdd', bg: '#4a5568' };
}

function switchEqTab(tab) {
    document.getElementById('tabPicker').classList.toggle('active', tab === 'picker');
    document.getElementById('tabStore').classList.toggle('active', tab === 'store');
    document.getElementById('eqPickerSection').style.display = tab === 'picker' ? '' : 'none';
    document.getElementById('eqStoreSection').style.display = tab === 'store' ? '' : 'none';
}

function pickItem(typeName) {
    pickIdx++;
    pickedItems.push({ id: 'p' + pickIdx, type: typeName, model: '', action: 'spare', qty: 1, note: '' });
    renderSelectedList();
    showToast('เพิ่ม ' + typeName + ' แล้ว', 'info');
}

function pickCustomItem() {
    const input = document.getElementById('customItemName');
    const name = input.value.trim();
    if (!name) { input.focus(); return; }
    pickItem(name);
    input.value = '';
}

function pickFromStore(eqId, eqType, eqModel) {
    if (pickedItems.find(p => p.id === 'store' + eqId)) return;
    pickedItems.push({ id: 'store' + eqId, type: eqType, model: eqModel, action: 'spare', qty: 1, note: '' });
    renderSelectedList();
    showToast('เพิ่ม ' + eqType + ' จากสาขาแล้ว', 'info');
    const el = document.getElementById('store-row-' + eqId);
    if (el) el.classList.add('picked');
}

function clearAllPicked() {
    pickedItems = [];
    renderSelectedList();
    // Reset store pick highlights
    document.querySelectorAll('.eq-store-item.picked').forEach(el => el.classList.remove('picked'));
}

function renderSelectedList() {
    const list = document.getElementById('eqSelectedList');
    const countBadge = document.getElementById('eqSelectedCount');
    const mainBadge = document.getElementById('eqCountBadge');
    const clearBtn = document.getElementById('btnClearAll');

    countBadge.textContent = pickedItems.length;
    mainBadge.textContent = pickedItems.length;
    clearBtn.hidden = pickedItems.length === 0;

    if (pickedItems.length === 0) {
        list.innerHTML = '<div class="eq-sel-empty"><i class="fas fa-inbox me-1"></i>ยังไม่ได้เลือกอุปกรณ์</div>';
        syncHidden();
        return;
    }

    let html = '';
    pickedItems.forEach((item, idx) => {
        const ico = getEquipIcon(item.type);
        html += '<div class="eq-sel-item" id="sel-' + item.id + '">';
        html += '<div class="eq-sel-icon" style="background:' + ico.bg + ';"><i class="fas ' + ico.icon + '"></i></div>';
        html += '<div class="eq-sel-name">' + esc(item.type);
        if (item.model) html += ' <span class="eq-sel-detail">(' + esc(item.model) + ')</span>';
        html += '</div>';
        html += '<div class="eq-sel-controls">';
        html += '<select class="form-select form-select-sm" onchange="updatePicked(' + idx + ',\'action\',this.value)" style="width:90px;">';
        html += '<option value="spare"' + (item.action === 'spare' ? ' selected' : '') + '>Spare</option>';
        html += '<option value="replace"' + (item.action === 'replace' ? ' selected' : '') + '>Replace</option>';
        html += '<option value="return"' + (item.action === 'return' ? ' selected' : '') + '>Return</option>';
        html += '</select>';
        html += '<input type="number" class="form-control form-control-sm" value="' + item.qty + '" min="1" style="width:55px;" onchange="updatePicked(' + idx + ',\'qty\',this.value)">';
        html += '<button type="button" class="btn btn-sm btn-outline-danger" onclick="removePicked(' + idx + ')"><i class="fas fa-times"></i></button>';
        html += '</div></div>';
    });

    list.innerHTML = html;
    syncHidden();
}

function updatePicked(idx, field, value) {
    if (pickedItems[idx]) {
        pickedItems[idx][field] = field === 'qty' ? parseInt(value) || 1 : value;
        syncHidden();
    }
}

function removePicked(idx) {
    const item = pickedItems[idx];
    if (item && item.id.startsWith('store')) {
        const storeId = item.id.replace('store', '');
        const el = document.getElementById('store-row-' + storeId);
        if (el) el.classList.remove('picked');
    }
    pickedItems.splice(idx, 1);
    renderSelectedList();
}

function syncHidden() {
    const container = document.getElementById('device-container');
    container.innerHTML = '';
    pickedItems.forEach((item, idx) => {
        const div = document.createElement('div');
        div.innerHTML = '<input type="hidden" name="devices[' + idx + '][action]" value="' + item.action + '">'
            + '<input type="hidden" name="devices[' + idx + '][device_type]" value="' + escAttr(item.type) + '">'
            + '<input type="hidden" name="devices[' + idx + '][device_name]" value="' + escAttr(item.model) + '">'
            + '<input type="hidden" name="devices[' + idx + '][qty]" value="' + item.qty + '">'
            + '<input type="hidden" name="devices[' + idx + '][note]" value="' + escAttr(item.note) + '">';
        container.appendChild(div);
    });
}

// =============================================
// STORE EQUIPMENT (Tab 2)
// =============================================
function loadStoreEquipment(mapId) {
    const groupSelect = document.getElementById('eqGroupSelect');
    const body = document.getElementById('storeEquipBody');
    if (!mapId) return;

    groupSelect.innerHTML = '<option value="">กำลังโหลด...</option>';
    groupSelect.disabled = true;
    body.innerHTML = '<div class="text-center py-3"><i class="fas fa-spinner fa-spin text-primary"></i></div>';

    fetch('map/get_equipment_ajax.php?map_id=' + mapId + '&all=1')
    .then(r => r.json())
    .then(data => {
        allGroupsData = data.groups || [];
        let opts = '<option value="">-- เลือกกลุ่ม (' + allGroupsData.length + ') --</option>';
        allGroupsData.forEach((g, gi) => {
            opts += '<option value="' + gi + '">' + esc(g.group_name) + ' (' + g.items.length + ')</option>';
        });
        groupSelect.innerHTML = opts;
        groupSelect.disabled = false;

        if (allGroupsData.length > 0) {
            groupSelect.value = '0';
            renderStoreGroup(0);
        } else {
            body.innerHTML = '<div class="text-center text-muted py-3">ยังไม่มีอุปกรณ์ในสาขานี้</div>';
        }
    })
    .catch(() => {
        groupSelect.innerHTML = '<option value="">โหลดไม่สำเร็จ</option>';
        body.innerHTML = '<div class="text-center text-danger py-3">โหลดข้อมูลไม่สำเร็จ</div>';
    });
}

function onGroupChange() {
    const val = document.getElementById('eqGroupSelect').value;
    if (val === '') {
        document.getElementById('storeEquipBody').innerHTML = '<div class="text-center text-muted py-3">เลือกกลุ่ม</div>';
        return;
    }
    renderStoreGroup(parseInt(val));
}

function renderStoreGroup(gi) {
    const g = allGroupsData[gi];
    if (!g) return;
    const body = document.getElementById('storeEquipBody');
    let html = '<div class="d-flex flex-wrap gap-2">';

    g.items.forEach(item => {
        const ico = getEquipIcon(item.equipment_type);
        const isPicked = !!pickedItems.find(p => p.id === 'store' + item.id);
        html += '<div class="eq-store-item' + (isPicked ? ' picked' : '') + '" id="store-row-' + item.id + '" onclick="pickFromStore(' + item.id + ',\'' + escAttr(item.equipment_type) + '\',\'' + escAttr(item.brand_model) + '\')">';
        html += '<div class="eq-sel-icon" style="background:' + ico.bg + ';"><i class="fas ' + ico.icon + '"></i></div>';
        html += '<div><div style="font-weight:600; font-size:0.82rem;">' + esc(item.equipment_type) + '</div>';
        if (item.brand_model) html += '<div style="font-size:0.72rem; color:#718096;">' + esc(item.brand_model) + '</div>';
        html += '</div>';
        if (isPicked) html += '<i class="fas fa-check-circle text-success ms-1"></i>';
        html += '</div>';
    });

    html += '</div>';
    if (g.items.length === 0) html = '<div class="text-center text-muted py-3">กลุ่มนี้ว่าง</div>';
    body.innerHTML = html;
}

// =============================================
// EQUIPMENT CRUD (Inline Form)
// =============================================
function openEquipForm(id, groupName, eqType, brandModel, serial, qty, status, note, sortOrder) {
    const form = document.getElementById('eqAddForm');
    if (id) {
        document.getElementById('eqFormTitle').innerHTML = '<i class="fas fa-edit text-warning me-1"></i> แก้ไขอุปกรณ์';
        form.classList.add('editing');
        document.getElementById('eqId').value = id;
        document.getElementById('eqGroupName').value = groupName || '';
        document.getElementById('eqType').value = eqType || '';
        document.getElementById('eqBrandModel').value = brandModel || '';
        document.getElementById('eqSerial').value = serial || '';
        document.getElementById('eqQty').value = qty || 1;
        document.getElementById('eqStatus').value = status || 'active';
        document.getElementById('eqNote').value = note || '';
        document.getElementById('eqSortOrder').value = sortOrder || 0;
    } else {
        document.getElementById('eqFormTitle').innerHTML = '<i class="fas fa-plus-circle text-primary me-1"></i> เพิ่มอุปกรณ์ประจำสาขา';
        form.classList.remove('editing');
        document.getElementById('eqId').value = '';
        document.getElementById('eqGroupName').value = '';
        document.getElementById('eqType').value = '';
        document.getElementById('eqBrandModel').value = '';
        document.getElementById('eqSerial').value = '';
        document.getElementById('eqQty').value = 1;
        document.getElementById('eqStatus').value = 'active';
        document.getElementById('eqNote').value = '';
        document.getElementById('eqSortOrder').value = 0;
    }
    form.style.display = 'block';
    document.getElementById('eqGroupName').focus();
    form.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

function cancelEquipForm() {
    document.getElementById('eqAddForm').style.display = 'none';
    document.getElementById('eqAddForm').classList.remove('editing');
}

function saveEquip() {
    const groupName = document.getElementById('eqGroupName').value.trim();
    const eqType    = document.getElementById('eqType').value.trim();
    if (!groupName) { showToast('กรุณาระบุกลุ่มอุปกรณ์', 'warning'); return; }
    if (!eqType)    { showToast('กรุณาระบุประเภทอุปกรณ์', 'warning'); return; }
    if (!currentMapId) { showToast('กรุณาเลือกสถานที่ก่อน', 'warning'); return; }

    const body = new URLSearchParams({
        id:             document.getElementById('eqId').value,
        map_id:         currentMapId,
        group_name:     groupName,
        equipment_type: eqType,
        brand_model:    document.getElementById('eqBrandModel').value.trim(),
        serial_number:  document.getElementById('eqSerial').value.trim(),
        qty:            document.getElementById('eqQty').value,
        status:         document.getElementById('eqStatus').value,
        note:           document.getElementById('eqNote').value.trim(),
        sort_order:     document.getElementById('eqSortOrder').value,
    });

    fetch('map/save_equipment_ajax.php', { method: 'POST', body })
    .then(r => r.json())
    .then(data => {
        if (data.ok) {
            cancelEquipForm();
            loadStoreEquipment(currentMapId);
            showToast('บันทึกอุปกรณ์สำเร็จ', 'success');
        } else {
            showToast(data.msg || 'เกิดข้อผิดพลาด', 'error');
        }
    })
    .catch(() => showToast('เกิดข้อผิดพลาดในการเชื่อมต่อ', 'error'));
}

function deleteEquip(id, name) {
    if (!confirm('ยืนยันลบอุปกรณ์ "' + name + '" ?')) return;

    fetch('map/delete_equipment_ajax.php', {
        method: 'POST',
        body: new URLSearchParams({ id })
    })
    .then(r => r.json())
    .then(data => {
        if (data.ok) {
            pickedItems = pickedItems.filter(p => p.id !== 'store' + id);
            renderSelectedList();
            loadStoreEquipment(currentMapId);
            showToast('ลบอุปกรณ์สำเร็จ', 'success');
        } else {
            showToast(data.msg || 'เกิดข้อผิดพลาด', 'error');
        }
    })
    .catch(() => showToast('เกิดข้อผิดพลาดในการเชื่อมต่อ', 'error'));
}

// =============================================
// UTILITY
// =============================================
function esc(str) {
    const div = document.createElement('div');
    div.textContent = str || '';
    return div.innerHTML;
}

function escAttr(str) {
    return (str || '').replace(/\\/g, '\\\\').replace(/'/g, "\\'").replace(/"/g, '&quot;');
}
</script>
</body>
</html>
