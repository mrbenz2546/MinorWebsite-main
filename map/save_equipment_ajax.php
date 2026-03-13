<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin', 'super_admin']);
require_once __DIR__ . '/../core/JsonResponse.php';
require_once __DIR__ . '/../repositories/MapRepository.php';

JsonResponse::requirePost();

$id             = (int)($_POST['id'] ?? 0);
$mapId          = (int)($_POST['map_id'] ?? 0);
$groupName      = trim($_POST['group_name'] ?? '');
$equipmentType  = trim($_POST['equipment_type'] ?? '');
$brandModel     = trim($_POST['brand_model'] ?? '');
$serialNumber   = trim($_POST['serial_number'] ?? '');
$qty            = (int)($_POST['qty'] ?? 1);
$status         = $_POST['status'] ?? 'active';
$note           = trim($_POST['note'] ?? '');
$sortOrder      = (int)($_POST['sort_order'] ?? 0);

if ($mapId <= 0) JsonResponse::error('กรุณาเลือกสถานที่');
if ($groupName === '') JsonResponse::error('กรุณาระบุกลุ่มอุปกรณ์');
if ($equipmentType === '') JsonResponse::error('กรุณาระบุประเภทอุปกรณ์');
if ($qty < 1) $qty = 1;
if (!in_array($status, ['active', 'inactive', 'maintenance'])) $status = 'active';

$repo = new MapRepository();

try {
    $data = [
        'id'             => $id > 0 ? $id : null,
        'map_id'         => $mapId,
        'group_name'     => $groupName,
        'equipment_type' => $equipmentType,
        'brand_model'    => $brandModel,
        'serial_number'  => $serialNumber,
        'qty'            => $qty,
        'status'         => $status,
        'note'           => $note,
        'sort_order'     => $sortOrder,
    ];
    $resultId = $repo->saveEquipment($data);
    JsonResponse::success('', ['ok' => true, 'id' => $resultId]);
} catch (Exception $e) {
    JsonResponse::error('เกิดข้อผิดพลาด: ' . $e->getMessage());
}
