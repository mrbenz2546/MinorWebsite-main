<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config.php';

// Session timeout: 8 ชั่วโมง
define('SESSION_TIMEOUT', 8 * 3600);

function requireLogin() {
    if (!isset($_SESSION['username'])) {
        header("Location: " . BASE_URL . "/login.php");
        exit;
    }

    // ตรวจ session timeout
    $lastActive = $_SESSION['last_active'] ?? 0;
    if (time() - $lastActive > SESSION_TIMEOUT) {
        session_unset();
        session_destroy();
        header("Location: " . BASE_URL . "/login.php?expired=1");
        exit;
    }
    $_SESSION['last_active'] = time();
}

function requireRole($roles) {
    requireLogin();

    if (!is_array($roles)) {
        $roles = [$roles];
    }

    if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], $roles)) {
        // ถ้าเป็น employee พยายามเข้าหน้า admin → redirect กลับหน้าพนักงาน
        if (($_SESSION['role'] ?? '') === 'employee') {
            header("Location: " . BASE_URL . "/employee_index.php");
            exit;
        }
        echo "<h1 style='text-align:center;color:red;margin-top:100px;'>Access Denied</h1>";
        exit;
    }
}
