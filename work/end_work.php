<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../connect.php';

$work_id = $_GET['work_id'] ?? '';
if (empty($work_id)) {
    die('ไม่พบรหัสงาน');
}

$stmt = $conn->prepare("
    SELECT w.*, ei.full_name
    FROM work w
    JOIN employee_info ei ON w.emp_id = ei.emp_id
    WHERE w.id = ? AND w.status = 'active'
");
$stmt->bind_param("i", $work_id);
$stmt->execute();
$job = $stmt->get_result()->fetch_assoc();

if (!$job) {
    die('ไม่พบงานนี้หรืองานถูกปิดแล้ว');
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>ปิดงาน #<?= $work_id ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="sticky-top">
<?php include __DIR__ . '/../layout/navbar.php'; ?>
</div>

<main class="container py-4">
<h4>ปิดงาน</h4>

<div class="card mb-3">
    <div class="card-body">
        <p><strong>สถานที่:</strong> <?= htmlspecialchars($job['place_name']) ?></p>
        <p><strong>พนักงาน:</strong> <?= htmlspecialchars($job['full_name']) ?></p>
        <p><strong>เริ่ม:</strong> <?= $job['start_time'] ?></p>
        <p><strong>รายละเอียด:</strong> <?= htmlspecialchars($job['job_detail'] ?? '-') ?></p>
        <form method="post" action="end_work_save.php">
            <input type="hidden" name="work_id" value="<?= $job['id'] ?>">
            <input type="hidden" name="end_time" value="<?= date('Y-m-d H:i:s') ?>">
            <button class="btn btn-danger" onclick="return confirm('ยืนยันปิดงาน?')">ยืนยันปิดงาน</button>
            <a href="../index.php" class="btn btn-secondary">ยกเลิก</a>
        </form>
    </div>
</div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
