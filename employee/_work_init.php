<?php
// shared init for start_work / active_work / my_work
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin','employee']);
require_once __DIR__ . '/../connect.php';
require_once __DIR__ . '/../repositories/EmployeeRepository.php';
require_once __DIR__ . '/../repositories/WorkRepository.php';
require_once __DIR__ . '/../repositories/MapRepository.php';

$sessionRole = $_SESSION['role'] ?? '';
if (in_array($sessionRole, ['admin', 'super_admin']) && !empty($_GET['view_emp'])) {
    $emp_id = trim($_GET['view_emp']);
} else {
    $emp_id = $_SESSION['emp_id'] ?? '';
}
if (empty($emp_id)) die('ไม่พบรหัสพนักงาน');

$empRepo  = new EmployeeRepository();
$workRepo = new WorkRepository();
$mapRepo  = new MapRepository();
$empName  = $empRepo->getFullName($emp_id);

function enrichWorkRows(array $rows, WorkRepository $wr, MapRepository $mr): array {
    $out = [];
    foreach ($rows as $r) {
        $r['devices'] = $wr->getDevicesByWorkId($r['work_id']);
        if ($r['map_id']) {
            $m = $mr->getContact((int)$r['map_id']);
            $r['map_link']       = $m['link'];
            $r['contact_name']   = $m['name'];
            $r['contact_phone']  = $m['phone'];
            $r['store_equipment'] = $mr->getActiveEquipment((int)$r['map_id']);
        } else {
            $r['map_link'] = $r['contact_name'] = $r['contact_phone'] = '';
            $r['store_equipment'] = [];
        }
        $out[] = $r;
    }
    return $out;
}
