<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireLogin();
require_once __DIR__ . '/../connect.php';
require_once __DIR__ . '/../repositories/EmployeeRepository.php';

$emp_id = $_SESSION['emp_id'] ?? '';
$message = '';
$emp = null;

$empRepo = new EmployeeRepository();

if ($emp_id) {
    $emp = $empRepo->findById($emp_id);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $emp) {
    verifyCsrf();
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

    $empRepo->update($emp_id, [
        'full_name'    => $full_name,
        'line_id'      => $line_id,
        'phone_number' => $phone_number,
        'profile_img'  => $profile_img,
    ]);
    $message = 'บันทึกสำเร็จ';

    // Refresh
    $emp = $empRepo->findById($emp_id);
}

$pageTitle = 'แก้ไขโปรไฟล์';
$pageCss = [];
$pageJs  = [];
require_once __DIR__ . '/../layout/header.php';
?>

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
            <?= csrfField() ?>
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

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
