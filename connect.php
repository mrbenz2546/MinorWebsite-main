<?php
require_once __DIR__ . '/config.php';
date_default_timezone_set('Asia/Bangkok');

$_env = require __DIR__ . '/.env.php';

$conn = new mysqli($_env['DB_HOST'], $_env['DB_USER'], $_env['DB_PASS'], $_env['DB_NAME']);
$conn->set_charset("utf8");

if ($conn->connect_error) {
    die("DB Connection Failed: " . $conn->connect_error);
}

unset($_env);
