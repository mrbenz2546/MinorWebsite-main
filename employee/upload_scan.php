<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin','employee']);
require_once __DIR__ . '/../connect.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emp_id = $_POST['emp_id'] ?? '';

    if (isset($_FILES['scan_file']) && $_FILES['scan_file']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../uploads/';
        $ext = pathinfo($_FILES['scan_file']['name'], PATHINFO_EXTENSION);
        $allowed = ['jpg','jpeg','png','pdf'];

        if (!in_array(strtolower($ext), $allowed)) {
            $message = 'อนุญาตเฉพาะไฟล์ jpg, png, pdf เท่านั้น';
        } else {
            $filename = $emp_id . '_scan_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['scan_file']['tmp_name'], $uploadDir . $filename)) {
                $message = 'อัปโหลดสำเร็จ: ' . $filename;
            } else {
                $message = 'เกิดข้อผิดพลาดในการอัปโหลด';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>อัปโหลดเอกสาร</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="sticky-top">
<?php include __DIR__ . '/../layout/navbar.php'; ?>
</div>

<main class="container py-4">
<h4>อัปโหลดเอกสาร / สแกน</h4>

<?php if ($message): ?>
    <div class="alert alert-info"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form method="post" enctype="multipart/form-data">
            <div class="mb-3">
                <label class="form-label">รหัสพนักงาน</label>
                <input type="text" name="emp_id" class="form-control" value="<?= htmlspecialchars($_SESSION['emp_id'] ?? '') ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">เลือกไฟล์</label>
                <input type="file" name="scan_file" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required>
            </div>
            <button type="submit" class="btn btn-primary">อัปโหลด</button>
        </form>
    </div>
</div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
