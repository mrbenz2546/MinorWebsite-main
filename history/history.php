<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../connect.php';
require_once __DIR__ . '/../repositories/HistoryRepository.php';

$search = $_GET['search'] ?? '';
$histRepo = new HistoryRepository();
$historyArr = $histRepo->search($search);

$pageTitle = 'ประวัติงาน';
$pageCss = [];
$pageJs  = [];
require_once __DIR__ . '/../layout/header.php';
?>

<main class="container py-4">
<h4><i class="fas fa-history"></i> ประวัติงาน</h4>

<form class="row g-2 mb-3" method="get">
    <div class="col-auto">
        <input type="text" name="search" class="form-control" placeholder="ค้นหาสถานที่/พนักงาน" value="<?= htmlspecialchars($search) ?>">
    </div>
    <div class="col-auto">
        <button class="btn btn-primary">ค้นหา</button>
    </div>
    <div class="col-auto">
        <a href="export_history_excel.php?search=<?= urlencode($search) ?>" class="btn btn-success"><i class="fas fa-file-excel"></i> Excel</a>
    </div>
    <div class="col-auto">
        <a href="export_history_pdf.php?search=<?= urlencode($search) ?>" class="btn btn-danger"><i class="fas fa-file-pdf"></i> PDF</a>
    </div>
</form>

<table class="table table-bordered table-hover">
    <thead class="table-dark">
        <tr>
            <th>#</th>
            <th>รหัส</th>
            <th>พนักงาน</th>
            <th>สถานที่</th>
            <th>ความสำคัญ</th>
            <th>ประเภท</th>
            <th>Solution</th>
            <th>เริ่ม</th>
            <th>สิ้นสุด</th>
            <th>จัดการ</th>
        </tr>
    </thead>
    <tbody>
    <?php $i=1; foreach ($historyArr as $row): ?>
    <tr>
        <td><?= $i++ ?></td>
        <td><?= htmlspecialchars($row['emp_id'] ?? '-') ?></td>
        <td><?= htmlspecialchars($row['full_name'] ?? '-') ?></td>
        <td><?= htmlspecialchars($row['place_name']) ?></td>
        <td><?= priorityBadge($row['priority'] ?? 'normal') ?></td>
        <td><?= categoryBadge($row['category'] ?? '') ?></td>
        <td><?= htmlspecialchars(mb_substr($row['solution'] ?? '-', 0, 60, 'UTF-8')) ?><?= mb_strlen($row['solution'] ?? '', 'UTF-8') > 60 ? '...' : '' ?></td>
        <td><?= $row['start_time'] ?></td>
        <td><?= $row['end_time'] ?></td>
        <td><a href="history_detail.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-info"><i class="fas fa-eye"></i> ดู</a></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</main>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
