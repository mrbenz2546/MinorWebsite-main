<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../connect.php';
require_once __DIR__ . '/../repositories/HistoryRepository.php';

$histRepo = new HistoryRepository();
$today = date('Y-m-d');
$recentClosed = $histRepo->getClosedTodayWithStamp($today);

$pageTitle = 'งานที่เพิ่งปิดวันนี้';
$pageCss = [];
$pageJs  = [];
require_once __DIR__ . '/../layout/header.php';
?>

<main class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4><i class="fas fa-check-circle text-success"></i> งานที่เพิ่งปิดวันนี้ (<?= date('d/m/Y') ?>)</h4>
        <span class="badge bg-success fs-6"><?= count($recentClosed) ?> งาน</span>
    </div>

    <?php if (empty($recentClosed)): ?>
        <div class="text-center text-muted py-5">
            <i class="fas fa-inbox fa-3x d-block mb-3"></i>
            ยังไม่มีงานที่ปิดวันนี้
        </div>
    <?php else: ?>
    <div class="list-group shadow-sm">
        <?php foreach ($recentClosed as $rc):
            $endDt = date('H:i', strtotime($rc['end_time']));
        ?>
        <a href="<?= BASE_URL ?>/history/history_detail.php?id=<?= $rc['id'] ?>" class="list-group-item list-group-item-action">
            <div class="d-flex align-items-center gap-3">
                <div style="flex:1; min-width:0;">
                    <div class="fw-bold">
                        <i class="fas fa-map-marker-alt text-secondary me-1"></i><?= htmlspecialchars($rc['place_name']) ?>
                        <?= priorityBadge($rc['priority'] ?? 'normal') ?>
                        <?php if (!empty($rc['category'])): ?>
                            <?= categoryBadge($rc['category']) ?>
                        <?php endif; ?>
                    </div>
                    <small class="text-muted">
                        <i class="fas fa-user me-1"></i><?= htmlspecialchars($rc['full_name']) ?>
                        &nbsp;&middot;&nbsp;
                        <i class="fas fa-clock me-1"></i><?= $endDt ?> น.
                    </small>
                    <?php if (!empty($rc['solution'])): ?>
                    <div class="mt-1">
                        <span class="badge bg-success bg-opacity-10 text-success border border-success" style="font-size:0.75rem;">
                            <i class="fas fa-wrench me-1"></i><?= htmlspecialchars($rc['solution']) ?>
                        </span>
                    </div>
                    <?php endif; ?>
                </div>

                <i class="fas fa-chevron-right text-muted"></i>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
