<?php
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/services/EmployeeService.php';

$mode = $_GET['mode'] ?? 'employee';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    $service = new EmployeeService();
    $result = $service->authenticate($username, $password);

    if ($result['ok']) {
        $user = $result['account'];
        $_SESSION['username']    = $user['username'];
        $_SESSION['role']        = $user['role'];
        $_SESSION['emp_id']      = $user['emp_id'];
        $_SESSION['last_active'] = time();

        if ($user['role'] === 'employee') {
            header("Location: employee_index.php");
        } else {
            header("Location: index.php");
        }
        exit;
    } else {
        $error = $result['msg'];
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ | IT Support</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/login.css">
</head>
<body>

<div class="login-card">
    <?php if ($mode === 'admin'): ?>
        <div class="login-title">Admin Login</div>

        <?php if ($error): ?>
            <div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="post" action="login.php?mode=admin">
            <div class="mb-3">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" required autofocus>
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <div class="input-group">
                    <input type="password" name="password" id="pw-admin" class="form-control" required>
                    <button type="button" class="btn-toggle-pw" onclick="togglePw('pw-admin', this)"><i class="fas fa-eye-slash"></i></button>
                </div>
            </div>
            <button type="submit" class="btn btn-login btn-employee">เข้าสู่ระบบ</button>
        </form>

        <div class="divider"><span>หรือ</span></div>
        <a href="login.php" class="btn btn-login btn-admin-outline">กลับหน้า Login พนักงาน</a>

    <?php else: ?>
        <div class="login-title">เข้าสู่ระบบ</div>

        <?php if ($error): ?>
            <div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="post" action="login.php">
            <div class="mb-3">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" required autofocus>
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <div class="input-group">
                    <input type="password" name="password" id="pw-emp" class="form-control" required>
                    <button type="button" class="btn-toggle-pw" onclick="togglePw('pw-emp', this)"><i class="fas fa-eye-slash"></i></button>
                </div>
            </div>
            <button type="submit" class="btn btn-login btn-employee">ยืนยัน</button>
        </form>

        <div class="divider"><span>หรือ</span></div>
        <a href="login.php?mode=admin" class="btn btn-login btn-admin-outline">Admin Login</a>

    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/login.js"></script>
</body>
</html>
