<?php
// =============================================================
// checkins.php — หน้าแสดงการเช็คอินงานของพนักงาน
// =============================================================
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin', 'super_admin']);
require_once __DIR__ . '/../connect.php';
require_once __DIR__ . '/../repositories/WorkRepository.php';

// ---------- รับค่า Filter ----------
$date   = $_GET['date']   ?? date('Y-m-d');
$search = $_GET['search'] ?? '';

// ---------- ดึงข้อมูล ----------
$workRepo = new WorkRepository();
$rows     = $workRepo->getCheckinsByFilter($date, $search);
$total    = count($rows);

// ---------- ค่าคงที่ที่ใช้ใน view ----------
$avatarColors = ['#3b82f6','#16a34a','#d97706','#8b5cf6','#ec4899','#06b6d4','#f43f5e','#10b981'];
$priorityMap  = ['critical' => 'ด่วนมาก', 'high' => 'ด่วน', 'normal' => 'ปกติ', 'low' => 'ต่ำ'];

// ---------- Layout ----------
$pageTitle = 'เช็คอินงาน';
$pageCss   = ['checkins.css'];
$pageJs    = ['checkins.js'];
require_once __DIR__ . '/../layout/header.php';
?>

<div class="container-fluid py-4" style="max-width:1400px;">

    <?php /* ===== PAGE HEADER ===== */ ?>
    <div class="page-head">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h4 class="mb-0">
                    <i class="fa-solid fa-camera-retro me-2"></i>เช็คอินงาน
                </h4>
                <p class="mb-0">
                    งานที่พนักงานเช็คอินพร้อมรูปถ่ายยืนยัน &mdash; <strong><?= $total ?></strong> งาน
                </p>
            </div>
            <span class="ph-date-badge">
                <i class="fa-solid fa-calendar-check me-1"></i><?= date('d/m/Y', strtotime($date)) ?>
            </span>
        </div>
    </div>

    <?php /* ===== FILTER BAR ===== */ ?>
    <form method="get" class="d-flex align-items-center gap-2 mb-4 flex-nowrap" style="max-width:760px;">

        <?php /* -- วันที่ -- */ ?>
        <div class="input-group flex-nowrap" style="width:175px; flex-shrink:0;">
            <span class="input-group-text bg-white text-secondary border-end-0 pe-1">
                <i class="fa-solid fa-calendar-day fa-sm"></i>
            </span>
            <input type="date" name="date" class="form-control border-start-0 ps-1"
                   value="<?= htmlspecialchars($date) ?>">
        </div>

        <a href="?date=<?= date('Y-m-d') ?>&search=<?= urlencode($search) ?>"
           class="btn btn-outline-secondary btn-sm text-nowrap px-3">วันนี้</a>

        <?php /* -- ค้นหา -- */ ?>
        <div class="input-group flex-nowrap" style="width:300px; flex-shrink:0;">
            <span class="input-group-text bg-white text-secondary border-end-0 pe-1">
                <i class="fa-solid fa-magnifying-glass fa-sm"></i>
            </span>
            <input type="text" name="search" class="form-control border-start-0 ps-1"
                   placeholder="สถานที่ / พนักงาน / รายละเอียด..."
                   value="<?= htmlspecialchars($search) ?>">
        </div>

        <button type="submit" class="btn btn-dark text-nowrap px-4">
            <i class="fa-solid fa-search me-1"></i>ค้นหา
        </button>

    </form>

    <?php /* ===== CARD GRID ===== */ ?>
    <?php if ($total === 0): ?>

        <div class="empty-state">
            <i class="fa-solid fa-camera-slash"></i>
            <p>ยังไม่มีงานที่เช็คอินขณะนี้</p>
        </div>

    <?php else: ?>

        <div class="row g-3">
        <?php foreach ($rows as $i => $row):

            $color   = $avatarColors[$i % count($avatarColors)];
            $photoSrc = '../uploads/checkin/' . htmlspecialchars($row['checkin_photo']);

            // เตรียม data-* สำหรับ Detail Modal
            $dm = [
                'name'     => $row['full_name'],
                'empid'    => $row['emp_id'],
                'place'    => $row['place_name'],
                'detail'   => $row['job_detail']    ?? '-',
                'priority' => $priorityMap[$row['priority'] ?? 'normal'] ?? 'ปกติ',
                'category' => $row['category']      ?? '-',
                'time'     => date('d/m/Y H:i', strtotime($row['start_time'])),
                'phone'    => $row['contact_phone'] ?? '',
                'contact'  => $row['contact_name']  ?? '',
                'map'      => $row['google_map_link'] ?? '',
                'photo'    => $photoSrc,
                'color'    => $color,
            ];
        ?>
            <div class="col-sm-6 col-lg-4 col-xl-3">
                <div class="checkin-card"
                     data-name="<?= htmlspecialchars($dm['name']) ?>"
                     data-empid="<?= htmlspecialchars($dm['empid']) ?>"
                     data-place="<?= htmlspecialchars($dm['place']) ?>"
                     data-detail="<?= htmlspecialchars($dm['detail']) ?>"
                     data-priority="<?= htmlspecialchars($dm['priority']) ?>"
                     data-category="<?= htmlspecialchars($dm['category']) ?>"
                     data-time="<?= $dm['time'] ?>"
                     data-phone="<?= htmlspecialchars($dm['phone']) ?>"
                     data-contact="<?= htmlspecialchars($dm['contact']) ?>"
                     data-map="<?= htmlspecialchars($dm['map']) ?>"
                     data-photo="<?= $photoSrc ?>"
                     data-color="<?= $color ?>">

                    <?php /* -- รูปถ่ายเช็คอิน (คลิกดูใหญ่) -- */ ?>
                    <img src="<?= $photoSrc ?>"
                         alt="checkin photo"
                         class="checkin-photo"
                         onclick="openPhoto(this.src)"
                         onerror="this.src='data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%22400%22 height=%22200%22><rect fill=%22%23f1f5f9%22 width=%22400%22 height=%22200%22/><text x=%2250%%22 y=%2250%%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 fill=%22%2394a3b8%22 font-size=%2214%22>No Photo</text></svg>'">

                    <div class="checkin-body">

                        <?php /* -- ชื่อพนักงาน + ปุ่มดูรายละเอียด -- */ ?>
                        <div class="checkin-emp">
                            <div class="flex-grow-1">
                                <div class="checkin-emp-name"><?= htmlspecialchars($row['full_name']) ?></div>
                                <div class="checkin-emp-id"><?= htmlspecialchars($row['emp_id']) ?></div>
                            </div>
                            <a href="../planning.php?view=today&emp_id=<?= urlencode($row['emp_id']) ?>"
                               class="btn-eye"
                               title="ดูแผนงานวันนี้ของ <?= htmlspecialchars($row['full_name']) ?>">
                                <i class="fa-solid fa-eye"></i>
                            </a>
                        </div>

                        <?php /* -- สาขา -- */ ?>
                        <div class="checkin-place">
                            <i class="fa-solid fa-location-dot text-danger me-1"></i>
                            <?= htmlspecialchars($row['place_name']) ?>
                        </div>

                        <?php /* -- Priority / Category badges -- */ ?>
                        <div class="mb-2">
                            <?= priorityBadge($row['priority'] ?? 'normal') ?>
                            <?php if (!empty($row['category'])): ?>
                                <?= categoryBadge($row['category']) ?>
                            <?php endif; ?>
                        </div>

                        <?php /* -- เวลาเช็คอิน -- */ ?>
                        <div class="checkin-time">
                            <span class="ct-clock">
                                <i class="fa-solid fa-clock me-1"></i><?= date('H:i', strtotime($row['start_time'])) ?> น.
                            </span>
                            <span class="ct-label">เวลาเช็คอิน</span>
                        </div>

                    </div><!-- /checkin-body -->
                </div><!-- /checkin-card -->
            </div><!-- /col -->

        <?php endforeach; ?>
        </div><!-- /row -->

    <?php endif; ?>

</div><!-- /container -->

<?php /* ===== MODALS ===== */ ?>

<?php /* -- Modal: ดูรูปใหญ่ -- */ ?>
<div class="modal fade" id="photoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="border-radius:16px; overflow:hidden; background:transparent; border:none;">
            <div class="text-end p-2">
                <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal"
                        style="border-radius:50%; width:36px; height:36px;">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div class="modal-body text-center p-0">
                <img id="modalPhoto" src="" alt="" style="max-width:100%; max-height:80vh; border-radius:12px;">
            </div>
        </div>
    </div>
</div>


<?php require_once __DIR__ . '/../layout/footer.php'; ?>
