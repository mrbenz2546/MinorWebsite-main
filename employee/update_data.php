<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../services/EmployeeService.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    verifyCsrf();

    $empId = $_POST['emp_id'] ?? '';
    $service = new EmployeeService();
    $result = $service->updateEmployee($empId, $_POST);

    if ($result['ok']) {
        flashRedirect($result['msg'], 'employee_index.php');
    } else {
        flashRedirect($result['msg'], $_SERVER['HTTP_REFERER'] ?? '../index.php', 'danger');
    }
}
