<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../connect.php';
require_once __DIR__ . '/../repositories/EmployeeRepository.php';

$empRepo = new EmployeeRepository();
$employees = $empRepo->findAll();

$pageTitle = 'สร้างงานบริการ';
$pageCss = [];
$pageJs  = ['create-job.js'];
$extraHead = '<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" /><script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>';
require_once __DIR__ . '/../layout/header.php';
?>

<div class="container py-4">
<h2><i class="fas fa-plus-circle"></i> สร้างงานบริการ (JOB)</h2>
<hr>

<form method="POST" action="save_job.php">
    <?= csrfField() ?>
    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label">ชื่องาน / สถานที่</label>
            <input type="text" name="job_name" class="form-control" required>
        </div>
        <div class="col-md-6">
            <label class="form-label">เลือกพนักงาน</label>
            <select name="emp_id" class="form-select" required>
                <option value="">-- เลือกพนักงาน --</option>
                <?php foreach ($employees as $e): ?>
                    <option value="<?= htmlspecialchars($e['emp_id']) ?>">
                        <?= htmlspecialchars($e['full_name']) ?> (<?= $e['emp_id'] ?>)
                    </option>
                <?php endforeach; ?>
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

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
