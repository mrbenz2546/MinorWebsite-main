<?php
header('Content-Type: application/json; charset=utf-8');
session_start();
require_once __DIR__ . '/../connect.php';

$emp_id = $_SESSION['emp_id'] ?? null;
$role   = $_SESSION['role'] ?? '';

// admin/super_admin เห็นทุก notification, employee เห็นเฉพาะของตัวเอง
if (in_array($role, ['admin','super_admin'])) {
    $result = $conn->query("
        SELECT id, emp_id, work_id, type, title, message, is_read, created_at
        FROM notifications
        WHERE deleted_at IS NULL
        ORDER BY created_at DESC
        LIMIT 50
    ");
} elseif ($emp_id) {
    $stmt = $conn->prepare("
        SELECT id, emp_id, work_id, type, title, message, is_read, created_at
        FROM notifications
        WHERE emp_id = ? AND deleted_at IS NULL
        ORDER BY created_at DESC
        LIMIT 50
    ");
    $stmt->bind_param("s", $emp_id);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    echo json_encode([]);
    exit;
}

$notifications = [];
while ($row = $result->fetch_assoc()) {
    $notifications[] = $row;
}

echo json_encode($notifications, JSON_UNESCAPED_UNICODE);
