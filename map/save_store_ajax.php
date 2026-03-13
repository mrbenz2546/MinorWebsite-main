<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin', 'super_admin']);
require_once __DIR__ . '/../core/JsonResponse.php';
require_once __DIR__ . '/../repositories/MapRepository.php';

JsonResponse::requirePost();

$id         = $_POST['id'] ?? '';
$placeName  = trim($_POST['place_name'] ?? '');
$lat        = $_POST['lat'] ?? '';
$lng        = $_POST['lng'] ?? '';
$mapLink    = trim($_POST['google_map_link'] ?? '');
$contactName  = trim($_POST['contact_name'] ?? '');
$contactPhone = trim($_POST['contact_phone'] ?? '');

if ($placeName === '') {
    JsonResponse::error('กรุณากรอกชื่อสถานที่');
}

$data = [
    'place_name'      => $placeName,
    'lat'             => $lat !== '' ? (float)$lat : null,
    'lng'             => $lng !== '' ? (float)$lng : null,
    'google_map_link' => $mapLink,
    'contact_name'    => $contactName,
    'contact_phone'   => $contactPhone,
];

$repo = new MapRepository();

if ($id !== '' && $id !== '0') {
    $repo->update((int)$id, $data);
    JsonResponse::success('', ['ok' => true, 'id' => (int)$id, 'place_name' => $placeName]);
} else {
    $newId = $repo->create($data);
    JsonResponse::success('', ['ok' => true, 'id' => $newId, 'place_name' => $placeName]);
}
