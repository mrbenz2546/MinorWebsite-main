<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin', 'super_admin']);
require_once __DIR__ . '/../connect.php';

$username = $_SESSION['username'] ?? '';
$message = '';
$msgType = 'success';

// ดึงข้อมูลบัญชี admin
$stmt = $conn->prepare("SELECT * FROM account WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$account = $stmt->get_result()->fetch_assoc();

if (!$account) {
    die('ไม่พบข้อมูลบัญชี');
}

// บันทึกการแก้ไข
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_email = trim($_POST['email'] ?? '');
    $new_username = trim($_POST['username'] ?? '');
    $new_password = trim($_POST['new_password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');

    if (empty($new_username)) {
        $message = 'กรุณากรอก Username';
        $msgType = 'danger';
    } else {
        // เช็ค username ซ้ำ (ยกเว้นตัวเอง)
        $chk = $conn->prepare("SELECT id FROM account WHERE username = ? AND id != ?");
        $chk->bind_param("si", $new_username, $account['id']);
        $chk->execute();
        if ($chk->get_result()->num_rows > 0) {
            $message = 'Username นี้มีผู้ใช้แล้ว';
            $msgType = 'danger';
        } else {
            // อัปเดต username, email
            $stmt = $conn->prepare("UPDATE account SET username=?, email=? WHERE id=?");
            $stmt->bind_param("ssi", $new_username, $new_email, $account['id']);
            $stmt->execute();

            // เปลี่ยนรหัสผ่าน (ถ้ากรอก)
            if (!empty($new_password)) {
                if ($new_password !== $confirm_password) {
                    $message = 'รหัสผ่านใหม่ไม่ตรงกัน';
                    $msgType = 'danger';
                } else {
                    $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("UPDATE account SET password=? WHERE id=?");
                    $stmt->bind_param("si", $hashed, $account['id']);
                    $stmt->execute();
                    $message = 'บันทึกสำเร็จ (เปลี่ยนรหัสผ่านแล้ว)';
                }
            }

            if (empty($message)) {
                $message = 'บันทึกสำเร็จ';
            }

            // อัปเดต session
            $_SESSION['username'] = $new_username;

            // Refresh ข้อมูล
            $stmt = $conn->prepare("SELECT * FROM account WHERE id = ?");
            $stmt->bind_param("i", $account['id']);
            $stmt->execute();
            $account = $stmt->get_result()->fetch_assoc();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>โปรไฟล์ Admin | IT Support</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="sticky-top">
<?php include __DIR__ . '/../layout/navbar.php'; ?>
</div>

<main class="container py-4 d-flex flex-column align-items-center">
<h4><i class="fas fa-user-shield"></i> โปรไฟล์ Admin</h4>

<?php if ($message): ?>
    <div class="alert alert-<?= $msgType ?>" style="max-width:500px; width:100%;"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<div class="card" style="max-width:500px; width:100%;">
    <div class="card-body">
        <div class="text-center mb-3">
            <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-dark text-white" style="width:100px; height:100px; font-size:2.5rem;">
                <i class="fas fa-user-shield"></i>
            </div>
            <div class="mt-2">
                <span class="badge bg-danger fs-6"><?= htmlspecialchars($account['role']) ?></span>
            </div>
        </div>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label fw-bold">Username</label>
                <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($account['username']) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">Email</label>
                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($account['email'] ?? '') ?>">
            </div>
            <hr>
            <p class="text-muted small">เปลี่ยนรหัสผ่าน (เว้นว่างถ้าไม่ต้องการเปลี่ยน)</p>
            <div class="mb-3">
                <label class="form-label fw-bold">รหัสผ่านใหม่</label>
                <input type="password" name="new_password" class="form-control" autocomplete="new-password">
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">ยืนยันรหัสผ่านใหม่</label>
                <input type="password" name="confirm_password" class="form-control" autocomplete="new-password">
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> บันทึก</button>
            <a href="../index.php" class="btn btn-secondary">กลับ</a>
        </form>
    </div>
</div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
