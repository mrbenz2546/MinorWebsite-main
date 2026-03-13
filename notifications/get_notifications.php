<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../core/JsonResponse.php';
require_once __DIR__ . '/../repositories/NotificationRepository.php';

header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['username'])) {
    echo json_encode([]);
    exit;
}

$repo  = new NotificationRepository();
$role  = $_SESSION['role'] ?? '';
$empId = $_SESSION['emp_id'] ?? null;

if (in_array($role, ['admin', 'super_admin'])) {
    $notifications = $repo->getForAdmin(50);
} elseif ($empId) {
    $notifications = $repo->getForEmployee($empId, 50);
} else {
    $notifications = [];
}

echo json_encode($notifications, JSON_UNESCAPED_UNICODE);
