<?php
// Auto-detect base URL using SCRIPT_NAME (symlink-safe)
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);
$configDir  = realpath(__DIR__);
$scriptDir  = realpath(dirname($_SERVER['SCRIPT_FILENAME']));

// คำนวณว่า script อยู่ลึกกี่ระดับจาก project root
$rel   = str_replace('\\', '/', substr($scriptDir, strlen($configDir)));
$depth = $rel ? substr_count($rel, '/') : 0;

// ย้อนขึ้นจาก SCRIPT_NAME ตามจำนวนระดับ เพื่อหา base URL
$base = dirname($scriptName);
for ($i = 0; $i < $depth; $i++) {
    $base = dirname($base);
}
$base = rtrim(str_replace('\\', '/', $base), '/');

define('BASE_URL', $base ?: '');

// ========== Constants: Status Values ==========
// Work Status (สถานะงาน)
define('WORK_STATUS_FREE',    'ว่าง');
define('WORK_STATUS_BUSY',    'ไม่ว่าง');

// Activity Status (สถานะกิจกรรม)
define('ACTIVITY_WORK',    'ทำงาน');
define('ACTIVITY_OFF',     'หยุด');
define('ACTIVITY_LEAVE',   'ลา');
define('ACTIVITY_OT',      'OT');

// Account Status
define('ACCOUNT_ACTIVE',   'active');
define('ACCOUNT_INACTIVE', 'inactive');

// Roles
define('ROLE_EMPLOYEE',    'employee');
define('ROLE_ADMIN',       'admin');
define('ROLE_SUPER_ADMIN', 'super_admin');

// Equipment Status
define('EQUIP_ACTIVE',      'active');
define('EQUIP_INACTIVE',    'inactive');
define('EQUIP_MAINTENANCE', 'maintenance');

// Priority
define('PRIORITY_CRITICAL', 'critical');
define('PRIORITY_HIGH',     'high');
define('PRIORITY_NORMAL',   'normal');
define('PRIORITY_LOW',      'low');

// ========== Helper: Priority & Category Badges ==========
function priorityBadge($p) {
    return match($p) {
        'critical' => '<span class="badge bg-danger">ด่วนมาก</span>',
        'high'     => '<span class="badge bg-warning text-dark">ด่วน</span>',
        'low'      => '<span class="badge bg-secondary">ต่ำ</span>',
        default    => '<span class="badge bg-primary">ปกติ</span>',
    };
}
function categoryBadge($c) {
    if (!$c) return '<span class="text-muted">-</span>';
    return '<span class="badge bg-dark">' . htmlspecialchars($c) . '</span>';
}

// ========== Helper: Contact Display ==========
function contactDisplay($name, $phone) {
    if (!$name && !$phone) return '<span class="text-muted">-</span>';
    $html = '';
    if ($name) $html .= '<i class="fas fa-user-tie me-1"></i>' . htmlspecialchars($name);
    if ($name && $phone) $html .= ' &middot; ';
    if ($phone) $html .= '<a href="tel:' . htmlspecialchars($phone) . '" class="text-decoration-none"><i class="fas fa-phone me-1"></i>' . htmlspecialchars($phone) . '</a>';
    return $html;
}

// ========== Helper: Flash Message (Session-based redirect) ==========
function flashRedirect($msg, $url, $type = 'success') {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $_SESSION['flash_msg']  = $msg;
    $_SESSION['flash_type'] = $type;
    header("Location: $url");
    exit;
}

function getFlash() {
    if (empty($_SESSION['flash_msg'])) return '';
    $msg  = htmlspecialchars($_SESSION['flash_msg']);
    $type = $_SESSION['flash_type'] ?? 'success';
    unset($_SESSION['flash_msg'], $_SESSION['flash_type']);
    return "<div class=\"alert alert-{$type} alert-dismissible fade show\" role=\"alert\">{$msg}<button type=\"button\" class=\"btn-close\" data-bs-dismiss=\"alert\"></button></div>";
}

// ========== Helper: Upload Profile Image ==========
function uploadProfileImage($fileInput, $empId, $uploadDir = null) {
    if ($uploadDir === null) $uploadDir = __DIR__ . '/uploads/';
    if (!isset($_FILES[$fileInput]) || $_FILES[$fileInput]['error'] !== UPLOAD_ERR_OK) return null;

    // ตรวจ MIME จริงจาก content (ป้องกัน extension spoofing)
    $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
    $mimeExtMap   = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($_FILES[$fileInput]['tmp_name']);
    if (!in_array($mime, $allowedMimes, true)) return null;

    // ตรวจขนาดไฟล์ ไม่เกิน 5MB
    if ($_FILES[$fileInput]['size'] > 5 * 1024 * 1024) return null;

    $ext      = $mimeExtMap[$mime];
    $filename = $empId . '.' . $ext;
    move_uploaded_file($_FILES[$fileInput]['tmp_name'], $uploadDir . $filename);
    return $filename;
}

// ========== Helper: CSRF Token ==========
function csrfToken() {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField() {
    return '<input type="hidden" name="csrf_token" value="' . csrfToken() . '">';
}

function verifyCsrf() {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        $ref = $_SERVER['HTTP_REFERER'] ?? (defined('BASE_URL') ? BASE_URL . '/index.php' : '/index.php');
        header('Location: ' . $ref . (strpos($ref, '?') !== false ? '&' : '?') . 'err=session_expired');
        exit;
    }
}

// ========== Helper: Shift Badge ==========
function shiftBadge(string $code): string {
    $code = strtoupper(trim($code));
    if (in_array($code, ['M1','M2','M3','M4','M5'])) {
        return "<span class='badge bg-success'>{$code}</span>";
    }
    return match($code) {
        'OT1'   => "<span class='badge bg-warning text-dark'>{$code}</span>",
        'H'     => "<span class='badge bg-danger'>หยุด</span>",
        'V'     => "<span class='badge bg-warning text-dark'>พักร้อน</span>",
        'P'     => "<span class='badge bg-secondary'>P</span>",
        default => "<span class='badge bg-secondary'>{$code}</span>",
    };
}

// ========== Helper: Equipment Status Badge ==========
function equipmentStatusBadge($s) {
    return match($s) {
        'active'      => '<span class="badge bg-success">ใช้งาน</span>',
        'inactive'    => '<span class="badge bg-secondary">ไม่ใช้</span>',
        'maintenance' => '<span class="badge bg-warning text-dark">ซ่อมบำรุง</span>',
        default       => '<span class="badge bg-light text-dark">-</span>',
    };
}
