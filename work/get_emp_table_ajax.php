<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../connect.php';
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../repositories/EmployeeRepository.php';
require_once __DIR__ . '/../repositories/WorkRepository.php';
require_once __DIR__ . '/../repositories/HistoryRepository.php';

header('Content-Type: application/json; charset=utf-8');

$db = Database::getInstance();
$empRepo  = new EmployeeRepository();
$workRepo = new WorkRepository();
$histRepo = new HistoryRepository();

$today = date('Y-m-d');

// พนักงานที่ทำงานวันนี้ (ไม่รวม H/V/P)
$empList = $empRepo->findByWorkDate($today);

$employees = [];
foreach ($empList as $e) {
    $employees[$e['emp_id']] = [
        'emp_id'          => $e['emp_id'],
        'full_name'       => $e['full_name'],
        'shift_code'      => $e['shift_code'] ?? '',
        'activity_status' => $e['activity_status'] ?? 'ทำงาน',
        'latest'          => null,
        'today_jobs'      => [],
        'today_done'      => [],
        'counts'          => ['planned' => 0, 'active' => 0, 'done' => 0]
    ];
}

if (empty($employees)) {
    echo json_encode(['ok' => true, 'employees' => []]);
    exit;
}

// งานล่าสุดต่อพนักงาน
$latestRows = $db->fetchAll("
    (SELECT emp_id, id AS work_id, place_name, start_time AS sort_time, 'planned' AS wstatus FROM work WHERE status='planned')
    UNION ALL
    (SELECT emp_id, id AS work_id, place_name, start_time AS sort_time, 'active' AS wstatus FROM work WHERE status='active')
    UNION ALL
    (SELECT emp_id, id AS work_id, place_name, end_time AS sort_time, 'done' AS wstatus FROM history)
    ORDER BY sort_time DESC
");
$latestSet = [];
foreach ($latestRows as $r) {
    if (!isset($latestSet[$r['emp_id']])) $latestSet[$r['emp_id']] = $r;
}

// อุปกรณ์ของงาน active/planned
$activeDevices = $workRepo->getActiveDevices();
$devByWork = [];
foreach ($activeDevices as $d) {
    $devByWork[$d['work_id']][] = $d;
}

// งานคงเหลือ (planned + active ทั้งหมด) ต่อพนักงาน
$remainingJobs = $workRepo->getRemainingByEmployee();
foreach ($remainingJobs as $tw) {
    $eid = $tw['emp_id'];
    if (isset($employees[$eid])) {
        $employees[$eid]['today_jobs'][] = $tw;
        if ($tw['status'] === 'planned') $employees[$eid]['counts']['planned']++;
        if ($tw['status'] === 'active')  $employees[$eid]['counts']['active']++;
    }
}

// งานเสร็จวันนี้ ต่อพนักงาน
$doneToday = $histRepo->getCompletedTodayByEmployee($today);
foreach ($doneToday as $td) {
    $eid = $td['emp_id'];
    if (isset($employees[$eid])) {
        $employees[$eid]['today_done'][] = $td;
        $employees[$eid]['counts']['done']++;
    }
}

// แนบข้อมูลงานล่าสุด + อุปกรณ์
foreach ($employees as &$emp) {
    $eid = $emp['emp_id'];
    if (isset($latestSet[$eid])) {
        $lw = $latestSet[$eid];
        $lw['devices'] = $devByWork[(int)$lw['work_id']] ?? [];
        $emp['latest'] = $lw;
    }
}
unset($emp);

echo json_encode(['ok' => true, 'employees' => array_values($employees)]);
