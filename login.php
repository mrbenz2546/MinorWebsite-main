<?php
session_start();
include 'connect.php';

$mode = $_GET['mode'] ?? 'employee'; // employee หรือ admin
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    $stmt = $conn->prepare("
        SELECT a.username, a.password, a.role, a.emp_id, a.status
        FROM account a
        WHERE a.username = ?
    ");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows === 1) {
        $user = $res->fetch_assoc();

        if ($user['status'] === 'disabled') {
            $error = "บัญชีนี้ถูกระงับการใช้งาน";
        } elseif ($user['password'] !== $password) {
            $error = "ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง";
        } else {
            $_SESSION['username'] = $user['username'];
            $_SESSION['role']     = $user['role'];
            $_SESSION['emp_id']   = $user['emp_id'];

            if ($user['role'] === 'employee') {
                header("Location: employee_index.php");
            } else {
                header("Location: index.php");
            }
            exit;
        }
    } else {
        $error = "ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง";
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
    <style>
        body {
            background: #f0f2f5;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .login-card {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 4px 24px rgba(0,0,0,0.10);
            padding: 40px 36px 32px;
            width: 100%;
            max-width: 420px;
        }
        .login-title {
            text-align: center;
            font-size: 1.6rem;
            font-weight: 700;
            color: #e74c3c;
            margin-bottom: 28px;
        }
        .form-label {
            font-weight: 600;
            color: #333;
        }
        .form-control {
            border-radius: 10px;
            padding: 12px 16px;
            border: 1px solid #ddd;
        }
        .form-control:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59,130,246,0.15);
        }
        .btn-login {
            width: 100%;
            padding: 12px;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 600;
        }
        .btn-employee {
            background: #3b82f6;
            border: none;
            color: #fff;
        }
        .btn-employee:hover {
            background: #2563eb;
            color: #fff;
        }
        .btn-admin-outline {
            border: 2px solid #e74c3c;
            color: #e74c3c;
            background: #fff;
        }
        .btn-admin-outline:hover {
            background: #e74c3c;
            color: #fff;
        }
        .input-group .form-control { border-right: none; }
        .btn-toggle-pw {
            background: #fff;
            border: 1px solid #ddd;
            border-left: none;
            border-radius: 0 10px 10px 0;
            color: #888;
            padding: 0 14px;
        }
        .btn-toggle-pw:hover { color: #333; }
        .divider {
            display: flex;
            align-items: center;
            margin: 20px 0;
            color: #aaa;
            font-size: 0.9rem;
        }
        .divider::before, .divider::after {
            content: '';
            flex: 1;
            border-bottom: 1px solid #ddd;
        }
        .divider span {
            padding: 0 12px;
        }
    </style>
</head>
<body>

<div class="login-card">
    <?php if ($mode === 'admin'): ?>
        <!-- ===== Admin Login ===== -->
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
        <!-- ===== Employee Login ===== -->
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
<script>
function togglePw(inputId, btn) {
    const input = document.getElementById(inputId);
    const icon = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'fas fa-eye';
    } else {
        input.type = 'password';
        icon.className = 'fas fa-eye-slash';
    }
}
</script>
</body>
</html>
