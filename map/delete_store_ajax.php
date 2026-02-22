<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin', 'super_admin']);
require_once __DIR__ . '/../connect.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'msg' => 'Invalid method']);
    exit;
}

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    echo json_encode(['ok' => false, 'msg' => 'ID ไม่ถูกต้อง']);
    exit;
}

// ตรวจสอบว่ามีงาน (work) ที่ผูกกับสถานที่นี้อยู่หรือไม่
$chk = $conn->prepare("SELECT COUNT(*) AS cnt FROM work WHERE map_id = ?");
$chk->bind_param("i", $id);
$chk->execute();
$row = $chk->get_result()->fetch_assoc();

if ($row['cnt'] > 0) {
    echo json_encode(['ok' => false, 'msg' => 'ไม่สามารถลบได้ เพราะมีงานที่ผูกกับสถานที่นี้อยู่ (' . $row['cnt'] . ' งาน)']);
    exit;
}

$stmt = $conn->prepare("DELETE FROM map WHERE id = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    echo json_encode(['ok' => true]);
} else {
    echo json_encode(['ok' => false, 'msg' => $conn->error]);
}
