<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin', 'super_admin']);
require_once __DIR__ . '/../connect.php';

// ดึงงาน active ที่มีพิกัดจาก map
$sql = "
    SELECT 
        ei.full_name,
        w.place_name,
        w.job_detail,
        w.start_time,
        m.lat,
        m.lng,
        m.google_map_link
    FROM work w
    JOIN employee_info ei ON w.emp_id = ei.emp_id
    LEFT JOIN map m ON w.map_id = m.id
    WHERE w.status = 'active'
      AND m.lat IS NOT NULL
      AND m.lng IS NOT NULL
";
$result = $conn->query($sql);

$jobs = [];
while ($row = $result->fetch_assoc()) {
    $jobs[] = $row;
}
?>

<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <title>Job Location Map</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Leaflet -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <style>
        #map {
            height: 450px;
            border-radius: 12px;
        }
    </style>
</head>

<body>

    <!-- Navbar -->
    <?php require_once __DIR__ . '/../layout/navbar.php'; ?>

    <!-- Content -->
    <div class="container-fluid mt-4">

        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="mb-0">
                <i class="fa-solid fa-map-location-dot text-primary"></i>
                แผนที่ตำแหน่งงานวันนี้
                <span class="text-muted fs-6">(<?= date('d/m/Y'); ?>)</span>
            </h4>

            <a href="../index.php" class="btn btn-outline-secondary">
                <i class="fa-solid fa-arrow-left"></i> กลับหน้าหลัก
            </a>
        </div>

        <div class="row g-3">

            <!-- Job List -->
            <div class="col-md-4">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-light fw-bold">
                        📋 รายการงาน
                    </div>
                    <div class="list-group list-group-flush">

                        <?php if (empty($jobs)): ?>
                            <div class="list-group-item text-center text-muted">
                                ไม่มีงาน active ที่มีพิกัด
                            </div>
                        <?php else: ?>
                            <?php foreach ($jobs as $job): ?>
                                <a href="<?= htmlspecialchars($job['google_map_link']) ?>"
                                   target="_blank"
                                   class="list-group-item list-group-item-action">

                                    <div class="fw-bold">
                                        <?= htmlspecialchars($job['full_name']) ?>
                                    </div>

                                    <div class="small text-muted">
                                        📍 <?= htmlspecialchars($job['place_name']) ?>
                                    </div>

                                    <div class="small text-muted">
                                        🕐 <?= date('H:i', strtotime($job['start_time'])) ?> น.
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        <?php endif; ?>

                    </div>
                </div>
            </div>

            <!-- Map -->
            <div class="col-md-8">
                <div class="card shadow-sm">
                    <div class="card-header bg-light fw-bold">
                        🗺️ แผนที่
                    </div>
                    <div class="card-body p-2">
                        <div id="map"></div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- Script -->
    <script>
        const jobs = <?= json_encode($jobs, JSON_UNESCAPED_UNICODE); ?>;

        const map = L.map('map').setView([13.7563, 100.5018], 11);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap'
        }).addTo(map);

        const bounds = [];

        jobs.forEach(job => {
            if (!job.lat || !job.lng) return;

            const marker = L.marker([job.lat, job.lng]).addTo(map);
            marker.bindPopup(`
                <strong>${job.place_name}</strong><br>
                👤 ${job.full_name}<br>
                🕐 ${job.start_time}
            `);

            bounds.push([job.lat, job.lng]);
        });

        if (bounds.length > 0) {
            map.fitBounds(bounds, { padding: [30, 30] });
        }
    </script>

</body>
</html>
