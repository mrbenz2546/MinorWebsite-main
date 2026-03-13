<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../connect.php';
require_once __DIR__ . '/../repositories/WorkRepository.php';

$work_id = (int)($_GET['work_id'] ?? 0);
if ($work_id <= 0) {
    die('ไม่พบรหัสงาน');
}

$workRepo = new WorkRepository();
$job = $workRepo->findById($work_id);

if (!$job || $job['status'] !== 'active') {
    die('ไม่พบงานนี้หรืองานถูกปิดแล้ว');
}

$pageTitle = "ปิดงาน #$work_id";
$pageCss = [];
$pageJs  = [];
require_once __DIR__ . '/../layout/header.php';
?>

<main class="container py-4">
<h4>ปิดงาน</h4>

<div class="card mb-3">
    <div class="card-body">
        <p><strong>สถานที่:</strong> <?= htmlspecialchars($job['place_name']) ?></p>
        <p><strong>พนักงาน:</strong> <?= htmlspecialchars($job['full_name']) ?></p>
        <p><strong>เริ่ม:</strong> <?= $job['start_time'] ?></p>
        <p><strong>รายละเอียด:</strong> <?= htmlspecialchars($job['job_detail'] ?? '-') ?></p>
        <form method="post" action="end_work_save.php">
            <?= csrfField() ?>
            <input type="hidden" name="work_id" value="<?= $job['id'] ?>">
            <input type="hidden" name="end_time" value="<?= date('Y-m-d H:i:s') ?>">
            <button class="btn btn-danger" onclick="return confirm('ยืนยันปิดงาน?')">ยืนยันปิดงาน</button>
            <a href="../index.php" class="btn btn-secondary">ยกเลิก</a>
        </form>
    </div>
</div>
</main>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
