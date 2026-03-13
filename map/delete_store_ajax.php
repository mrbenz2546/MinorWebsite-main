<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin', 'super_admin']);
require_once __DIR__ . '/../core/JsonResponse.php';
require_once __DIR__ . '/../repositories/MapRepository.php';

JsonResponse::requirePost();

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    JsonResponse::error('ID ไม่ถูกต้อง');
}

$repo = new MapRepository();

if ($repo->hasLinkedWork($id)) {
    JsonResponse::error('ไม่สามารถลบได้ เพราะมีงานที่ผูกกับสถานที่นี้อยู่');
}

$repo->delete($id);
JsonResponse::success();
