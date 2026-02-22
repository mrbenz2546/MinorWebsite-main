<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin','employee']);
require_once __DIR__ . '/../connect.php';

header('Content-Type: application/json; charset=utf-8');

$map_id = (int)($_GET['map_id'] ?? 0);
if ($map_id <= 0) {
    echo json_encode(['store' => '', 'groups' => [], 'total' => 0]);
    exit;
}

// ดึงชื่อสาขา
$storeName = '';
$sq = $conn->prepare("SELECT place_name FROM map WHERE id = ?");
$sq->bind_param("i", $map_id);
$sq->execute();
$sr = $sq->get_result()->fetch_assoc();
if ($sr) $storeName = $sr['place_name'];

// ดึงอุปกรณ์
// ถ้ามี parameter all=1 จะดึงทุกสถานะ (สำหรับ admin CRUD)
$showAll = ($_GET['all'] ?? '') === '1';
$sql = "SELECT id, group_name, equipment_type, brand_model, serial_number, qty, status, note, sort_order
        FROM store_equipment WHERE map_id = ?" . ($showAll ? '' : " AND status = 'active'") . "
        ORDER BY group_name, sort_order, id";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $map_id);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// จัดกลุ่ม
$groups = [];
$groupOrder = [];
foreach ($rows as $r) {
    $gn = $r['group_name'];
    if (!isset($groups[$gn])) {
        $groups[$gn] = [];
        $groupOrder[] = $gn;
    }
    $groups[$gn][] = [
        'id'             => (int)$r['id'],
        'equipment_type' => $r['equipment_type'],
        'brand_model'    => $r['brand_model'] ?? '',
        'serial_number'  => $r['serial_number'] ?? '',
        'qty'            => (int)$r['qty'],
        'status'         => $r['status'],
        'note'           => $r['note'] ?? '',
        'sort_order'     => (int)($r['sort_order'] ?? 0),
    ];
}

$result = [];
foreach ($groupOrder as $gn) {
    $result[] = ['group_name' => $gn, 'items' => $groups[$gn]];
}

echo json_encode([
    'store'  => $storeName,
    'groups' => $result,
    'total'  => count($rows),
]);
