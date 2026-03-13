<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../connect.php';
require_once __DIR__ . '/../repositories/EmployeeRepository.php';
require_once __DIR__ . '/../repositories/ScheduleRepository.php';

$empRepo   = new EmployeeRepository();
$schedRepo = new ScheduleRepository();

$employees = $empRepo->findAll();
$shifts    = $schedRepo->getShiftSettings();

$pageTitle = 'จัดตารางงาน';
$pageCss = ['manage-schedule.css'];
$pageJs  = [];
require_once __DIR__ . '/../layout/header.php';
?>

    <div class="container mt-4">
    <?php
    $back_month = isset($_GET['month']) ? str_pad((int)$_GET['month'], 2, '0', STR_PAD_LEFT) : date('m');
    $back_year  = isset($_GET['year'])  ? (int)$_GET['year'] : date('Y');
    ?>
    <a href="schedule_table.php?month=<?= $back_month ?>&year=<?= $back_year ?>" class="btn-back">
        < ยกเลิกและกลับไปหน้าปฏิทิน</a>

            <div class="form-box">
                <h3>บันทึกวันหยุด/วันทำงานล่วงหน้า</h3>
                <form action="save_schedule.php" method="POST">
                    <?= csrfField() ?>
                    <input type="hidden" name="return_month" value="<?= $back_month ?>">
                    <input type="hidden" name="return_year" value="<?= $back_year ?>">
                    พนักงาน:
                    <select name="emp_id" required>
                        <option value="">-- เลือกพนักงาน --</option>
                        <?php foreach ($employees as $row): ?>
                            <option value="<?= htmlspecialchars($row['emp_id']) ?>"><?= htmlspecialchars($row['full_name']) ?></option>
                        <?php endforeach; ?>
                    </select>

                    วันที่:
                    <?php
                    $default_date = date('Y-m-d');
                    if (isset($_GET['month']) && isset($_GET['year'])) {
                        $default_date = (int)$_GET['year'] . '-' . str_pad((int)$_GET['month'], 2, '0', STR_PAD_LEFT) . '-01';
                    }
                    ?>
                    <input type="date" name="work_date" value="<?= $default_date ?>" required>

                    สถานะวันนั้น:
                    <select name="shift_code" required>
                        <option value="">-- เลือกรหัสกะ --</option>
                        <?php foreach ($shifts as $s): ?>
                            <option value="<?= htmlspecialchars($s['shift_code']) ?>"><?= htmlspecialchars($s['shift_code']) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <button type="submit">บันทึกลงปฏิทิน</button>


                </form>
            </div>
    </div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
