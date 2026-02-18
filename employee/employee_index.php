<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../connect.php';

// ดึงพนักงานทั้งหมด
$employees = $conn->query("SELECT * FROM employee_info ORDER BY emp_id");
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>รายชื่อพนักงาน | IT Support</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="sticky-top">
<?php include __DIR__ . '/../layout/navbar.php'; ?>
</div>

<main class="container py-4">
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><i class="fas fa-users"></i> รายชื่อพนักงาน</h4>
    <a href="add_employee.php" class="btn btn-success"><i class="fas fa-plus"></i> เพิ่มพนักงาน</a>
</div>

<table class="table table-bordered table-hover">
    <thead class="table-dark">
        <tr>
            <th>รูป</th>
            <th>รหัส</th>
            <th>ชื่อ-นามสกุล</th>
            <th>Line ID</th>
            <th>เบอร์โทร</th>
            <th>สถานะงาน</th>
            <th>สถานะกิจกรรม</th>
            <th>จัดการ</th>
        </tr>
    </thead>
    <tbody>
    <?php while ($e = $employees->fetch_assoc()): ?>
    <tr>
        <td class="text-center">
            <?php if (!empty($e['profile_img']) && file_exists(__DIR__ . '/../uploads/' . $e['profile_img'])): ?>
                <img src="../uploads/<?= htmlspecialchars($e['profile_img']) ?>" class="rounded-circle" width="40" height="40" style="object-fit:cover;">
            <?php else: ?>
                <i class="fas fa-user-circle fa-2x text-muted"></i>
            <?php endif; ?>
        </td>
        <td><?= htmlspecialchars($e['emp_id']) ?></td>
        <td><?= htmlspecialchars($e['full_name']) ?></td>
        <td><?= htmlspecialchars($e['line_id'] ?? '-') ?></td>
        <td><?= htmlspecialchars($e['phone_number'] ?? '-') ?></td>
        <td>
            <span class="badge bg-<?= $e['work_status']=='ว่าง'?'success':'warning' ?>">
                <?= $e['work_status'] ?: '-' ?>
            </span>
        </td>
        <td><?= $e['activity_status'] ?: '-' ?></td>
        <td>
            <a href="edit_employee.php?id=<?= urlencode($e['emp_id']) ?>" class="btn btn-sm btn-primary"><i class="fas fa-edit"></i></a>
            <a href="../delete_data.php?id=<?= urlencode($e['emp_id']) ?>" class="btn btn-sm btn-danger" onclick="return confirm('ยืนยันลบ?')"><i class="fas fa-trash"></i></a>
        </td>
    </tr>
    <?php endwhile; ?>
    </tbody>
</table>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/main.js"></script>
</body>
</html>
