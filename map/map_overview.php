<?php
// ========== ภาพรวมสถานที่ ==========
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin', 'super_admin']);
require_once __DIR__ . '/../connect.php';
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../repositories/MapRepository.php';

$pageTitle = 'ภาพรวมสถานที่';
$pageCss   = ['map-overview.css'];
$pageJs    = ['map-overview.js'];
require_once __DIR__ . '/../layout/header.php';

$mapRepo = new MapRepository();
$db = Database::getInstance();

// ========== ดึงสถานที่ทั้งหมดจาก map ==========
$allStoresArr = $mapRepo->findWithCoordinates();
$allStores = [];
foreach ($allStoresArr as $row) {
    $allStores[$row['id']] = $row;
}

// ========== งาน Active ที่มีพิกัด ==========
$activeJobs = $db->fetchAll("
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
");

// ========== งาน Planned ที่มีพิกัด ==========
$plannedJobs = $db->fetchAll("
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
");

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
                <a href="manage_store.php" class="btn btn-outline-light btn-sm" style="border-radius:10px; padding:7px 16px; font-size:0.82rem;">
                    <i class="fa-solid fa-arrow-left me-1"></i> จัดการสถานที่
                </a>
                <?php endif; ?>
                
            </div>
        </div>
    </div>

    <!-- ===== Stores Section ===== -->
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

                                <?php foreach ($storeActiveJobs as $aj): ?>
                                <div class="worker-tag wt-active">
                                    <i class="fa-solid fa-user-gear"></i>
                                    <div>
                                        <div class="wt-name"><?= htmlspecialchars($aj['full_name']) ?></div>
                                        <div class="wt-detail"><?= date('d/m H:i', strtotime($aj['start_time'])) ?></div>
                                    </div>
                                </div>
                                <?php endforeach; ?>

                                <?php foreach ($storePlannedJobs as $pj): ?>
                                <div class="worker-tag wt-planned">
                                    <i class="fa-solid fa-user-clock"></i>
                                    <div>
                                        <div class="wt-name"><?= htmlspecialchars($pj['full_name']) ?></div>
                                        <div class="wt-detail"><?= date('d/m H:i', strtotime($pj['start_time'])) ?></div>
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

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
