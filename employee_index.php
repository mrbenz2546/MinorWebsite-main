<?php
session_start();
require_once 'auth_guard.php';
requireLogin();
require_once 'connect.php';
require_once __DIR__ . '/repositories/EmployeeRepository.php';
require_once __DIR__ . '/repositories/WorkRepository.php';
require_once __DIR__ . '/repositories/HistoryRepository.php';

$emp_id = $_SESSION['emp_id'] ?? '';
$role   = $_SESSION['role'] ?? '';

$empRepo  = new EmployeeRepository();
$workRepo = new WorkRepository();
$histRepo = new HistoryRepository();

// ดึงข้อมูลพนักงาน
$empInfo = $emp_id ? $empRepo->findById($emp_id) : null;
$empName = $empInfo['full_name'] ?? $_SESSION['username'] ?? '';
$profileImg = $empInfo['profile_img'] ?? '';

// นับงาน
$pending = $emp_id ? $workRepo->countByStatusAndEmployee($emp_id, 'planned') : 0;
$active  = $emp_id ? $workRepo->countByStatusAndEmployee($emp_id, 'active') : 0;
$done    = $emp_id ? $histRepo->countByEmployee($emp_id) : 0;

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
    <link rel="stylesheet" href="assets/css/employee-index.css">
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

<!-- Summary Numbers -->
<div class="content-area" style="padding-top:20px;">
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
    <a href="employee/active_work.php" class="stat-card">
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
        <a href="employee/my_work.php" class="quick-link">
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
                <?= csrfField() ?>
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
