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

// หา store_id ที่มีงาน active/planned (เพื่อแยกสี)
$activeStoreIds = array_unique(array_column($activeJobs, 'map_id'));
$plannedStoreIds = array_unique(array_column($plannedJobs, 'map_id'));
?>

<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แผนที่ภาพรวม | IT Support</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Leaflet -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <style>
        body { background: #f4f6f9; }

        #map {
            height: calc(100vh - 140px);
            min-height: 400px;
            border-radius: 10px;
        }

        .sidebar-panel {
            height: calc(100vh - 140px);
            min-height: 400px;
            display: flex;
            flex-direction: column;
        }

        .sidebar-panel .tab-content {
            flex: 1;
            overflow-y: auto;
        }

        /* Tab pills */
        .nav-tabs-custom .nav-link {
            font-size: 0.82rem;
            font-weight: 600;
            padding: 8px 12px;
            border-radius: 8px 8px 0 0;
            color: #666;
        }
        .nav-tabs-custom .nav-link.active {
            color: #fff;
        }
        .nav-tabs-custom .nav-link[data-bs-target="#tab-active"].active { background: #16a34a; border-color: #16a34a; }
        .nav-tabs-custom .nav-link[data-bs-target="#tab-planned"].active { background: #d97706; border-color: #d97706; }
        .nav-tabs-custom .nav-link[data-bs-target="#tab-stores"].active { background: #6366f1; border-color: #6366f1; }

        /* Sidebar items */
        .sidebar-item {
            padding: 10px 14px;
            border-bottom: 1px solid #f0f0f0;
            cursor: pointer;
            transition: background 0.15s;
        }
        .sidebar-item:hover {
            background: #f8f9fa;
        }
        .sidebar-item:last-child {
            border-bottom: none;
        }
        .sidebar-item .item-title {
            font-weight: 700;
            font-size: 0.9rem;
            color: #333;
        }
        .sidebar-item .item-sub {
            font-size: 0.78rem;
            color: #888;
        }
        .sidebar-item .item-badges {
            margin-top: 4px;
        }

        /* Status dots */
        .status-dot {
            width: 10px; height: 10px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 4px;
        }
        .dot-active { background: #16a34a; }
        .dot-planned { background: #d97706; }
        .dot-idle { background: #9ca3af; }

        /* Legend */
        .legend-box {
            display: flex;
            gap: 16px;
            padding: 8px 14px;
            font-size: 0.8rem;
            border-top: 1px solid #eee;
            background: #fafafa;
        }
        .legend-box span {
            display: flex;
            align-items: center;
            gap: 4px;
        }

        /* Empty state */
        .empty-tab {
            text-align: center;
            color: #aaa;
            padding: 40px 20px;
        }
        .empty-tab i {
            font-size: 2rem;
            display: block;
            margin-bottom: 8px;
        }
    </style>
</head>

<body>

    <!-- Navbar -->
    <?php require_once __DIR__ . '/../layout/navbar.php'; ?>

    <!-- Content -->
    <div class="container-fluid py-3" style="max-width:1600px;">

        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="mb-0">
                <i class="fa-solid fa-map-location-dot text-primary"></i>
                แผนที่ภาพรวม
                <span class="text-muted fs-6">(<?= date('d/m/Y'); ?>)</span>
            </h4>

            <div class="d-flex gap-2">
                <?php if (in_array($_SESSION['role'] ?? '', ['admin', 'super_admin'])): ?>
                <a href="manage_store.php" class="btn btn-outline-dark btn-sm">
                    <i class="fa-solid fa-store"></i> จัดการสถานที่
                </a>
                <?php endif; ?>
                <a href="../index.php" class="btn btn-outline-secondary btn-sm">
                    <i class="fa-solid fa-arrow-left"></i> กลับหน้าหลัก
                </a>
            </div>
        </div>

        <div class="row g-3">

            <!-- Sidebar -->
            <div class="col-lg-4 col-xl-3">
                <div class="card shadow-sm sidebar-panel">

                    <!-- Tabs -->
                    <ul class="nav nav-tabs nav-tabs-custom px-2 pt-2" role="tablist">
                        <li class="nav-item">
                            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-active">
                                <i class="fas fa-bolt me-1"></i>Active
                                <span class="badge bg-success ms-1"><?= count($activeJobs) ?></span>
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-planned">
                                <i class="fas fa-clock me-1"></i>Planned
                                <span class="badge bg-warning text-dark ms-1"><?= count($plannedJobs) ?></span>
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-stores">
                                <i class="fas fa-store me-1"></i>สถานที่
                                <span class="badge bg-secondary ms-1"><?= count($allStores) ?></span>
                            </button>
                        </li>
                    </ul>

                    <!-- Tab Content -->
                    <div class="tab-content">

                        <!-- Active Jobs -->
                        <div class="tab-pane fade show active" id="tab-active">
                            <?php if (empty($activeJobs)): ?>
                                <div class="empty-tab">
                                    <i class="fas fa-inbox"></i>
                                    ไม่มีงาน Active ที่มีพิกัด
                                </div>
                            <?php else: ?>
                                <?php foreach ($activeJobs as $i => $job):
                                    $diff = time() - strtotime($job['start_time']);
                                    $h = floor($diff / 3600);
                                    $m = floor(($diff % 3600) / 60);
                                    $duration = $h . ':' . str_pad($m, 2, '0', STR_PAD_LEFT);
                                ?>
                                <div class="sidebar-item" onclick="zoomTo(<?= $job['lat'] ?>, <?= $job['lng'] ?>, 'active-<?= $i ?>')">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <div class="item-title">
                                                <span class="status-dot dot-active"></span>
                                                <?= htmlspecialchars($job['place_name']) ?>
                                            </div>
                                            <div class="item-sub">
                                                <i class="fas fa-user me-1"></i><?= htmlspecialchars($job['full_name']) ?>
                                            </div>
                                            <?php if ($job['job_detail']): ?>
                                            <div class="item-sub">
                                                <i class="fas fa-wrench me-1"></i><?= htmlspecialchars($job['job_detail']) ?>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-end">
                                            <small class="text-muted"><?= date('H:i', strtotime($job['start_time'])) ?> น.</small>
                                            <br>
                                            <span class="badge bg-info text-dark" style="font-size:0.75rem; font-family:monospace;"><?= $duration ?></span>
                                        </div>
                                    </div>
                                    <div class="item-badges">
                                        <?= priorityBadge($job['priority'] ?? 'normal') ?>
                                        <?php if (!empty($job['category'])): ?>
                                            <?= categoryBadge($job['category']) ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <!-- Planned Jobs -->
                        <div class="tab-pane fade" id="tab-planned">
                            <?php if (empty($plannedJobs)): ?>
                                <div class="empty-tab">
                                    <i class="fas fa-inbox"></i>
                                    ไม่มีงาน Planned ที่มีพิกัด
                                </div>
                            <?php else: ?>
                                <?php foreach ($plannedJobs as $i => $job): ?>
                                <div class="sidebar-item" onclick="zoomTo(<?= $job['lat'] ?>, <?= $job['lng'] ?>, 'planned-<?= $i ?>')">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <div class="item-title">
                                                <span class="status-dot dot-planned"></span>
                                                <?= htmlspecialchars($job['place_name']) ?>
                                            </div>
                                            <div class="item-sub">
                                                <i class="fas fa-user me-1"></i><?= htmlspecialchars($job['full_name']) ?>
                                            </div>
                                            <?php if ($job['job_detail']): ?>
                                            <div class="item-sub">
                                                <i class="fas fa-wrench me-1"></i><?= htmlspecialchars($job['job_detail']) ?>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-end">
                                            <small class="text-muted"><?= date('d/m H:i', strtotime($job['start_time'])) ?></small>
                                        </div>
                                    </div>
                                    <div class="item-badges">
                                        <?= priorityBadge($job['priority'] ?? 'normal') ?>
                                        <?php if (!empty($job['category'])): ?>
                                            <?= categoryBadge($job['category']) ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <!-- All Stores -->
                        <div class="tab-pane fade" id="tab-stores">
                            <?php if (empty($allStores)): ?>
                                <div class="empty-tab">
                                    <i class="fas fa-inbox"></i>
                                    ยังไม่มีสถานที่ในระบบ
                                </div>
                            <?php else: ?>
                                <?php foreach ($allStores as $store):
                                    $hasActive = in_array($store['id'], $activeStoreIds);
                                    $hasPlanned = in_array($store['id'], $plannedStoreIds);
                                ?>
                                <div class="sidebar-item" onclick="zoomTo(<?= $store['lat'] ?>, <?= $store['lng'] ?>, 'store-<?= $store['id'] ?>')">
                                    <div class="item-title">
                                        <?php if ($hasActive): ?>
                                            <span class="status-dot dot-active"></span>
                                        <?php elseif ($hasPlanned): ?>
                                            <span class="status-dot dot-planned"></span>
                                        <?php else: ?>
                                            <span class="status-dot dot-idle"></span>
                                        <?php endif; ?>
                                        <?= htmlspecialchars($store['place_name']) ?>
                                    </div>
                                    <div class="item-sub">
                                        <?php if ($hasActive): ?>
                                            <span class="text-success fw-bold"><i class="fas fa-circle-check me-1"></i>มีงาน Active</span>
                                        <?php elseif ($hasPlanned): ?>
                                            <span class="text-warning fw-bold"><i class="fas fa-clock me-1"></i>มีงาน Planned</span>
                                        <?php else: ?>
                                            <span class="text-muted">ว่าง</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($store['contact_name'] || $store['contact_phone']): ?>
                                    <div class="item-sub">
                                        <?= contactDisplay($store['contact_name'], $store['contact_phone']) ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                    </div>

                    <!-- Legend -->
                    <div class="legend-box">
                        <span><span class="status-dot dot-active"></span> Active</span>
                        <span><span class="status-dot dot-planned"></span> Planned</span>
                        <span><span class="status-dot dot-idle"></span> ว่าง</span>
                    </div>

                </div>
            </div>

            <!-- Map -->
            <div class="col-lg-8 col-xl-9">
                <div class="card shadow-sm">
                    <div class="card-body p-2">
                        <div id="map"></div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- Script -->
    <script>
        // ===== Data from PHP =====
        const activeJobs  = <?= json_encode($activeJobs, JSON_UNESCAPED_UNICODE); ?>;
        const plannedJobs = <?= json_encode($plannedJobs, JSON_UNESCAPED_UNICODE); ?>;
        const allStores   = <?= json_encode(array_values($allStores), JSON_UNESCAPED_UNICODE); ?>;
        const activeStoreIds  = <?= json_encode(array_values($activeStoreIds)); ?>;
        const plannedStoreIds = <?= json_encode(array_values($plannedStoreIds)); ?>;

        // ===== Init Map =====
        const map = L.map('map').setView([13.7563, 100.5018], 11);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap'
        }).addTo(map);

        // ===== Custom Icons =====
        function makeIcon(color) {
            return L.divIcon({
                className: '',
                html: `<div style="
                    background: ${color};
                    width: 14px; height: 14px;
                    border-radius: 50%;
                    border: 2.5px solid #fff;
                    box-shadow: 0 1px 4px rgba(0,0,0,0.35);
                "></div>`,
                iconSize: [14, 14],
                iconAnchor: [7, 7],
                popupAnchor: [0, -10]
            });
        }

        function makeLargeIcon(color) {
            return L.divIcon({
                className: '',
                html: `<div style="
                    background: ${color};
                    width: 28px; height: 28px;
                    border-radius: 50%;
                    border: 3px solid #fff;
                    box-shadow: 0 2px 8px rgba(0,0,0,0.4);
                    display: flex; align-items: center; justify-content: center;
                ">
                    <i class="fas fa-briefcase" style="color:#fff; font-size:12px;"></i>
                </div>`,
                iconSize: [28, 28],
                iconAnchor: [14, 14],
                popupAnchor: [0, -16]
            });
        }

        const iconActive  = makeLargeIcon('#16a34a');
        const iconPlanned = makeLargeIcon('#d97706');
        const iconIdle    = makeIcon('#9ca3af');

        // ===== Store markers (เก็บ ref เพื่อ zoom) =====
        const markers = {};
        const bounds  = [];

        // ---- Store markers (small, idle) ----
        allStores.forEach(store => {
            if (!store.lat || !store.lng) return;

            const isActive  = activeStoreIds.includes(parseInt(store.id));
            const isPlanned = plannedStoreIds.includes(parseInt(store.id));

            // ถ้ามีงาน active/planned → ข้ามตรงนี้ จะใช้ marker ใหญ่แทน
            if (isActive || isPlanned) return;

            const m = L.marker([store.lat, store.lng], { icon: iconIdle }).addTo(map);
            m.bindPopup(buildStorePopup(store));
            markers['store-' + store.id] = m;
            bounds.push([store.lat, store.lng]);
        });

        // ---- Active job markers (large, green) ----
        activeJobs.forEach((job, i) => {
            if (!job.lat || !job.lng) return;

            const diff = Math.floor((Date.now() / 1000) - new Date(job.start_time.replace(' ', 'T')).getTime() / 1000);
            const h = Math.floor(diff / 3600);
            const m = Math.floor((diff % 3600) / 60);
            const dur = h + ':' + String(m).padStart(2, '0');

            const mk = L.marker([job.lat, job.lng], { icon: iconActive, zIndexOffset: 1000 }).addTo(map);
            mk.bindPopup(buildJobPopup(job, 'active', dur));
            markers['active-' + i] = mk;
            // อัพเดท store ref ด้วย
            markers['store-' + job.map_id] = mk;
            bounds.push([job.lat, job.lng]);
        });

        // ---- Planned job markers (large, orange) ----
        plannedJobs.forEach((job, i) => {
            if (!job.lat || !job.lng) return;

            const mk = L.marker([job.lat, job.lng], { icon: iconPlanned, zIndexOffset: 500 }).addTo(map);
            mk.bindPopup(buildJobPopup(job, 'planned'));
            markers['planned-' + i] = mk;
            if (!markers['store-' + job.map_id]) {
                markers['store-' + job.map_id] = mk;
            }
            bounds.push([job.lat, job.lng]);
        });

        // ===== Fit bounds =====
        if (bounds.length > 0) {
            map.fitBounds(bounds, { padding: [40, 40] });
        }

        // ===== Popup builders =====
        function buildJobPopup(job, status, duration) {
            const statusLabel = status === 'active'
                ? '<span style="color:#16a34a; font-weight:700;"><i class="fas fa-circle-check"></i> Active</span>'
                : '<span style="color:#d97706; font-weight:700;"><i class="fas fa-clock"></i> Planned</span>';

            let html = `
                <div style="min-width:220px; font-size:0.88rem;">
                    <div style="font-weight:800; font-size:1rem; margin-bottom:6px;">
                        ${escHtml(job.place_name)}
                    </div>
                    <div style="margin-bottom:4px;">${statusLabel}</div>
                    <div style="margin-bottom:4px;">
                        <i class="fas fa-user" style="width:16px;"></i> ${escHtml(job.full_name)}
                    </div>`;

            if (job.job_detail) {
                html += `<div style="margin-bottom:4px;">
                    <i class="fas fa-wrench" style="width:16px;"></i> ${escHtml(job.job_detail)}
                </div>`;
            }

            html += `<div style="margin-bottom:4px;">
                <i class="fas fa-clock" style="width:16px;"></i> ${job.start_time.substring(11, 16)} น.`;
            if (duration) {
                html += ` <span style="background:#e0f2fe; padding:1px 6px; border-radius:4px; font-family:monospace; font-size:0.8rem;">${duration}</span>`;
            }
            html += `</div>`;

            if (job.contact_name || job.contact_phone) {
                html += `<hr style="margin:6px 0;">`;
                if (job.contact_name) {
                    html += `<div><i class="fas fa-user-tie" style="width:16px;"></i> ${escHtml(job.contact_name)}</div>`;
                }
                if (job.contact_phone) {
                    html += `<div><a href="tel:${escHtml(job.contact_phone)}" style="text-decoration:none;">
                        <i class="fas fa-phone" style="width:16px;"></i> ${escHtml(job.contact_phone)}
                    </a></div>`;
                }
            }

            if (job.google_map_link) {
                html += `<div style="margin-top:8px;">
                    <a href="${escHtml(job.google_map_link)}" target="_blank" class="btn btn-sm btn-outline-primary w-100">
                        <i class="fas fa-map-marked-alt me-1"></i>เปิด Google Maps
                    </a>
                </div>`;
            }

            html += `</div>`;
            return html;
        }

        function buildStorePopup(store) {
            let html = `
                <div style="min-width:200px; font-size:0.88rem;">
                    <div style="font-weight:800; font-size:1rem; margin-bottom:6px;">
                        ${escHtml(store.place_name)}
                    </div>
                    <div style="color:#9ca3af; margin-bottom:4px;">
                        <i class="fas fa-circle" style="font-size:0.5rem; vertical-align:middle;"></i> ว่าง (ไม่มีงาน)
                    </div>`;

            if (store.contact_name || store.contact_phone) {
                html += `<hr style="margin:6px 0;">`;
                if (store.contact_name) {
                    html += `<div><i class="fas fa-user-tie" style="width:16px;"></i> ${escHtml(store.contact_name)}</div>`;
                }
                if (store.contact_phone) {
                    html += `<div><a href="tel:${escHtml(store.contact_phone)}" style="text-decoration:none;">
                        <i class="fas fa-phone" style="width:16px;"></i> ${escHtml(store.contact_phone)}
                    </a></div>`;
                }
            }

            if (store.google_map_link) {
                html += `<div style="margin-top:8px;">
                    <a href="${escHtml(store.google_map_link)}" target="_blank" class="btn btn-sm btn-outline-primary w-100">
                        <i class="fas fa-map-marked-alt me-1"></i>เปิด Google Maps
                    </a>
                </div>`;
            }

            html += `</div>`;
            return html;
        }

        function escHtml(str) {
            if (!str) return '';
            const d = document.createElement('div');
            d.textContent = str;
            return d.innerHTML;
        }

        // ===== Zoom to marker on sidebar click =====
        function zoomTo(lat, lng, key) {
            map.setView([lat, lng], 16, { animate: true });
            if (markers[key]) {
                markers[key].openPopup();
            }
        }
    </script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
