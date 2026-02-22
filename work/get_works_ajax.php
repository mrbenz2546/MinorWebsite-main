<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../connect.php';

header('Content-Type: application/json; charset=utf-8');

$view = $_GET['view'] ?? 'today';
$date = $_GET['date'] ?? date('Y-m-d');
$search = $_GET['search'] ?? '';
$filterPriority = $_GET['priority'] ?? '';
$filterStatus = $_GET['status'] ?? '';

// Summary counts (always return)
$summaryQ = $conn->query("
    SELECT
        SUM(status = 'planned' AND DATE(start_time) = CURDATE()) AS today_planned,
        SUM(status = 'active') AS today_active,
        SUM(status = 'planned') AS total_planned,
        SUM(status = 'active') AS total_active
    FROM work
");
$summary = $summaryQ->fetch_assoc();

// นับงานที่เสร็จวันนี้
$completedQ = $conn->query("SELECT COUNT(*) AS cnt FROM history WHERE DATE(end_time) = CURDATE()");
$completedToday = $completedQ->fetch_assoc()['cnt'] ?? 0;

// Contact lookup
$contactByMapId = [];
$mapsAll = $conn->query("SELECT id, contact_name, contact_phone FROM map");
while ($mc = $mapsAll->fetch_assoc()) {
    $contactByMapId[$mc['id']] = [
        'name' => $mc['contact_name'] ?? '',
        'phone' => $mc['contact_phone'] ?? ''
    ];
}

if ($view === 'today') {
    // Build WHERE conditions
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

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();

    $works = [];
    $workIds = [];
    while ($row = $result->fetch_assoc()) {
        $row['devices'] = [];
        $row['contact'] = $contactByMapId[$row['map_id']] ?? ['name' => '', 'phone' => ''];
        $works[$row['work_id']] = $row;
        $workIds[] = $row['work_id'];
    }

    // Fetch devices
    if (!empty($workIds)) {
        $ids = implode(',', $workIds);
        $dq = $conn->query("SELECT * FROM work_devices WHERE work_id IN ($ids)");
        while ($d = $dq->fetch_assoc()) {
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
            'today_planned'   => (int)($summary['today_planned'] ?? 0),
            'today_active'    => (int)($summary['today_active'] ?? 0),
            'total_planned'   => (int)($summary['total_planned'] ?? 0),
            'total_active'    => (int)($summary['total_active'] ?? 0),
            'completed_today' => (int)$completedToday,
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

    if (!empty($params)) {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $result = $conn->query($sql);
    }

    $empWorks = [];
    $allWorkIds = [];
    while ($row = $result->fetch_assoc()) {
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
        $ids = implode(',', $allWorkIds);
        $dq = $conn->query("SELECT * FROM work_devices WHERE work_id IN ($ids)");
        while ($d = $dq->fetch_assoc()) {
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
            'today_planned'   => (int)($summary['today_planned'] ?? 0),
            'today_active'    => (int)($summary['today_active'] ?? 0),
            'total_planned'   => (int)($summary['total_planned'] ?? 0),
            'total_active'    => (int)($summary['total_active'] ?? 0),
            'completed_today' => (int)$completedToday,
        ]
    ]);
}
