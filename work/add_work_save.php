<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../connect.php';
require_once __DIR__ . '/../services/WorkService.php';

verifyCsrf();

$service = new WorkService();
$result = $service->createWork($_POST);

if (!$result['ok']) {
    die($result['msg']);
}

header("Location: ../planning.php");
exit;
