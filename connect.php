<?php
require_once __DIR__ . '/config.php';
date_default_timezone_set('Asia/Bangkok');

$host = "localhost";
$user = "root";
$pass = "";
$db   = "datawebsite";

$conn = new mysqli($host, $user, $pass, $db);
$conn->set_charset("utf8");

if ($conn->connect_error) {
    die("DB Connection Failed: " . $conn->connect_error);
}
