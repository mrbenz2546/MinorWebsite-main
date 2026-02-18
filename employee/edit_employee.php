<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../connect.php';

$id = $_GET['id'] ?? '';
if (empty($id)) {
    die('ไม่พบรหัสพนักงาน');
}

$stmt = $conn->prepare("SELECT * FROM employee_info WHERE emp_id = ?");
$stmt->bind_param("s", $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

if (!$row) {
    die('ไม่พบข้อมูลพนักงาน');
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>แก้ไขพนักงาน | IT Support</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="sticky-top">
<?php include __DIR__ . '/../layout/navbar.php'; ?>
</div>

<main class="container py-4 d-flex flex-column align-items-center">
<h4><i class="fas fa-user-edit"></i> แก้ไขข้อมูลพนักงาน</h4>

<div class="card" style="max-width:500px; width:100%;">
    <div class="card-body">
        <?php if ($row['profile_img']): ?>
        <div class="text-center mb-3">
            <img src="../uploads/<?= htmlspecialchars($row['profile_img']) ?>" class="rounded-circle" width="100" height="100" style="object-fit:cover;">
        </div>
        <?php endif; ?>

        <form action="../update_data.php" method="POST" enctype="multipart/form-data">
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
