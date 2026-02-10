<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../connect.php';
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

<main class="container py-4">
<h4><i class="fas fa-user-plus"></i> เพิ่มพนักงาน</h4>

<div class="card" style="max-width:500px;">
    <div class="card-body">
        <form action="../insert_data.php" method="POST" enctype="multipart/form-data">
            <div class="mb-3">
                <label class="form-label">รหัสพนักงาน</label>
                <input type="text" name="emp_id" class="form-control" required placeholder="เช่น EMP004">
            </div>
            <div class="mb-3">
                <label class="form-label">ชื่อ-นามสกุล</label>
                <input type="text" name="full_name" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Line ID</label>
                <input type="text" name="line_id" class="form-control">
            </div>
            <div class="mb-3">
                <label class="form-label">เบอร์โทร</label>
                <input type="text" name="phone_number" class="form-control">
            </div>
            <div class="mb-3">
                <label class="form-label">วันที่บันทึก</label>
                <input type="date" name="record_date" class="form-control" value="<?= date('Y-m-d') ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">รูปโปรไฟล์</label>
                <input type="file" name="profile_img" class="form-control" accept="image/*">
            </div>
            <button type="submit" class="btn btn-success">บันทึกข้อมูล</button>
            <a href="employee_index.php" class="btn btn-secondary">ยกเลิก</a>
        </form>
    </div>
</div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
