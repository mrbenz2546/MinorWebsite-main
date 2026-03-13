<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../core/JsonResponse.php';
require_once __DIR__ . '/../services/WorkService.php';

JsonResponse::requirePost();

$service = new WorkService();
$result = $service->createWork($_POST);

if ($result['ok']) {
    JsonResponse::success($result['msg'], $result);
} else {
    JsonResponse::error($result['msg']);
}
