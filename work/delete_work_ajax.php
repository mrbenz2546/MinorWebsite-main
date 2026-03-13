<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../core/JsonResponse.php';
require_once __DIR__ . '/../services/WorkService.php';

JsonResponse::requirePost();

$work_id = (int)($_POST['work_id'] ?? 0);
if ($work_id <= 0) {
    JsonResponse::error('ไม่พบรหัสงาน');
}

$service = new WorkService();
$result = $service->deleteWork($work_id);

if ($result['ok']) {
    JsonResponse::success($result['msg'], $result);
} else {
    JsonResponse::error($result['msg']);
}
