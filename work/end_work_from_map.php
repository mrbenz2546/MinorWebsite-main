<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../connect.php';
require_once __DIR__ . '/../services/WorkService.php';

verifyCsrf();
$work_id = (int)($_POST['work_id'] ?? 0);
if ($work_id <= 0) {
    die('ไม่พบรหัสงาน');
}

$service = new WorkService();
$result = $service->endWork($work_id);

if (!$result['ok']) {
    die($result['msg']);
}

header("Location: ../map/map_overview.php");
exit;
