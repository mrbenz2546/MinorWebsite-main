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
