<?php
// ========== ตารางแผนงานพนักงานรายเดือน ==========
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin', 'super_admin']);
require_once __DIR__ . '/../connect.php';
require_once __DIR__ . '/../repositories/EmployeeRepository.php';
require_once __DIR__ . '/../repositories/ScheduleRepository.php';

$pageTitle = 'ตารางแผนงานพนักงานรายเดือน';
$pageCss   = ['schedule.css'];
$pageJs    = ['schedule.js'];
require_once __DIR__ . '/../layout/header.php';

$empRepo  = new EmployeeRepository();
$schedRepo = new ScheduleRepository();

// รับค่าเดือน/ปี จาก GET parameter (ถ้าไม่มีใช้เดือนปัจจุบัน)
$now_month = (int) date('m');
$now_year  = (int) date('Y');

$month = isset($_GET['month']) ? (int) $_GET['month'] : $now_month;
$year  = isset($_GET['year'])  ? (int) $_GET['year']  : $now_year;

if ($month < 1 || $month > 12) $month = $now_month;

// จำกัดช่วง: ย้อนหลัง 12 เดือน, ล่วงหน้า 3 เดือน
$min_ts = mktime(0, 0, 0, $now_month - 12, 1, $now_year);
$max_ts = mktime(0, 0, 0, $now_month + 3,  1, $now_year);
$cur_ts = mktime(0, 0, 0, $month, 1, $year);
if ($cur_ts < $min_ts || $cur_ts > $max_ts) { $month = $now_month; $year = $now_year; }

$month = str_pad($month, 2, '0', STR_PAD_LEFT);
$days_in_month = cal_days_in_month(CAL_GREGORIAN, (int)$month, $year);

// คำนวณเดือนก่อนหน้า/ถัดไป
$prev_ts = mktime(0, 0, 0, (int)$month - 1, 1, $year);
$next_ts = mktime(0, 0, 0, (int)$month + 1, 1, $year);
$prev_month = date('m', $prev_ts); $prev_year = date('Y', $prev_ts);
$next_month = date('m', $next_ts); $next_year = date('Y', $next_ts);
$show_prev = ($prev_ts >= $min_ts);
$show_next = ($next_ts <= $max_ts);
$is_current = ((int)$month === $now_month && (int)$year === $now_year);

// ดึง shift_settings ทั้งหมด
$shiftSettings = $schedRepo->getShiftSettings();
$shiftColorMap = [];
foreach ($shiftSettings as $s) {
    $shiftColorMap[$s['shift_code']] = $s['color_code'] ?? '#ffffff';
}

// ดึงพนักงานทั้งหมด
$employees = $empRepo->findAll();

// ดึงตารางงานทั้งเดือน (batch query แทน N+1)
$schedules = $schedRepo->getByMonth($year, (int)$month);
$schedMap = [];
foreach ($schedules as $sc) {
    $schedMap[$sc['emp_id'] . '_' . $sc['work_date']] = $sc['shift_code'];
}

function getDayThai($date)
{
    $days = ['Sun' => 'อา', 'Mon' => 'จ', 'Tue' => 'อ', 'Wed' => 'พ', 'Thu' => 'พฤ', 'Fri' => 'ศ', 'Sat' => 'ส'];
    return $days[date('D', strtotime($date))];
}
?>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-center align-items-center mb-4">
        <?php if ($show_prev): ?>
            <a href="?month=<?= $prev_month ?>&year=<?= $prev_year ?>" class="btn btn-outline-secondary me-3">
                <i class="fas fa-chevron-left"></i>
            </a>
        <?php else: ?>
            <span class="btn btn-outline-secondary me-3 disabled" style="opacity:0.35;pointer-events:none;">
                <i class="fas fa-chevron-left"></i>
            </span>
        <?php endif; ?>

        <h2 class="mb-0">
            Working Schedule (<?= date('F Y', mktime(0, 0, 0, (int)$month, 1, $year)) ?>)
        </h2>

        <?php if ($show_next): ?>
            <a href="?month=<?= $next_month ?>&year=<?= $next_year ?>" class="btn btn-outline-secondary ms-3">
                <i class="fas fa-chevron-right"></i>
            </a>
        <?php else: ?>
            <span class="btn btn-outline-secondary ms-3 disabled" style="opacity:0.35;pointer-events:none;">
                <i class="fas fa-chevron-right"></i>
            </span>
        <?php endif; ?>

        <?php if (!$is_current): ?>
            <a href="?month=<?= str_pad($now_month, 2, '0', STR_PAD_LEFT) ?>&year=<?= $now_year ?>" class="btn btn-sm btn-info ms-3">
                <i class="fas fa-calendar-day"></i> วันนี้
            </a>
        <?php endif; ?>
    </div>

    <div class="table-wrapper">
        <table class="schedule-table">
            <thead>
                <tr class="header-blue">
                    <th rowspan="2" class="name-col" style="color:#ed7d31;">Staff Name</th>
                    <?php for ($d = 1; $d <= $days_in_month; $d++):
                        $timestamp = mktime(0, 0, 0, $month, $d, $year);
                    ?>
                        <th><?php echo getDayThai(date('Y-m-d', $timestamp)); ?></th>
                    <?php endfor; ?>
                    <th colspan="4" style="background-color: #ed7d31;">Total</th>
                </tr>
                <tr class="header-blue">
                    <?php for ($d = 1; $d <= $days_in_month; $d++): ?>
                        <th><?php echo $d; ?></th>
                    <?php endfor; ?>
                    <th title="Holiday">H</th>
                    <th title="Vacation">V</th>
                    <th title="Personal">P</th>
                    <th title="OT">OT</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($employees as $emp):
                    $eid = $emp['emp_id'];
                    $h = 0; $v = 0; $p = 0; $ot = 0;
                ?>
                    <tr>
                        <td class="name-col"><?php echo htmlspecialchars($emp['full_name']); ?></td>
                        <?php for ($d = 1; $d <= $days_in_month; $d++):
                            $curr_date = "$year-$month-" . str_pad($d, 2, "0", STR_PAD_LEFT);
                            $code = $schedMap[$eid . '_' . $curr_date] ?? '';
                            $color = $shiftColorMap[$code] ?? '#ffffff';

                            $cls = '';
                            if ($code == 'H') { $h++; $cls = 'bg-holiday'; }
                            elseif ($code == 'V') { $v++; $cls = 'bg-vacation'; }
                            elseif ($code == 'P') { $p++; $cls = 'bg-personal'; }
                            elseif (strpos($code, 'OT') !== false) { $ot++; $cls = 'bg-ot'; }
                        ?>
                            <td class="editable <?php echo $cls; ?>" style="background-color:<?php echo $color; ?>"
                                data-emp="<?= $eid ?>" data-date="<?= $curr_date ?>"><?php echo $code; ?></td>
                        <?php endfor; ?>
                        <td class="summary-box"><?php echo $h; ?></td>
                        <td class="summary-box"><?php echo $v; ?></td>
                        <td class="summary-box"><?php echo $p; ?></td>
                        <td class="summary-box"><?php echo $ot; ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <table class="legend-table">
            <tr>
                <td class="bg-holiday" style="width:30px; text-align:center;">H</td>
                <td>วันหยุด</td>
                <td style="width:40px; text-align:center;">M1</td>
                <td>07.00 - 16.00</td>
                <td style="width:40px; text-align:center;">M4</td>
                <td>11.00 - 20.00</td>
            </tr>
            <tr>
                <td class="bg-vacation" style="width:30px; text-align:center;">V</td>
                <td>พักร้อน</td>
                <td style="width:40px; text-align:center;">M2</td>
                <td>07.30 - 16.30</td>
                <td style="width:40px; text-align:center;">M5</td>
                <td>15.00 - 24.00</td>
            </tr>
            <tr>
                <td class="bg-ot" style="width:30px; text-align:center;">OT</td>
                <td>OT</td>
                <td style="width:40px; text-align:center;">M3</td>
                <td>08.30 - 17.30</td>
                <td style="width:40px; text-align:center;">OT1</td>
                <td>07.00 - 17.00</td>
            </tr>
        </table>
    </div>

<!-- Shift Popup -->
<div class="shift-popup" id="shiftPopup">
    <div class="popup-header" id="popupLabel"></div>
    <div id="popupButtons"></div>
</div>

<script>const SHIFTS = <?= json_encode(array_map(fn($s) => ['shift_code' => $s['shift_code'], 'color_code' => $s['color_code'] ?? '#ffffff'], $shiftSettings), JSON_UNESCAPED_UNICODE) ?>;</script>

</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
