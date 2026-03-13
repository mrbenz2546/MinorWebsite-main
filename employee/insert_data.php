<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../services/EmployeeService.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    verifyCsrf();

    $service = new EmployeeService();
    $result = $service->createEmployee($_POST);

    $backUrl = $_SERVER['HTTP_REFERER'] ?? 'add_employee.php';

    if ($result['ok']) {
        flashRedirect($result['msg'], 'employee_index.php');
    } else {
        flashRedirect($result['msg'], $backUrl, 'danger');
    }
}
