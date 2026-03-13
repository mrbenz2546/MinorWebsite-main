<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../core/JsonResponse.php';
require_once __DIR__ . '/../repositories/NotificationRepository.php';

if (empty($_SESSION['username'])) {
    JsonResponse::error('Unauthorized', 401);
}
verifyCsrf();

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    JsonResponse::error('ID ไม่ถูกต้อง');
}

$repo = new NotificationRepository();
$repo->softDelete($id);

JsonResponse::success();
