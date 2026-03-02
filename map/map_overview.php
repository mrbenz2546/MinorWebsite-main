<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin', 'super_admin']);
require_once __DIR__ . '/../connect.php';

// ========== ดึงสถานที่ทั้งหมดจาก map ==========
$allStores = [];
$storeRes = $conn->query("SELECT id, place_name, lat, lng, google_map_link, contact_name, contact_phone FROM map WHERE lat IS NOT NULL AND lng IS NOT NULL ORDER BY place_name");
while ($row = $storeRes->fetch_assoc()) {
    $allStores[$row['id']] = $row;
}

// ========== งาน Active ที่มีพิกัด ==========
$activeJobs = [];
$sqlActive = "
    SELECT
        w.id AS work_id, ei.full_name, ei.emp_id,
        w.place_name, w.job_detail, w.start_time, w.priority, w.category,
        m.id AS map_id, m.lat, m.lng, m.google_map_link, m.contact_name, m.contact_phone
    FROM work w
    JOIN employee_info ei ON w.emp_id = ei.emp_id
    LEFT JOIN map m ON w.map_id = m.id
    WHERE w.status = 'active'
      AND m.lat IS NOT NULL AND m.lng IS NOT NULL
    ORDER BY w.start_time DESC
";
$res = $conn->query($sqlActive);
while ($row = $res->fetch_assoc()) {
    $activeJobs[] = $row;
}

// ========== งาน Planned ที่มีพิกัด ==========
$plannedJobs = [];
$sqlPlanned = "
    SELECT
        w.id AS work_id, ei.full_name, ei.emp_id,
        w.place_name, w.job_detail, w.start_time, w.priority, w.category,
        m.id AS map_id, m.lat, m.lng, m.google_map_link, m.contact_name, m.contact_phone
    FROM work w
    JOIN employee_info ei ON w.emp_id = ei.emp_id
    LEFT JOIN map m ON w.map_id = m.id
    WHERE w.status = 'planned'
      AND m.lat IS NOT NULL AND m.lng IS NOT NULL
    ORDER BY w.start_time ASC
";
$res2 = $conn->query($sqlPlanned);
while ($row = $res2->fetch_assoc()) {
    $plannedJobs[] = $row;
}

// จัดกลุ่มงานตาม store
$activeByStore = [];
foreach ($activeJobs as $job) {
    $activeByStore[$job['map_id']][] = $job;
}
$plannedByStore = [];
foreach ($plannedJobs as $job) {
    $plannedByStore[$job['map_id']][] = $job;
}

$activeStoreIds = array_unique(array_column($activeJobs, 'map_id'));
$plannedStoreIds = array_unique(array_column($plannedJobs, 'map_id'));

$idleCount = 0;
foreach ($allStores as $s) {
    if (!in_array($s['id'], $activeStoreIds) && !in_array($s['id'], $plannedStoreIds)) {
        $idleCount++;
    }
}
?>

<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ภาพรวมสถานที่ | IT Support</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <style>
        :root {
            --c-active: #16a34a;
            --c-active-bg: #dcfce7;
            --c-planned: #d97706;
            --c-planned-bg: #fef3c7;
            --c-idle: #94a3b8;
            --c-idle-bg: #f1f5f9;
            --radius: 14px;
        }
        body { background: #f0f2f5; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }

        /* ===== Header Bar ===== */
        .page-header {
            background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
            border-radius: var(--radius);
            padding: 28px 32px;
            color: #fff;
            margin-bottom: 24px;
        }
        .page-header h4 { font-weight: 800; margin: 0; }
        .page-header p { opacity: 0.7; margin: 4px 0 0; font-size: 0.85rem; }

        /* ===== Section Card ===== */
        .sec {
            background: #fff;
            border-radius: var(--radius);
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            overflow: hidden;
        }
        .sec-head {
            padding: 16px 20px;
            font-weight: 700;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid #f0f0f0;
        }

        /* ===== Search ===== */
        .search-box {
            position: relative;
        }
        .search-box input {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 8px 14px 8px 36px;
            font-size: 0.82rem;
            width: 240px;
            background: #f8fafc;
            transition: all 0.2s;
        }
        .search-box input:focus {
            outline: none;
            border-color: #3b82f6;
            background: #fff;
            box-shadow: 0 0 0 3px rgba(59,130,246,0.1);
        }
        .search-box i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 0.8rem;
        }

        /* ===== Filter Chips ===== */
        .chip-group { display: flex; gap: 6px; flex-wrap: wrap; }
        .chip {
            border: 1.5px solid #e2e8f0;
            background: #fff;
            border-radius: 20px;
            padding: 5px 14px;
            font-size: 0.78rem;
            font-weight: 600;
            color: #64748b;
            cursor: pointer;
            transition: all 0.15s;
            user-select: none;
        }
        .chip:hover { border-color: #94a3b8; }
        .chip.active { background: #1e293b; color: #fff; border-color: #1e293b; }

        /* ===== Store Card ===== */
        .store-card {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 0;
            background: #fff;
            transition: all 0.2s;
            height: 100%;
            overflow: hidden;
        }
        .store-card:hover {
            border-color: #cbd5e1;
            box-shadow: 0 4px 15px rgba(0,0,0,0.07);
            transform: translateY(-1px);
        }
        .store-card-top {
            padding: 16px 16px 12px;
        }
        .store-card-bottom {
            padding: 0 16px 14px;
        }
        .store-bar {
            height: 4px;
            border-radius: 4px 4px 0 0;
        }
        .store-bar.bar-active { background: var(--c-active); }
        .store-bar.bar-planned { background: var(--c-planned); }
        .store-bar.bar-idle { background: #e2e8f0; }
        .store-name {
            font-weight: 700;
            font-size: 0.92rem;
            color: #1e293b;
            margin-bottom: 8px;
            line-height: 1.3;
        }

        /* ===== Status Pill ===== */
        .pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.72rem;
            font-weight: 600;
        }
        .pill-active { background: var(--c-active-bg); color: #15803d; }
        .pill-planned { background: var(--c-planned-bg); color: #92400e; }
        .pill-idle { background: var(--c-idle-bg); color: #64748b; }
        .dot {
            width: 7px; height: 7px;
            border-radius: 50%;
            display: inline-block;
        }
        .dot-active { background: var(--c-active); animation: blink 2s infinite; }
        .dot-planned { background: var(--c-planned); }
        .dot-idle { background: var(--c-idle); }

        @keyframes blink {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.4; }
        }

        /* ===== Worker tag in store card ===== */
        .worker-tag {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 6px 10px;
            border-radius: 8px;
            font-size: 0.78rem;
            margin-top: 8px;
        }
        .worker-tag.wt-active {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #166534;
        }
        .worker-tag.wt-planned {
            background: #fffbeb;
            border: 1px solid #fde68a;
            color: #92400e;
        }
        .worker-tag .wt-name { font-weight: 600; }
        .worker-tag .wt-detail { font-size: 0.72rem; opacity: 0.7; }

        .store-contact {
            font-size: 0.76rem;
            color: #64748b;
            margin-top: 6px;
        }
        .store-contact a {
            text-decoration: none;
            color: #3b82f6;
        }
        .store-contact a:hover { text-decoration: underline; }

        .btn-gmap-sm {
            font-size: 0.72rem;
            padding: 5px 0;
            border-radius: 8px;
            width: 100%;
            margin-top: 10px;
        }

        /* ===== Empty ===== */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #94a3b8;
        }
        .empty-state i { font-size: 2rem; display: block; margin-bottom: 8px; }
        .empty-state p { font-size: 0.85rem; margin: 0; }

        /* ===== Responsive ===== */
        @media (max-width: 991px) {
            .page-header { padding: 20px; }
            .stat-row { flex-wrap: wrap; }
        }
        @media (max-width: 576px) {
            .search-box input { width: 100%; }
            .store-filter-bar { flex-direction: column; gap: 10px; }
        }
    </style>
</head>

<body>

<?php require_once __DIR__ . '/../layout/navbar.php'; ?>

<div class="container-fluid py-4" style="max-width:1440px;">

    <!-- ===== Header with Stats ===== -->
    <div class="page-header">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
            <div>
                <h4><i class="fa-solid fa-building me-2"></i>ภาพรวมสถานที่</h4>
                <p>สถานะการทำงานและสถานที่ทั้งหมดในระบบ &mdash; <?= date('d/m/Y'); ?></p>
            </div>
            <div class="d-flex gap-2">
                <?php if (in_array($_SESSION['role'] ?? '', ['admin', 'super_admin'])): ?>
                <a href="manage_store.php" class="btn btn-light btn-sm" style="border-radius:10px; padding:7px 16px; font-weight:600; font-size:0.82rem;">
                    <i class="fa-solid fa-gear me-1"></i> จัดการสถานที่
                </a>
                <?php endif; ?>
                <a href="../index.php" class="btn btn-outline-light btn-sm" style="border-radius:10px; padding:7px 16px; font-size:0.82rem;">
                    <i class="fa-solid fa-arrow-left me-1"></i> กลับหน้าหลัก
                </a>
            </div>
        </div>

    </div>

    <!-- ===== Stores Section (TOP) ===== -->
    <div class="sec mb-4">
        <div class="sec-head store-filter-bar flex-wrap gap-2">
            <span><i class="fa-solid fa-store me-2 text-primary"></i>สถานที่ทั้งหมด</span>
            <div class="d-flex align-items-center gap-3 flex-wrap">
                <div class="chip-group">
                    <button class="chip active" onclick="filterStores('all', this)">ทั้งหมด (<?= count($allStores) ?>)</button>
                    <button class="chip" onclick="filterStores('active', this)">
                        <span class="dot dot-active me-1"></span>Active (<?= count($activeStoreIds) ?>)
                    </button>
                    <button class="chip" onclick="filterStores('planned', this)">
                        <span class="dot dot-planned me-1"></span>Planned (<?= count($plannedStoreIds) ?>)
                    </button>
                    <button class="chip" onclick="filterStores('idle', this)">
                        <span class="dot dot-idle me-1"></span>ว่าง (<?= $idleCount ?>)
                    </button>
                </div>
                <div class="search-box">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" id="storeSearch" placeholder="ค้นหาสถานที่..." oninput="searchStores(this.value)">
                </div>
            </div>
        </div>

        <?php if (empty($allStores)): ?>
            <div class="empty-state">
                <i class="fa-solid fa-map-pin"></i>
                <p>ยังไม่มีสถานที่ในระบบ</p>
            </div>
        <?php else: ?>
            <div class="p-3">
                <div class="row g-3" id="stores-grid">
                    <?php foreach ($allStores as $store):
                        $hasActive = in_array($store['id'], $activeStoreIds);
                        $hasPlanned = in_array($store['id'], $plannedStoreIds);
                        $storeType = $hasActive ? 'active' : ($hasPlanned ? 'planned' : 'idle');
                        $barClass = $hasActive ? 'bar-active' : ($hasPlanned ? 'bar-planned' : 'bar-idle');
                        $storeActiveJobs = $activeByStore[$store['id']] ?? [];
                        $storePlannedJobs = $plannedByStore[$store['id']] ?? [];
                    ?>
                    <div class="col-sm-6 col-md-4 col-xl-3 store-item" data-type="<?= $storeType ?>" data-name="<?= htmlspecialchars(mb_strtolower($store['place_name'])) ?>">
                        <div class="store-card">
                            <div class="store-bar <?= $barClass ?>"></div>
                            <div class="store-card-top">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="store-name"><?= htmlspecialchars($store['place_name']) ?></div>
                                    <?php if ($hasActive): ?>
                                        <span class="pill pill-active"><span class="dot dot-active"></span> Active</span>
                                    <?php elseif ($hasPlanned): ?>
                                        <span class="pill pill-planned"><span class="dot dot-planned"></span> Planned</span>
                                    <?php else: ?>
                                        <span class="pill pill-idle"><span class="dot dot-idle"></span> ว่าง</span>
                                    <?php endif; ?>
                                </div>

                                <!-- แสดงพนักงานที่กำลังทำงาน -->
                                <?php foreach ($storeActiveJobs as $aj):
                                    $diff = time() - strtotime($aj['start_time']);
                                    $h = floor($diff / 3600);
                                    $m2 = floor(($diff % 3600) / 60);
                                    $dur = $h . ':' . str_pad($m2, 2, '0', STR_PAD_LEFT);
                                ?>
                                <div class="worker-tag wt-active">
                                    <i class="fa-solid fa-user-gear"></i>
                                    <div>
                                        <div class="wt-name"><?= htmlspecialchars($aj['full_name']) ?></div>
                                        <div class="wt-detail">
                                            <?= htmlspecialchars($aj['job_detail'] ?: '-') ?>
                                            &middot; <i class="fa-solid fa-stopwatch"></i> <?= $dur ?>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>

                                <?php foreach ($storePlannedJobs as $pj): ?>
                                <div class="worker-tag wt-planned">
                                    <i class="fa-solid fa-user-clock"></i>
                                    <div>
                                        <div class="wt-name"><?= htmlspecialchars($pj['full_name']) ?></div>
                                        <div class="wt-detail">
                                            <?= date('d/m H:i', strtotime($pj['start_time'])) ?>
                                            &middot; <?= htmlspecialchars($pj['job_detail'] ?: '-') ?>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>

                            <div class="store-card-bottom">
                                <?php if ($store['contact_name'] || $store['contact_phone']): ?>
                                <div class="store-contact">
                                    <?php if ($store['contact_name']): ?>
                                        <i class="fa-solid fa-user-tie"></i> <?= htmlspecialchars($store['contact_name']) ?>
                                    <?php endif; ?>
                                    <?php if ($store['contact_phone']): ?>
                                        &nbsp;<a href="tel:<?= htmlspecialchars($store['contact_phone']) ?>">
                                            <i class="fa-solid fa-phone"></i> <?= htmlspecialchars($store['contact_phone']) ?>
                                        </a>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>

                                <?php if ($store['google_map_link']): ?>
                                <a href="<?= htmlspecialchars($store['google_map_link']) ?>" target="_blank"
                                   class="btn btn-outline-primary btn-gmap-sm">
                                    <i class="fa-solid fa-location-dot me-1"></i>เปิด Google Maps
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>


</div>

<script>
    // ===== Filter Stores =====
    function filterStores(type, btn) {
        document.querySelectorAll('.chip').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        document.getElementById('storeSearch').value = '';

        document.querySelectorAll('.store-item').forEach(item => {
            item.style.display = (type === 'all' || item.dataset.type === type) ? '' : 'none';
        });
    }

    // ===== Search Stores =====
    function searchStores(q) {
        const query = q.toLowerCase().trim();
        // Reset filter chips
        document.querySelectorAll('.chip').forEach(b => b.classList.remove('active'));
        document.querySelector('.chip').classList.add('active');

        document.querySelectorAll('.store-item').forEach(item => {
            if (!query || item.dataset.name.includes(query)) {
                item.style.display = '';
            } else {
                item.style.display = 'none';
            }
        });
    }
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
