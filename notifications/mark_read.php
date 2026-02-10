<?php
header('Content-Type: application/json; charset=utf-8');
session_start();
require_once __DIR__ . '/../connect.php';

$id = $_POST['id'] ?? 0;
if (empty($id)) {
    echo json_encode(['error' => 'invalid']);
    exit;
}

$stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

echo json_encode(['success' => true]);
