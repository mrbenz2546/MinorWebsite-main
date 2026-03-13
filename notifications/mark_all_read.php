<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../core/JsonResponse.php';
require_once __DIR__ . '/../repositories/NotificationRepository.php';

if (empty($_SESSION['username'])) {
    JsonResponse::error('Unauthorized', 401);
}
verifyCsrf();

$repo  = new NotificationRepository();
$role  = $_SESSION['role'] ?? '';
$empId = $_SESSION['emp_id'] ?? null;

if (in_array($role, ['admin', 'super_admin'])) {
    $affected = $repo->markAllRead();
} elseif ($empId) {
    $affected = $repo->markAllRead($empId);
} else {
    $affected = 0;
}

JsonResponse::success('', ['affected' => $affected]);
