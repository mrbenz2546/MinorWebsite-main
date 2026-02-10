<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireLogin();
require_once __DIR__ . '/../connect.php';

$emp_id = $_SESSION['emp_id'] ?? '';
$message = '';
$emp = null;

if ($emp_id) {
    $stmt = $conn->prepare("SELECT * FROM employee_info WHERE emp_id = ?");
    $stmt->bind_param("s", $emp_id);
    $stmt->execute();
    $emp = $stmt->get_result()->fetch_assoc();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $emp) {
    $full_name    = trim($_POST['full_name'] ?? '');
    $line_id      = trim($_POST['line_id'] ?? '');
    $phone_number = trim($_POST['phone_number'] ?? '');

    $profile_img = $emp['profile_img'];
    if (isset($_FILES['profile_img']) && $_FILES['profile_img']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['profile_img']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png'];
        if (in_array($ext, $allowed)) {
            $filename = $emp_id . '.' . $ext;
            move_uploaded_file($_FILES['profile_img']['tmp_name'], __DIR__ . '/../uploads/' . $filename);
            $profile_img = $filename;
        }
    }

    $stmt = $conn->prepare("UPDATE employee_info SET full_name=?, line_id=?, phone_number=?, profile_img=? WHERE emp_id=?");
    $stmt->bind_param("sssss", $full_name, $line_id, $phone_number, $profile_img, $emp_id);
    $stmt->execute();
    $message = 'บันทึกสำเร็จ';

    // Refresh
    $stmt = $conn->prepare("SELECT * FROM employee_info WHERE emp_id = ?");
    $stmt->bind_param("s", $emp_id);
    $stmt->execute();
    $emp = $stmt->get_result()->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>แก้ไขโปรไฟล์ | IT Support</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="sticky-top">
<?php include __DIR__ . '/../layout/navbar.php'; ?>
</div>

<main class="container py-4">
<h4>แก้ไขโปรไฟล์</h4>

<?php if ($message): ?>
    <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<?php if (!$emp): ?>
    <div class="alert alert-warning">ไม่พบข้อมูลพนักงาน</div>
<?php else: ?>
<div class="card" style="max-width:500px;">
    <div class="card-body">
        <?php if ($emp['profile_img']): ?>
        <div class="text-center mb-3">
            <img src="../uploads/<?= htmlspecialchars($emp['profile_img']) ?>" class="rounded-circle" width="120" height="120" style="object-fit:cover;">
        </div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data">
            <div class="mb-3">
                <label class="form-label">รหัสพนักงาน</label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($emp['emp_id']) ?>" readonly>
            </div>
            <div class="mb-3">
                <label class="form-label">ชื่อ-นามสกุล</label>
                <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($emp['full_name']) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Line ID</label>
                <input type="text" name="line_id" class="form-control" value="<?= htmlspecialchars($emp['line_id'] ?? '') ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">เบอร์โทร</label>
                <input type="text" name="phone_number" class="form-control" value="<?= htmlspecialchars($emp['phone_number'] ?? '') ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">รูปโปรไฟล์</label>
                <input type="file" name="profile_img" class="form-control" accept="image/*">
            </div>
            <button type="submit" class="btn btn-primary">บันทึก</button>
            <a href="../index.php" class="btn btn-secondary">กลับ</a>
        </form>
    </div>
</div>
<?php endif; ?>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
