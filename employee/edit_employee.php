<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../connect.php';
require_once __DIR__ . '/../repositories/EmployeeRepository.php';

$id = $_GET['id'] ?? '';
if (empty($id)) {
    die('ไม่พบรหัสพนักงาน');
}

$empRepo = new EmployeeRepository();
$row = $empRepo->findById($id);

if (!$row) {
    die('ไม่พบข้อมูลพนักงาน');
}

$pageTitle = 'แก้ไขพนักงาน';
$pageCss = [];
$pageJs  = [];
require_once __DIR__ . '/../layout/header.php';
?>

<main class="container py-4 d-flex flex-column align-items-center">
<h4><i class="fas fa-user-edit"></i> แก้ไขข้อมูลพนักงาน</h4>

<div class="card" style="max-width:500px; width:100%;">
    <div class="card-body">
        <?php if ($row['profile_img']): ?>
        <div class="text-center mb-3">
            <img src="../uploads/<?= htmlspecialchars($row['profile_img']) ?>" class="rounded-circle" width="100" height="100" style="object-fit:cover;">
        </div>
        <?php endif; ?>

        <form action="update_data.php" method="POST" enctype="multipart/form-data">
            <?= csrfField() ?>
            <div class="mb-3">
                <label class="form-label">รหัสพนักงาน</label>
                <input type="text" name="emp_id" class="form-control" value="<?= htmlspecialchars($row['emp_id']) ?>" readonly>
            </div>
            <div class="mb-3">
                <label class="form-label">ชื่อ-นามสกุล</label>
                <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($row['full_name']) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Line ID</label>
                <input type="text" name="line_id" class="form-control" value="<?= htmlspecialchars($row['line_id'] ?? '') ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">เบอร์โทร</label>
                <input type="text" name="phone_number" class="form-control" value="<?= htmlspecialchars($row['phone_number'] ?? '') ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">เปลี่ยนรูปโปรไฟล์</label>
                <input type="file" name="profile_img" class="form-control" accept="image/*">
            </div>
            <button type="submit" class="btn btn-primary">บันทึกการแก้ไข</button>
            <a href="employee_index.php" class="btn btn-secondary">ยกเลิก</a>
        </form>
    </div>
</div>
</main>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
