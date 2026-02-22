<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../connect.php';

$today = date('Y-m-d');
$escapedToday = $conn->real_escape_string($today);

$recentClosed = $conn->query("
    SELECT
        h.id, h.emp_id, h.full_name, h.place_name, h.solution,
        h.start_time, h.end_time, h.priority, h.category,
        (SELECT wp.file_name FROM work_photos wp WHERE wp.history_id = h.id AND wp.photo_type = 'stamp' LIMIT 1) AS stamp_photo
    FROM history h
    WHERE DATE(h.end_time) = '$escapedToday'
    ORDER BY h.end_time DESC
");
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>งานที่เพิ่งปิดวันนี้ | IT Support</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="sticky-top">
<?php include __DIR__ . '/../layout/navbar.php'; ?>
</div>

<main class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4><i class="fas fa-check-circle text-success"></i> งานที่เพิ่งปิดวันนี้ (<?= date('d/m/Y') ?>)</h4>
        <span class="badge bg-success fs-6"><?= $recentClosed->num_rows ?> งาน</span>
    </div>

    <?php if ($recentClosed->num_rows == 0): ?>
        <div class="text-center text-muted py-5">
            <i class="fas fa-inbox fa-3x d-block mb-3"></i>
            ยังไม่มีงานที่ปิดวันนี้
        </div>
    <?php else: ?>
    <div class="list-group shadow-sm">
        <?php while($rc = $recentClosed->fetch_assoc()):
            $endDt = date('H:i', strtotime($rc['end_time']));
            $startDt = date('H:i', strtotime($rc['start_time']));
            $diffSec = strtotime($rc['end_time']) - strtotime($rc['start_time']);
            $diffH = floor($diffSec / 3600);
            $diffM = floor(($diffSec % 3600) / 60);
            $durationStr = ($diffH > 0 ? $diffH . ' ชม. ' : '') . $diffM . ' นาที';
        ?>
        <a href="<?= BASE_URL ?>/history/history_detail.php?id=<?= $rc['id'] ?>" class="list-group-item list-group-item-action">
            <div class="d-flex align-items-center gap-3">
                <?php if (!empty($rc['stamp_photo'])): ?>
                <img src="<?= BASE_URL ?>/uploads/work_reports/<?= htmlspecialchars($rc['stamp_photo']) ?>"
                     alt="stamp" style="width:50px; height:50px; object-fit:cover; border-radius:6px; border:2px solid #e0e0e0;">
                <?php else: ?>
                <div style="width:50px; height:50px; border-radius:6px; background:#f5f5f5; display:flex; align-items:center; justify-content:center; border:2px solid #e0e0e0;">
                    <i class="fas fa-image text-muted"></i>
                </div>
                <?php endif; ?>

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
                        <i class="fas fa-clock me-1"></i><?= $startDt ?> - <?= $endDt ?>
                        <span class="text-success">(<?= $durationStr ?>)</span>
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
        <?php endwhile; ?>
    </div>
    <?php endif; ?>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
