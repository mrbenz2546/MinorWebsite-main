<?php
session_start();
include '../auth_guard.php';
requireRole(['admin','super_admin']);
include '../connect.php';

$employees = $conn->query("SELECT emp_id, full_name FROM employee_info ORDER BY emp_id");
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>สร้างงานบริการ</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
</head>
<body>

<div class="container py-4">
<h2><i class="fas fa-plus-circle"></i> สร้างงานบริการ (JOB)</h2>
<hr>

<form method="POST" action="save_job.php">
    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label">ชื่องาน / สถานที่</label>
            <input type="text" name="job_name" class="form-control" required>
        </div>
        <div class="col-md-6">
            <label class="form-label">เลือกพนักงาน</label>
            <select name="emp_id" class="form-select" required>
                <option value="">-- เลือกพนักงาน --</option>
                <?php while($e = $employees->fetch_assoc()) { ?>
                    <option value="<?= htmlspecialchars($e['emp_id']) ?>">
                        <?= htmlspecialchars($e['full_name']) ?> (<?= $e['emp_id'] ?>)
                    </option>
                <?php } ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">Latitude</label>
            <input type="text" id="lat" name="latitude" class="form-control" readonly>
        </div>
        <div class="col-md-3">
            <label class="form-label">Longitude</label>
            <input type="text" id="lng" name="longitude" class="form-control" readonly>
        </div>
        <div class="col-md-6">
            <small class="text-muted">คลิกบนแผนที่เพื่อเลือกพิกัด</small>
        </div>
    </div>

    <div id="map" style="height: 400px; width: 100%; margin-top: 15px; border-radius: 10px;"></div>

    <button type="submit" class="btn btn-primary mt-3"><i class="fas fa-save"></i> บันทึกงาน</button>
    <a href="dashboard.php" class="btn btn-secondary mt-3">ยกเลิก</a>
</form>
</div>

<script>
const map = L.map('map').setView([13.7563, 100.5018], 10);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(map);

let marker = null;

map.on('click', function(e) {
    const lat = e.latlng.lat;
    const lng = e.latlng.lng;

    document.getElementById('lat').value = lat;
    document.getElementById('lng').value = lng;

    if (marker) map.removeLayer(marker);
    marker = L.marker([lat, lng]).addTo(map);
});
</script>

</body>
</html>
