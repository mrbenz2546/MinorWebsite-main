<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../connect.php';

// Auto-generate emp_id ถัดไป
$lastEmp = $conn->query("SELECT emp_id FROM employee_info ORDER BY emp_id DESC LIMIT 1")->fetch_assoc();
$nextNum = 1;
if ($lastEmp) {
    preg_match('/(\d+)$/', $lastEmp['emp_id'], $m);
    $nextNum = (int)($m[1] ?? 0) + 1;
}
$suggestedId = 'EMP' . str_pad($nextNum, 3, '0', STR_PAD_LEFT);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>เพิ่มพนักงาน | IT Support</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="sticky-top">
<?php include __DIR__ . '/../layout/navbar.php'; ?>
</div>

<main class="container py-4 d-flex flex-column align-items-center">
<h4><i class="fas fa-user-plus"></i> เพิ่มพนักงาน</h4>

<div class="card" style="max-width:550px; width:100%;">
    <div class="card-body">
        <form action="../insert_data.php" method="POST" enctype="multipart/form-data">

            <!-- ข้อมูลพนักงาน -->
            <h6 class="fw-bold mb-3" style="border-left:4px solid #198754; padding-left:10px;">ข้อมูลพนักงาน</h6>

            <div class="mb-3">
                <label class="form-label fw-bold">รหัสพนักงาน</label>
                <input type="text" name="emp_id" class="form-control" required value="<?= htmlspecialchars($suggestedId) ?>">
                <small class="text-muted">ระบบแนะนำรหัสถัดไปให้อัตโนมัติ</small>
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">ชื่อ-นามสกุล</label>
                <input type="text" name="full_name" class="form-control" required>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-bold">Line ID</label>
                    <input type="text" name="line_id" class="form-control">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-bold">เบอร์โทร</label>
                    <input type="text" name="phone_number" class="form-control">
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">รูปโปรไฟล์</label>
                <input type="file" name="profile_img" class="form-control" accept="image/*">
            </div>

            <hr>

            <!-- ข้อมูลบัญชี -->
            <h6 class="fw-bold mb-3" style="border-left:4px solid #0d6efd; padding-left:10px;">ตั้งค่าบัญชีเข้าสู่ระบบ</h6>

            <div class="mb-3">
                <label class="form-label fw-bold">Username</label>
                <input type="text" name="username" class="form-control" required placeholder="ใช้สำหรับ login">
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">Email</label>
                <input type="email" name="email" class="form-control" required placeholder="email@example.com">
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-bold">รหัสผ่าน</label>
                    <input type="password" name="password" class="form-control" required minlength="4">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-bold">ยืนยันรหัสผ่าน</label>
                    <input type="password" name="confirm_password" class="form-control" required minlength="4">
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">สิทธิ์การใช้งาน (Role)</label>
                <select name="role" class="form-select">
                    <option value="employee" selected>Employee (พนักงาน)</option>
                    <option value="admin">Admin (ผู้ดูแล)</option>
                </select>
            </div>

            <div class="d-flex gap-2 mt-3">
                <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> บันทึกข้อมูล</button>
                <a href="employee_index.php" class="btn btn-secondary">ยกเลิก</a>
            </div>
        </form>
    </div>
</div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
