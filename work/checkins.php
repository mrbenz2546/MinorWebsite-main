<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin', 'super_admin']);
require_once __DIR__ . '/../connect.php';

// ดึงงาน Active ที่มีรูปเช็คอิน
$checkins = $conn->query("
    SELECT w.id AS work_id, w.emp_id, w.place_name, w.job_detail,
           w.start_time, w.priority, w.category, w.checkin_photo,
           ei.full_name,
           m.contact_name, m.contact_phone, m.google_map_link
    FROM work w
    JOIN employee_info ei ON w.emp_id = ei.emp_id
    LEFT JOIN map m ON w.map_id = m.id
    WHERE w.status = 'active' AND w.checkin_photo IS NOT NULL AND w.checkin_photo != ''
    ORDER BY w.start_time DESC
");

$rows = [];
while ($r = $checkins->fetch_assoc()) {
    $rows[] = $r;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เช็คอินงาน | IT Support</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body { background: #f0f2f5; }

        .page-head {
            background: linear-gradient(135deg, #059669, #047857);
            border-radius: 14px;
            padding: 24px 28px;
            color: #fff;
            margin-bottom: 24px;
        }
        .page-head h4 { font-weight: 800; margin: 0; }
        .page-head p { opacity: 0.7; margin: 4px 0 0; font-size: 0.85rem; }

        .checkin-card {
            background: #fff;
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 1px 4px rgba(0,0,0,0.06);
            transition: all 0.2s;
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        .checkin-card:hover {
            box-shadow: 0 6px 20px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }

        .checkin-photo {
            width: 100%;
            height: 200px;
            object-fit: cover;
            cursor: pointer;
            transition: opacity 0.2s;
        }
        .checkin-photo:hover { opacity: 0.9; }

        .checkin-body {
            padding: 16px;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .checkin-emp {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }
        .checkin-avatar {
            width: 36px; height: 36px;
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-weight: 700; font-size: 0.85rem;
            color: #fff; flex-shrink: 0;
        }
        .checkin-emp-name { font-weight: 700; font-size: 0.9rem; color: #1e293b; }
        .checkin-emp-id { font-size: 0.75rem; color: #94a3b8; }

        .checkin-place {
            font-weight: 700;
            font-size: 0.95rem;
            color: #0f172a;
            margin-bottom: 6px;
        }
        .checkin-detail {
            font-size: 0.8rem;
            color: #64748b;
            margin-bottom: 8px;
        }
        .checkin-detail i { width: 14px; text-align: center; }

        .checkin-time {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: auto;
            padding-top: 10px;
            border-top: 1px solid #f1f5f9;
        }
        .checkin-time .ct-clock {
            font-family: 'Consolas', monospace;
            font-size: 0.82rem;
            font-weight: 700;
            padding: 3px 10px;
            border-radius: 8px;
            background: #dcfce7;
            color: #15803d;
        }
        .checkin-time .ct-ago {
            font-size: 0.75rem;
            color: #94a3b8;
        }

        .checkin-actions {
            display: flex;
            gap: 6px;
            padding: 12px 16px;
            background: #f8fafc;
            border-top: 1px solid #f1f5f9;
        }
        .checkin-actions .btn { font-size: 0.75rem; border-radius: 8px; flex: 1; }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #94a3b8;
        }
        .empty-state i { font-size: 3rem; display: block; margin-bottom: 12px; }
        .empty-state p { font-size: 0.9rem; margin: 0; }
    </style>
</head>
<body>

<?php require_once __DIR__ . '/../layout/navbar.php'; ?>

<div class="container-fluid py-4" style="max-width:1400px;">

    <!-- Header -->
    <div class="page-head">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
            <div>
                <h4><i class="fa-solid fa-camera-retro me-2"></i>เช็คอินงาน</h4>
                <p>งานที่พนักงานเช็คอินพร้อมรูปถ่ายยืนยัน &mdash; <?= count($rows) ?> งาน</p>
            </div>
            <div class="d-flex gap-2">
                <a href="../planning.php" class="btn btn-light btn-sm" style="border-radius:10px; padding:7px 16px; font-weight:600; font-size:0.82rem;">
                    <i class="fa-solid fa-clipboard-list me-1"></i> แผนงาน
                </a>
                <a href="../index.php" class="btn btn-outline-light btn-sm" style="border-radius:10px; padding:7px 16px; font-size:0.82rem;">
                    <i class="fa-solid fa-arrow-left me-1"></i> กลับหน้าหลัก
                </a>
            </div>
        </div>
    </div>

    <?php if (empty($rows)): ?>
        <div class="empty-state">
            <i class="fa-solid fa-camera-slash"></i>
            <p>ยังไม่มีงานที่เช็คอินขณะนี้</p>
        </div>
    <?php else: ?>
        <div class="row g-3">
            <?php
            $avatarColors = ['#3b82f6','#16a34a','#d97706','#8b5cf6','#ec4899','#06b6d4','#f43f5e','#10b981'];
            foreach ($rows as $i => $row):
                $diff = time() - strtotime($row['start_time']);
                $h = floor($diff / 3600);
                $m = floor(($diff % 3600) / 60);
                $duration = $h . ':' . str_pad($m, 2, '0', STR_PAD_LEFT);
                $initial = mb_substr($row['full_name'], 0, 1);
                $color = $avatarColors[$i % count($avatarColors)];
            ?>
            <div class="col-sm-6 col-lg-4 col-xl-3">
                <div class="checkin-card">
                    <!-- Photo -->
                    <img src="../uploads/checkin/<?= htmlspecialchars($row['checkin_photo']) ?>"
                         alt="checkin"
                         class="checkin-photo"
                         onclick="openPhoto(this.src)"
                         onerror="this.src='data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%22400%22 height=%22200%22><rect fill=%22%23f1f5f9%22 width=%22400%22 height=%22200%22/><text x=%2250%%22 y=%2250%%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 fill=%22%2394a3b8%22 font-size=%2214%22>No Photo</text></svg>'">

                    <div class="checkin-body">
                        <!-- Employee -->
                        <div class="checkin-emp">
                            <div class="checkin-avatar" style="background:<?= $color ?>;"><?= $initial ?></div>
                            <div>
                                <div class="checkin-emp-name"><?= htmlspecialchars($row['full_name']) ?></div>
                                <div class="checkin-emp-id"><?= htmlspecialchars($row['emp_id']) ?></div>
                            </div>
                        </div>

                        <!-- Place + Detail -->
                        <div class="checkin-place">
                            <i class="fa-solid fa-location-dot text-danger me-1"></i><?= htmlspecialchars($row['place_name']) ?>
                        </div>

                        <?php if ($row['job_detail']): ?>
                        <div class="checkin-detail">
                            <i class="fa-solid fa-wrench"></i> <?= htmlspecialchars($row['job_detail']) ?>
                        </div>
                        <?php endif; ?>

                        <div class="mb-2">
                            <?= priorityBadge($row['priority'] ?? 'normal') ?>
                            <?php if (!empty($row['category'])): ?>
                                <?= categoryBadge($row['category']) ?>
                            <?php endif; ?>
                        </div>

                        <!-- Time -->
                        <div class="checkin-time">
                            <span class="ct-clock"><i class="fa-solid fa-stopwatch me-1"></i><?= $duration ?></span>
                            <span class="ct-ago">เช็คอิน <?= date('H:i', strtotime($row['start_time'])) ?> น.</span>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="checkin-actions">
                        <?php if ($row['contact_phone']): ?>
                        <a href="tel:<?= htmlspecialchars($row['contact_phone']) ?>" class="btn btn-outline-success">
                            <i class="fa-solid fa-phone me-1"></i>โทร
                        </a>
                        <?php endif; ?>
                        <?php if ($row['google_map_link']): ?>
                        <a href="<?= htmlspecialchars($row['google_map_link']) ?>" target="_blank" class="btn btn-outline-primary">
                            <i class="fa-solid fa-location-dot me-1"></i>แผนที่
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</div>

<!-- Modal ดูรูปใหญ่ -->
<div class="modal fade" id="photoModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="border-radius:16px; overflow:hidden; background:transparent; border:none;">
            <div class="text-end p-2">
                <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal" style="border-radius:50%; width:36px; height:36px;">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div class="modal-body text-center p-0">
                <img id="modalPhoto" src="" alt="" style="max-width:100%; max-height:80vh; border-radius:12px;">
            </div>
        </div>
    </div>
</div>

<script>
function openPhoto(src) {
    document.getElementById('modalPhoto').src = src;
    new bootstrap.Modal(document.getElementById('photoModal')).show();
}
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
