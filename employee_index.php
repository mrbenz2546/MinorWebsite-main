<?php
session_start();
require_once 'auth_guard.php';
requireLogin();
require_once 'connect.php';

$emp_id = $_SESSION['emp_id'] ?? '';
$role   = $_SESSION['role'] ?? '';

// ดึงข้อมูลพนักงาน
$empInfo = null;
if ($emp_id) {
    $stmt = $conn->prepare("SELECT * FROM employee_info WHERE emp_id = ?");
    $stmt->bind_param("s", $emp_id);
    $stmt->execute();
    $empInfo = $stmt->get_result()->fetch_assoc();
}
$empName = $empInfo['full_name'] ?? $_SESSION['username'] ?? '';
$profileImg = $empInfo['profile_img'] ?? '';

// นับงาน
$pending = 0;
$active  = 0;
$done    = 0;

if ($emp_id) {
    $q1 = $conn->prepare("SELECT COUNT(*) AS total FROM work WHERE emp_id = ? AND status = 'planned'");
    $q1->bind_param("s", $emp_id);
    $q1->execute();
    $pending = $q1->get_result()->fetch_assoc()['total'];

    $q2 = $conn->prepare("SELECT COUNT(*) AS total FROM work WHERE emp_id = ? AND status = 'active'");
    $q2->bind_param("s", $emp_id);
    $q2->execute();
    $active = $q2->get_result()->fetch_assoc()['total'];

    $q3 = $conn->prepare("SELECT COUNT(*) AS total FROM history WHERE emp_id = ?");
    $q3->bind_param("s", $emp_id);
    $q3->execute();
    $done = $q3->get_result()->fetch_assoc()['total'];
}

// ดึงงาน active ปัจจุบัน
$activeWork = null;
if ($emp_id && $active > 0) {
    $aq = $conn->prepare("SELECT w.id, w.place_name, w.start_time, w.job_detail FROM work w WHERE w.emp_id = ? AND w.status = 'active' LIMIT 1");
    $aq->bind_param("s", $emp_id);
    $aq->execute();
    $activeWork = $aq->get_result()->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | IT Support</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body { background: #f0f2f5; }
        .hero-section {
            background: linear-gradient(135deg, #1e3a5f, #2c5f8a);
            color: #fff;
            padding: 32px 24px 24px;
            text-align: center;
        }
        .hero-section .avatar {
            width: 72px; height: 72px;
            border-radius: 50%;
            border: 3px solid rgba(255,255,255,0.4);
            object-fit: cover;
            margin-bottom: 12px;
        }
        .hero-section .avatar-placeholder {
            width: 72px; height: 72px;
            border-radius: 50%;
            border: 3px solid rgba(255,255,255,0.4);
            display: inline-flex; align-items: center; justify-content: center;
            background: rgba(255,255,255,0.15);
            margin-bottom: 12px;
        }
        .hero-section h4 { margin: 0; font-weight: 700; }
        .hero-section .emp-code { opacity: 0.7; font-size: 0.9rem; }

        .active-banner {
            background: linear-gradient(135deg, #22c55e, #16a34a);
            color: #fff;
            border-radius: 16px;
            padding: 20px 24px;
            margin: -20px 20px 20px;
            position: relative;
            z-index: 1;
            box-shadow: 0 4px 15px rgba(34,197,94,0.3);
        }
        .active-banner .place { font-size: 1.1rem; font-weight: 700; }
        .active-banner .timer { font-size: 2.2rem; font-weight: 700; font-family: 'Courier New', monospace; }

        .content-area { max-width: 600px; margin: 0 auto; padding: 0 16px 24px; }

        .summary-row { display: flex; gap: 12px; margin-bottom: 20px; }
        .summary-box {
            flex: 1; background: #fff; border-radius: 14px; padding: 18px 14px;
            text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }
        .summary-box .num {
            font-size: 2.2rem; font-weight: 800; line-height: 1;
        }
        .summary-box .label { font-size: 0.78rem; color: #888; margin-top: 4px; font-weight: 600; }

        .stat-card {
            background: #fff;
            border-radius: 14px;
            padding: 18px 20px;
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            text-decoration: none;
            color: inherit;
            transition: transform 0.15s, box-shadow 0.15s;
        }
        .stat-card:hover { transform: translateY(-2px); box-shadow: 0 4px 16px rgba(0,0,0,0.1); color: inherit; }
        .stat-card .icon-box {
            width: 48px; height: 48px;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.2rem; color: #fff; flex-shrink: 0;
        }
        .stat-card .info { flex: 1; }
        .stat-card .info h6 { margin: 0; font-weight: 700; font-size: 0.95rem; color: #333; }
        .stat-card .info .desc { font-size: 0.8rem; color: #999; }
        .stat-card .badge-count {
            font-size: 1.5rem; font-weight: 800; min-width: 40px; text-align: center;
        }

        .quick-links { display: flex; gap: 10px; margin-top: 20px; }
        .quick-link {
            flex: 1; background: #fff; border-radius: 12px; padding: 16px 12px;
            text-align: center; text-decoration: none; color: #555;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            transition: transform 0.15s;
        }
        .quick-link:hover { transform: translateY(-2px); color: #333; }
        .quick-link i { font-size: 1.4rem; display: block; margin-bottom: 6px; }
        .quick-link span { font-size: 0.8rem; font-weight: 600; }
    </style>
</head>
<body>

<!-- Hero Section -->
<div class="hero-section">
    <div class="d-flex justify-content-between align-items-start px-2 mb-3">
        <div class="text-start" style="font-size:0.85rem; opacity:0.8;">
            <i class="fas fa-headset"></i> IT Support
        </div>
        <a href="logout.php" class="text-white text-decoration-none" style="font-size:0.85rem;">
            <i class="fas fa-sign-out-alt"></i> ออกจากระบบ
        </a>
    </div>
    <?php if ($profileImg): ?>
        <img src="uploads/<?= htmlspecialchars($profileImg) ?>" class="avatar" alt="profile">
    <?php else: ?>
        <div class="avatar-placeholder d-inline-flex"><i class="fas fa-user fa-2x text-white"></i></div>
    <?php endif; ?>
    <h4><?= htmlspecialchars($empName) ?></h4>
    <div class="emp-code"><?= htmlspecialchars($emp_id) ?></div>
</div>

<!-- Active Work Banner -->
<?php if ($activeWork): ?>
<div class="content-area" style="padding-top:0;">
    <div class="active-banner">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <div class="place"><i class="fas fa-bolt"></i> <?= htmlspecialchars($activeWork['place_name']) ?></div>
                <div class="small opacity-75">เช็คอิน <?= date('H:i', strtotime($activeWork['start_time'])) ?> น.</div>
            </div>
            <div class="text-end">
                <?php
                    $diff = time() - strtotime($activeWork['start_time']);
                    $h = floor($diff / 3600);
                    $m = floor(($diff % 3600) / 60);
                ?>
                <div class="timer"><?= $h ?>:<?= str_pad($m, 2, '0', STR_PAD_LEFT) ?></div>
                <div class="small opacity-75">ชม. : นาที</div>
            </div>
        </div>
        <div class="mt-2 d-flex gap-2">
            <a href="employee/end_work.php?work_id=<?= $activeWork['id'] ?>" class="btn btn-light btn-sm fw-bold">
                <i class="fas fa-stop-circle text-danger"></i> ปิดงาน
            </a>
            <a href="employee/start_work.php" class="btn btn-outline-light btn-sm">
                <i class="fas fa-eye"></i> ดูรายละเอียด
            </a>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Summary Numbers -->
<div class="content-area" <?= $activeWork ? 'style="padding-top:0;"' : 'style="padding-top:20px;"' ?>>
    <div class="summary-row">
        <div class="summary-box">
            <div class="num" style="color:#f59e0b;"><?= $pending ?></div>
            <div class="label">รอดำเนินการ</div>
        </div>
        <div class="summary-box">
            <div class="num" style="color:#3b82f6;"><?= $active ?></div>
            <div class="label">กำลังทำ</div>
        </div>
        <div class="summary-box">
            <div class="num" style="color:#22c55e;"><?= $done ?></div>
            <div class="label">เสร็จสิ้น</div>
        </div>
    </div>

    <!-- Status Cards -->
    <a href="employee/start_work.php" class="stat-card">
        <div class="icon-box" style="background:#f59e0b;"><i class="fas fa-clock"></i></div>
        <div class="info">
            <h6>งานรอดำเนินการ</h6>
            <div class="desc">กดเพื่อดูรายละเอียดและเริ่มงาน</div>
        </div>
        <div class="badge-count" style="color:#f59e0b;"><?= $pending ?></div>
        <i class="fas fa-chevron-right text-muted"></i>
    </a>
    <a href="employee/start_work.php" class="stat-card">
        <div class="icon-box" style="background:#3b82f6;"><i class="fas fa-tools"></i></div>
        <div class="info">
            <h6>กำลังดำเนินการ</h6>
            <div class="desc">งานที่กำลังทำอยู่ตอนนี้</div>
        </div>
        <div class="badge-count" style="color:#3b82f6;"><?= $active ?></div>
        <i class="fas fa-chevron-right text-muted"></i>
    </a>
    <a href="employee/work_history.php" class="stat-card">
        <div class="icon-box" style="background:#22c55e;"><i class="fas fa-check-circle"></i></div>
        <div class="info">
            <h6>เสร็จสิ้นแล้ว</h6>
            <div class="desc">ดูประวัติงานทั้งหมด</div>
        </div>
        <div class="badge-count" style="color:#22c55e;"><?= $done ?></div>
        <i class="fas fa-chevron-right text-muted"></i>
    </a>

    <!-- Quick Links -->
    <div class="quick-links">
        <a href="employee/start_work.php" class="quick-link">
            <i class="fas fa-briefcase text-primary"></i>
            <span>งานของฉัน</span>
        </a>
        <a href="employee/work_history.php" class="quick-link">
            <i class="fas fa-history text-success"></i>
            <span>ประวัติงาน</span>
        </a>
        <a href="#" class="quick-link" data-bs-toggle="modal" data-bs-target="#profileModal">
            <i class="fas fa-user-edit text-warning"></i>
            <span>โปรไฟล์</span>
        </a>
    </div>
</div>

<!-- Profile Edit Modal -->
<div class="modal fade" id="profileModal" tabindex="-1" aria-labelledby="profileModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:16px;">
            <div class="modal-header" style="background:linear-gradient(135deg,#1e3a5f,#2c5f8a); color:#fff; border-radius:16px 16px 0 0;">
                <h5 class="modal-title" id="profileModalLabel"><i class="fas fa-user-edit"></i> แก้ไขโปรไฟล์</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="employee/save_profile.php" method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <?php if ($profileImg): ?>
                    <div class="text-center mb-3">
                        <img src="uploads/<?= htmlspecialchars($profileImg) ?>" class="rounded-circle" width="100" height="100" style="object-fit:cover; border:3px solid #2c5f8a;">
                    </div>
                    <?php endif; ?>
                    <div class="mb-3">
                        <label class="form-label fw-bold">รหัสพนักงาน</label>
                        <input type="text" class="form-control" value="<?= htmlspecialchars($emp_id) ?>" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">ชื่อ-นามสกุล</label>
                        <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($empInfo['full_name'] ?? '') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Line ID</label>
                        <input type="text" name="line_id" class="form-control" value="<?= htmlspecialchars($empInfo['line_id'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">เบอร์โทร</label>
                        <input type="text" name="phone_number" class="form-control" value="<?= htmlspecialchars($empInfo['phone_number'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">เปลี่ยนรูปโปรไฟล์</label>
                        <input type="file" name="profile_img" class="form-control" accept="image/*">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ปิด</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> บันทึก</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
