<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin', 'super_admin']);
require_once __DIR__ . '/../connect.php';
require_once __DIR__ . '/../repositories/EmployeeRepository.php';

$empRepo = new EmployeeRepository();
$username = $_SESSION['username'] ?? '';
$message = '';
$msgType = 'success';

// ดึงข้อมูลบัญชี admin
$account = $empRepo->findAccountByUsername($username);

if (!$account) {
    die('ไม่พบข้อมูลบัญชี');
}

// บันทึกการแก้ไข
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $new_email = trim($_POST['email'] ?? '');
    $new_username = trim($_POST['username'] ?? '');
    $new_password = trim($_POST['new_password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');

    if (empty($new_username)) {
        $message = 'กรุณากรอก Username';
        $msgType = 'danger';
    } else {
        // เช็ค username ซ้ำ (ยกเว้นตัวเอง)
        if ($empRepo->usernameExistsExcept($new_username, $account['id'])) {
            $message = 'Username นี้มีผู้ใช้แล้ว';
            $msgType = 'danger';
        } else {
            // อัปเดต username, email
            $empRepo->updateAccount($account['id'], [
                'username' => $new_username,
                'email'    => $new_email,
            ]);

            // เปลี่ยนรหัสผ่าน (ถ้ากรอก)
            if (!empty($new_password)) {
                if ($new_password !== $confirm_password) {
                    $message = 'รหัสผ่านใหม่ไม่ตรงกัน';
                    $msgType = 'danger';
                } else {
                    $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                    $empRepo->updateAccountPassword($account['id'], $hashed);
                    $message = 'บันทึกสำเร็จ (เปลี่ยนรหัสผ่านแล้ว)';
                }
            }

            if (empty($message)) {
                $message = 'บันทึกสำเร็จ';
            }

            // อัปเดต session
            $_SESSION['username'] = $new_username;

            // Refresh ข้อมูล
            $account = $empRepo->findAccountByUsername($new_username);
        }
    }
}

$pageTitle = 'โปรไฟล์ Admin';
$pageCss = [];
$pageJs  = [];
require_once __DIR__ . '/../layout/header.php';
?>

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
            <?= csrfField() ?>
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

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
