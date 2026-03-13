<?php
// ===============================
// Shared Header — ใช้ร่วมทุกหน้า
// ===============================
// ตัวแปรที่หน้าต่างๆ กำหนดก่อน include:
//   $pageTitle  (string)  — ชื่อหน้า
//   $pageCss    (array)   — CSS ไฟล์เพิ่มเติม เช่น ['dashboard.css']
//   $pageData   (array)   — data attributes สำหรับ <main> เช่น ['view' => 'today']

if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../auth_guard.php';
require_once __DIR__ . '/../connect.php';

$pageTitle = $pageTitle ?? 'IT Support';
$pageCss   = $pageCss ?? [];
$pageData  = $pageData ?? [];
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($pageTitle) ?> | IT Support</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <?php foreach ($pageCss as $css): ?>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/<?= htmlspecialchars($css) ?>">
    <?php endforeach; ?>
    <meta name="csrf-token" content="<?= csrfToken() ?>">
    <?php if (!empty($extraHead)) echo $extraHead; ?>
</head>
<body>

<div class="sticky-top">
<?php include __DIR__ . '/navbar.php'; ?>
</div>

<div class="container mt-2">
<?= getFlash() ?>
</div>
