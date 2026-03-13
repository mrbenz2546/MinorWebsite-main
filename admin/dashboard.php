<?php
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
</head>
<body>

<h2>Admin Dashboard</h2>

<ul>
    <li><a href="create_job.php">➕ สร้างงานบริการ (JOB)</a></li>
    <li><a href="../index.php">จัดการพนักงาน</a></li>
    <li><a href="../logout.php">ออกจากระบบ</a></li>
</ul>

</body>
</html>
