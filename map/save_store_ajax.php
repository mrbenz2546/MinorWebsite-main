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

$id              = $_POST['id'] ?? '';
$place_name      = trim($_POST['place_name'] ?? '');
$lat             = $_POST['lat'] ?? '';
$lng             = $_POST['lng'] ?? '';
$google_map_link = trim($_POST['google_map_link'] ?? '');
$contact_name    = trim($_POST['contact_name'] ?? '');
$contact_phone   = trim($_POST['contact_phone'] ?? '');

if ($place_name === '') {
    echo json_encode(['ok' => false, 'msg' => 'กรุณากรอกชื่อสถานที่']);
    exit;
}

$lat = $lat !== '' ? (float)$lat : null;
$lng = $lng !== '' ? (float)$lng : null;

if ($id !== '' && $id !== '0') {
    // UPDATE
    $stmt = $conn->prepare("UPDATE map SET place_name=?, lat=?, lng=?, google_map_link=?, contact_name=?, contact_phone=? WHERE id=?");
    $stmt->bind_param("sddsssi", $place_name, $lat, $lng, $google_map_link, $contact_name, $contact_phone, $id);
    if ($stmt->execute()) {
        echo json_encode(['ok' => true, 'id' => (int)$id, 'place_name' => $place_name]);
    } else {
        echo json_encode(['ok' => false, 'msg' => $conn->error]);
    }
} else {
    // INSERT
    $stmt = $conn->prepare("INSERT INTO map (place_name, lat, lng, google_map_link, contact_name, contact_phone) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sddsss", $place_name, $lat, $lng, $google_map_link, $contact_name, $contact_phone);
    if ($stmt->execute()) {
        echo json_encode(['ok' => true, 'id' => (int)$conn->insert_id, 'place_name' => $place_name]);
    } else {
        echo json_encode(['ok' => false, 'msg' => $conn->error]);
    }
}
