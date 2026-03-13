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

if ($repo->deleteEquipment($id)) {
    JsonResponse::success();
} else {
    JsonResponse::error('ไม่พบข้อมูลที่ต้องการลบ');
}
