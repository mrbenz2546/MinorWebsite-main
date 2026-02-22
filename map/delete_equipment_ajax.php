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

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    echo json_encode(['ok' => false, 'msg' => 'ID ไม่ถูกต้อง']);
    exit;
}

try {
    $stmt = $conn->prepare("DELETE FROM store_equipment WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
        echo json_encode(['ok' => true]);
    } else {
        echo json_encode(['ok' => false, 'msg' => 'ไม่พบข้อมูลที่ต้องการลบ']);
    }
} catch (Exception $e) {
    echo json_encode(['ok' => false, 'msg' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()]);
}
