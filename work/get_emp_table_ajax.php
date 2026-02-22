<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../connect.php';

header('Content-Type: application/json; charset=utf-8');

$today = date('Y-m-d');
$escapedToday = $conn->real_escape_string($today);

// พนักงานที่ทำงานวันนี้ (ไม่รวม H/V/P)
$empResult = $conn->query("
    SELECT ei.*
    FROM employee_info ei
    INNER JOIN employee_schedule es
        ON ei.emp_id = es.emp_id
        AND es.work_date = '$escapedToday'
        AND es.shift_code NOT IN ('H','V','P')
    ORDER BY ei.emp_id
");

$employees = [];
while ($e = $empResult->fetch_assoc()) {
    $employees[$e['emp_id']] = [
        'emp_id'          => $e['emp_id'],
        'full_name'       => $e['full_name'],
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
$qLatest = $conn->query("
    (SELECT emp_id, id AS work_id, place_name, start_time AS sort_time, 'planned' AS wstatus FROM work WHERE status='planned')
    UNION ALL
    (SELECT emp_id, id AS work_id, place_name, start_time AS sort_time, 'active' AS wstatus FROM work WHERE status='active')
    UNION ALL
    (SELECT emp_id, id AS work_id, place_name, end_time AS sort_time, 'done' AS wstatus FROM history)
    ORDER BY sort_time DESC
");
$latestSet = [];
while ($r = $qLatest->fetch_assoc()) {
    if (!isset($latestSet[$r['emp_id']])) $latestSet[$r['emp_id']] = $r;
}

// อุปกรณ์ของงาน active/planned
$devByWork = [];
$qDev = $conn->query("
    SELECT wd.work_id, wd.action, wd.device_type, wd.qty
    FROM work_devices wd
    JOIN work w ON wd.work_id = w.id
    WHERE w.status IN ('active','planned')
");
if ($qDev) {
    while ($d = $qDev->fetch_assoc()) {
        $devByWork[$d['work_id']][] = $d;
    }
}

// งานคงเหลือ (planned + active ทั้งหมด ไม่จำกัดวัน) ต่อพนักงาน
$qRemain = $conn->query("
    SELECT w.id, w.emp_id, w.place_name, w.status, w.priority, w.category
    FROM work w
    WHERE w.status IN ('planned','active')
    ORDER BY FIELD(w.status,'active','planned'), FIELD(w.priority,'critical','high','normal','low')
");
while ($tw = $qRemain->fetch_assoc()) {
    $eid = $tw['emp_id'];
    if (isset($employees[$eid])) {
        $employees[$eid]['today_jobs'][] = $tw;
        if ($tw['status'] === 'planned') $employees[$eid]['counts']['planned']++;
        if ($tw['status'] === 'active')  $employees[$eid]['counts']['active']++;
    }
}

// งานเสร็จวันนี้ ต่อพนักงาน
$qDone = $conn->query("
    SELECT h.emp_id, h.id, h.place_name, h.priority, h.category
    FROM history h
    WHERE DATE(h.end_time) = '$escapedToday'
    ORDER BY h.end_time DESC
");
while ($td = $qDone->fetch_assoc()) {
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
