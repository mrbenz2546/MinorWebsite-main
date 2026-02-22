<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../connect.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'msg' => 'Method not allowed']);
    exit;
}

$id             = (int)($_POST['id'] ?? 0);
$map_id         = (int)($_POST['map_id'] ?? 0);
$group_name     = trim($_POST['group_name'] ?? '');
$equipment_type = trim($_POST['equipment_type'] ?? '');
$brand_model    = trim($_POST['brand_model'] ?? '');
$serial_number  = trim($_POST['serial_number'] ?? '');
$qty            = (int)($_POST['qty'] ?? 1);
$status         = $_POST['status'] ?? 'active';
$note           = trim($_POST['note'] ?? '');
$sort_order     = (int)($_POST['sort_order'] ?? 0);

if ($map_id <= 0) {
    echo json_encode(['ok' => false, 'msg' => 'กรุณาเลือกสถานที่']);
    exit;
}
if ($group_name === '') {
    echo json_encode(['ok' => false, 'msg' => 'กรุณาระบุกลุ่มอุปกรณ์']);
    exit;
}
if ($equipment_type === '') {
    echo json_encode(['ok' => false, 'msg' => 'กรุณาระบุประเภทอุปกรณ์']);
    exit;
}
if ($qty < 1) $qty = 1;
if (!in_array($status, ['active','inactive','maintenance'])) $status = 'active';

try {
    if ($id > 0) {
        $stmt = $conn->prepare("
            UPDATE store_equipment
            SET map_id=?, group_name=?, equipment_type=?, brand_model=?, serial_number=?, qty=?, status=?, note=?, sort_order=?
            WHERE id=?
        ");
        $stmt->bind_param("isssssissi", $map_id, $group_name, $equipment_type, $brand_model, $serial_number, $qty, $status, $note, $sort_order, $id);
        $stmt->execute();
        echo json_encode(['ok' => true, 'id' => $id]);
    } else {
        $stmt = $conn->prepare("
            INSERT INTO store_equipment (map_id, group_name, equipment_type, brand_model, serial_number, qty, status, note, sort_order)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("issssissi", $map_id, $group_name, $equipment_type, $brand_model, $serial_number, $qty, $status, $note, $sort_order);
        $stmt->execute();
        echo json_encode(['ok' => true, 'id' => $conn->insert_id]);
    }
} catch (Exception $e) {
    echo json_encode(['ok' => false, 'msg' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()]);
}
