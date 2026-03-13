<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../connect.php';
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../repositories/WorkRepository.php';
require_once __DIR__ . '/../repositories/HistoryRepository.php';
require_once __DIR__ . '/../repositories/MapRepository.php';

header('Content-Type: application/json; charset=utf-8');

$db = Database::getInstance();
$workRepo = new WorkRepository();
$histRepo = new HistoryRepository();
$mapRepo  = new MapRepository();

$view = $_GET['view'] ?? 'today';
$date = $_GET['date'] ?? date('Y-m-d');
$search = $_GET['search'] ?? '';
$filterPriority = $_GET['priority'] ?? '';
$filterStatus = $_GET['status'] ?? '';
$filterEmpId = $_GET['emp_id'] ?? '';

// Summary counts
$summary = $workRepo->getSummary();
$completedToday = $histRepo->countToday();

// Contact lookup
$contactByMapId = $mapRepo->getAllContacts();

if ($view === 'today') {
    $where = "DATE(w.start_time) = ?";
    $params = [$date];
    $types = "s";

    if ($search !== '') {
        $where .= " AND (w.place_name LIKE ? OR ei.full_name LIKE ? OR w.job_detail LIKE ?)";
        $searchLike = "%$search%";
        $params[] = $searchLike;
        $params[] = $searchLike;
        $params[] = $searchLike;
        $types .= "sss";
    }
    if ($filterPriority !== '') {
        $where .= " AND w.priority = ?";
        $params[] = $filterPriority;
        $types .= "s";
    }
    if ($filterStatus !== '') {
        $where .= " AND w.status = ?";
        $params[] = $filterStatus;
        $types .= "s";
    }
    if ($filterEmpId !== '') {
        $where .= " AND w.emp_id = ?";
        $params[] = $filterEmpId;
        $types .= "s";
    }

    $sql = "
        SELECT
            w.id AS work_id, w.emp_id, w.map_id, w.job_detail,
            w.priority, w.category, w.note, w.checkin_photo,
            w.start_time, w.status, w.place_name,
            ei.full_name
        FROM work w
        JOIN employee_info ei ON w.emp_id = ei.emp_id
        WHERE $where
        ORDER BY FIELD(w.priority,'critical','high','normal','low'), w.start_time
    ";

    $rows = $db->fetchAll($sql, $types, $params);

    $works = [];
    $workIds = [];
    foreach ($rows as $row) {
        $row['devices'] = [];
        $row['contact'] = $contactByMapId[$row['map_id']] ?? ['name' => '', 'phone' => ''];
        $works[$row['work_id']] = $row;
        $workIds[] = $row['work_id'];
    }

    // Fetch devices
    if (!empty($workIds)) {
        $devices = $workRepo->getDevicesByWorkIds($workIds);
        foreach ($devices as $d) {
            $works[$d['work_id']]['devices'][] = $d;
        }
    }

    echo json_encode([
        'ok'      => true,
        'view'    => 'today',
        'date'    => $date,
        'works'   => array_values($works),
        'count'   => count($works),
        'summary' => [
            'today_planned'   => $summary['today_planned'],
            'today_active'    => $summary['today_active'],
            'total_planned'   => $summary['total_planned'],
            'total_active'    => $summary['total_active'],
            'completed_today' => $completedToday,
        ]
    ]);

} else {
    // Employee view
    $whereArr = ["1=1"];
    $params = [];
    $types = "";

    if ($search !== '') {
        $whereArr[] = "(w.place_name LIKE ? OR ei.full_name LIKE ? OR w.job_detail LIKE ?)";
        $searchLike = "%$search%";
        $params[] = $searchLike;
        $params[] = $searchLike;
        $params[] = $searchLike;
        $types .= "sss";
    }
    if ($filterPriority !== '') {
        $whereArr[] = "w.priority = ?";
        $params[] = $filterPriority;
        $types .= "s";
    }
    if ($filterStatus !== '') {
        $whereArr[] = "w.status = ?";
        $params[] = $filterStatus;
        $types .= "s";
    }

    $where = implode(' AND ', $whereArr);

    $sql = "
        SELECT
            w.id AS work_id, w.emp_id, w.map_id, w.job_detail,
            w.priority, w.category, w.note, w.checkin_photo,
            w.start_time, w.status, w.place_name,
            ei.full_name, ei.work_status AS emp_work_status
        FROM work w
        JOIN employee_info ei ON w.emp_id = ei.emp_id
        WHERE $where
        ORDER BY ei.emp_id, FIELD(w.priority,'critical','high','normal','low'), w.start_time
    ";

    $rows = $db->fetchAll($sql, $types, $params);

    $empWorks = [];
    $allWorkIds = [];
    foreach ($rows as $row) {
        $eid = $row['emp_id'];
        if (!isset($empWorks[$eid])) {
            $empWorks[$eid] = [
                'info' => [
                    'emp_id' => $eid,
                    'full_name' => $row['full_name'],
                    'work_status' => $row['emp_work_status'] ?? 'ว่าง'
                ],
                'works' => []
            ];
        }
        $row['devices'] = [];
        $row['contact'] = $contactByMapId[$row['map_id']] ?? ['name' => '', 'phone' => ''];
        $empWorks[$eid]['works'][$row['work_id']] = $row;
        $allWorkIds[] = $row['work_id'];
    }

    // Fetch devices
    if (!empty($allWorkIds)) {
        $devices = $workRepo->getDevicesByWorkIds($allWorkIds);
        foreach ($devices as $d) {
            foreach ($empWorks as &$emp) {
                if (isset($emp['works'][$d['work_id']])) {
                    $emp['works'][$d['work_id']]['devices'][] = $d;
                }
            }
            unset($emp);
        }
    }

    // Convert works from assoc to array
    foreach ($empWorks as &$emp) {
        $emp['works'] = array_values($emp['works']);
    }
    unset($emp);

    echo json_encode([
        'ok'       => true,
        'view'     => 'employee',
        'employees' => array_values($empWorks),
        'count'    => count($allWorkIds),
        'summary'  => [
            'today_planned'   => $summary['today_planned'],
            'today_active'    => $summary['today_active'],
            'total_planned'   => $summary['total_planned'],
            'total_active'    => $summary['total_active'],
            'completed_today' => $completedToday,
        ]
    ]);
}
