<?php
header('Content-Type: application/json; charset=utf-8');
session_start();
require_once __DIR__ . '/../connect.php';

$emp_id = $_SESSION['emp_id'] ?? null;
$role   = $_SESSION['role'] ?? '';

if (in_array($role, ['admin','super_admin'])) {
    $conn->query("UPDATE notifications SET is_read = 1 WHERE is_read = 0 AND deleted_at IS NULL");
    $affected = $conn->affected_rows;
} elseif ($emp_id) {
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE emp_id = ? AND is_read = 0 AND deleted_at IS NULL");
    $stmt->bind_param("s", $emp_id);
    $stmt->execute();
    $affected = $stmt->affected_rows;
} else {
    $affected = 0;
}

echo json_encode(['success' => true, 'affected' => $affected]);
