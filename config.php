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

// ========== Helper: Equipment Status Badge ==========
function equipmentStatusBadge($s) {
    return match($s) {
        'active'      => '<span class="badge bg-success">ใช้งาน</span>',
        'inactive'    => '<span class="badge bg-secondary">ไม่ใช้</span>',
        'maintenance' => '<span class="badge bg-warning text-dark">ซ่อมบำรุง</span>',
        default       => '<span class="badge bg-light text-dark">-</span>',
    };
}
