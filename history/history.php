<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../connect.php';
require_once __DIR__ . '/../repositories/HistoryRepository.php';

$date   = $_GET['date']   ?? date('Y-m-d');
$search = $_GET['search'] ?? '';

$histRepo   = new HistoryRepository();
$historyArr = $histRepo->search($search, $date);
$total      = count($historyArr);

$pageTitle = 'ประวัติงาน';
$pageCss = [];
$pageJs  = [];
require_once __DIR__ . '/../layout/header.php';
?>

<main class="container py-4">

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h4 class="mb-0"><i class="fas fa-history me-2"></i>ประวัติงาน</h4>
        <small class="text-muted">
            <?= date('d/m/Y', strtotime($date)) ?>
            &nbsp;·&nbsp; <strong><?= $total ?></strong> รายการ
        </small>
    </div>
</div>

<form class="d-flex flex-wrap align-items-center gap-2 mb-3" method="get">

    <?php /* -- วันที่ -- */ ?>
    <div class="input-group flex-nowrap" style="width:175px;">
        <span class="input-group-text bg-white text-secondary border-end-0 pe-1">
            <i class="fa-solid fa-calendar-day fa-sm"></i>
        </span>
        <input type="date" name="date" class="form-control border-start-0 ps-1"
               value="<?= htmlspecialchars($date) ?>">
    </div>

    <a href="?date=<?= date('Y-m-d') ?>&search=<?= urlencode($search) ?>"
       class="btn btn-outline-secondary btn-sm text-nowrap px-3">วันนี้</a>

    <?php /* -- ค้นหา -- */ ?>
    <div class="input-group flex-nowrap" style="width:260px;">
        <span class="input-group-text bg-white text-secondary border-end-0 pe-1">
            <i class="fa-solid fa-magnifying-glass fa-sm"></i>
        </span>
        <input type="text" name="search" class="form-control border-start-0 ps-1"
               placeholder="สถานที่ / พนักงาน..."
               value="<?= htmlspecialchars($search) ?>">
    </div>

    <button type="submit" class="btn btn-dark text-nowrap px-4">
        <i class="fa-solid fa-search me-1"></i>ค้นหา
    </button>

    <div class="ms-auto d-flex gap-2">
        <a href="export_history_excel.php?date=<?= urlencode($date) ?>&search=<?= urlencode($search) ?>"
           class="btn btn-success btn-sm">
            <i class="fas fa-file-excel me-1"></i>Excel
        </a>
        <a href="export_history_pdf.php?date=<?= urlencode($date) ?>&search=<?= urlencode($search) ?>"
           class="btn btn-danger btn-sm">
            <i class="fas fa-file-pdf me-1"></i>PDF
        </a>
    </div>

</form>

<?php if ($total === 0): ?>
    <div class="text-center text-muted py-5">
        <i class="fas fa-inbox fa-3x d-block mb-3"></i>
        ไม่มีข้อมูลประวัติงานในวันที่เลือก
    </div>
<?php else: ?>
<div class="table-responsive">
<table class="table table-bordered table-hover align-middle">
    <thead class="table-dark">
        <tr>
            <th class="text-center" style="width:40px;">#</th>
            <th>รหัส</th>
            <th>พนักงาน</th>
            <th>สถานที่</th>
            <th>ความสำคัญ</th>
            <th>ประเภท</th>
            <th>Solution</th>
            <th>เริ่ม</th>
            <th>สิ้นสุด</th>
            <th class="text-center">ดูรายละเอียด</th>
        </tr>
    </thead>
    <tbody>
    <?php $i = 1; foreach ($historyArr as $row): ?>
    <tr>
        <td class="text-center text-muted"><?= $i++ ?></td>
        <td><?= htmlspecialchars($row['emp_id'] ?? '-') ?></td>
        <td><?= htmlspecialchars($row['full_name'] ?? '-') ?></td>
        <td><?= htmlspecialchars($row['place_name']) ?></td>
        <td><?= priorityBadge($row['priority'] ?? 'normal') ?></td>
        <td><?= categoryBadge($row['category'] ?? '') ?></td>
        <td>
            <?php
                $sol = $row['solution'] ?? '-';
                echo htmlspecialchars(mb_strlen($sol, 'UTF-8') > 50 ? mb_substr($sol, 0, 50, 'UTF-8') . '…' : $sol);
            ?>
        </td>
        <td class="text-nowrap small"><?= date('H:i', strtotime($row['start_time'])) ?> น.</td>
        <td class="text-nowrap small"><?= date('H:i', strtotime($row['end_time'])) ?> น.</td>
        <td class="text-center">
            <a href="history_detail.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-eye"></i>
            </a>
        </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>

</main>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
