<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin','employee']);
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../repositories/MapRepository.php';

header('Content-Type: application/json; charset=utf-8');

$map_id = (int)($_GET['map_id'] ?? 0);
if ($map_id <= 0) {
    echo json_encode(['store' => '', 'groups' => [], 'total' => 0]);
    exit;
}

$repo = new MapRepository();
$map  = $repo->findById($map_id);
$storeName = $map['place_name'] ?? '';

// ดึงอุปกรณ์ (filter by status optionally)
$showAll = ($_GET['all'] ?? '') === '1';
$db = Database::getInstance();
$sql = "SELECT id, group_name, equipment_type, brand_model, serial_number, qty, status, note, sort_order
        FROM store_equipment WHERE map_id = ?" . ($showAll ? '' : " AND status = 'active'") . "
        ORDER BY group_name, sort_order, id";
$rows = $db->fetchAll($sql, "i", [$map_id]);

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
