<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../connect.php';
require_once __DIR__ . '/../repositories/EmployeeRepository.php';

$empRepo = new EmployeeRepository();
$employees = $empRepo->findAll();

$pageTitle = 'รายชื่อพนักงาน';
$pageCss = [];
$pageJs  = [];
require_once __DIR__ . '/../layout/header.php';
?>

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
            <th>จัดการ</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($employees as $e): ?>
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
        <td>
            <a href="edit_employee.php?id=<?= urlencode($e['emp_id']) ?>" class="btn btn-sm btn-primary"><i class="fas fa-edit"></i></a>
            <form action="delete_data.php" method="POST" style="display:inline;" onsubmit="return confirm('ยืนยันลบ?')">
                <?= csrfField() ?>
                <input type="hidden" name="id" value="<?= htmlspecialchars($e['emp_id']) ?>">
                <button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</main>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
