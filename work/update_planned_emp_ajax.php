<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin', 'super_admin']);
require_once __DIR__ . '/../core/JsonResponse.php';
require_once __DIR__ . '/../repositories/WorkRepository.php';
require_once __DIR__ . '/../repositories/EmployeeRepository.php';

JsonResponse::requirePost();

$work_id = (int)($_POST['work_id'] ?? 0);
$emp_id  = $_POST['emp_id'] ?? '';

if ($work_id <= 0 || $emp_id === '') {
    JsonResponse::error('ข้อมูลไม่ครบ');
}

$workRepo = new WorkRepository();
$empRepo  = new EmployeeRepository();

$row = $workRepo->findById($work_id);
if (!$row) {
    JsonResponse::error('ไม่พบงานนี้');
}
if (!in_array($row['status'], ['planned', 'active'])) {
    JsonResponse::error('เปลี่ยนได้เฉพาะงาน planned หรือ active เท่านั้น');
}

$oldEmpId = $row['emp_id'];
$status   = $row['status'];

if (!$workRepo->updateEmployee($work_id, $emp_id)) {
    JsonResponse::error('ไม่สามารถอัปเดตได้');
}

// ถ้าเป็นงาน active → สลับสถานะพนักงาน
if ($status === 'active') {
    // พนักงานเก่า → ว่าง (ถ้าไม่มีงาน active อื่น)
    $oldActiveCount = $workRepo->countByStatusAndEmployee($oldEmpId ?? '', 'active');
    if ($oldActiveCount == 0) {
        $empRepo->setFree($oldEmpId);
    }
    // พนักงานใหม่ → ไม่ว่าง
    $empRepo->setWorking($emp_id);
}

$newName = $empRepo->getFullName($emp_id);

JsonResponse::success('', [
    'ok'        => true,
    'emp_id'    => $emp_id,
    'full_name' => $newName,
]);
