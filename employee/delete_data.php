<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../services/EmployeeService.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['id'])) {
    verifyCsrf();

    $service = new EmployeeService();
    $result = $service->deleteEmployee($_POST['id']);

    if ($result['ok']) {
        flashRedirect($result['msg'], 'employee_index.php');
    } else {
        flashRedirect($result['msg'], 'employee_index.php', 'danger');
    }
}
