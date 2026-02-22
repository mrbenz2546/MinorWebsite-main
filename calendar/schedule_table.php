<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin', 'super_admin']);
require_once __DIR__ . '/../connect.php';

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

// ฟังก์ชันดึงชื่อวันภาษาไทยย่อ
function getDayThai($date)
{
    $days = ['Sun' => 'อา', 'Mon' => 'จ', 'Tue' => 'อ', 'Wed' => 'พ', 'Thu' => 'พฤ', 'Fri' => 'ศ', 'Sat' => 'ส'];
    return $days[date('D', strtotime($date))];
}
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset='utf-8' />
    <title>ตารางแผนงานพนักงานรายเดือน</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">

    <style>
        .btn-back {
            background: #666;
            color: white;
            padding: 8px 15px;
            text-decoration: none;
            border-radius: 5px;
            display: inline-block;
        }

        .btn-add {
            background: #FF9800;
            color: white;
            padding: 8px 15px;
            text-decoration: none;
            border-radius: 5px;
            display: inline-block;
            margin-left: 10px;
        }

        /* สไตล์ตาราง Matrix */
        .table-wrapper {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            margin-top: 20px;
            overflow-x: auto;
        }

        .schedule-table {
            border-collapse: collapse;
            font-size: 11px;
            width: 100%;
            border: 2px solid #000;
        }

        .schedule-table th,
        .schedule-table td {
            border: 1px solid #000;
            padding: 4px;
            text-align: center;
        }

        .header-blue {
            background-color: #2f5597;
            color: white;
        }

        .name-col {
            text-align: left;
            background: #d6e4f0;
            position: sticky;
            left: 0;
            min-width: 140px;
            font-weight: bold;
            z-index: 2;
        }

        /* สีตามรหัสกะ */
        .bg-holiday {
            background-color: #8ea9db !important;
        }

        .bg-vacation {
            background-color: #ffc000 !important;
        }

        .bg-ot {
            background-color: #c1f0c1 !important;
        }

        .bg-personal {
            background-color: #ffccff !important;
        }

        .summary-box {
            background-color: #fce4d6;
            font-weight: bold;
        }

        /* ตารางคำอธิบายรหัส */
        .legend-table {
            margin-top: 20px;
            border-collapse: collapse;
            font-size: 13px;
            background: white;
        }

        .legend-table td {
            border: 1px solid #000;
            padding: 8px 15px;
        }

        /* Inline Edit */
        td.editable {
            cursor: pointer;
            position: relative;
            min-width: 28px;
        }
        td.editable:hover {
            outline: 2px solid #2f5597;
            outline-offset: -2px;
        }

        /* Shift Popup */
        .shift-popup {
            display: none;
            position: fixed;
            z-index: 9999;
            background: #fff;
            border: 2px solid #2f5597;
            border-radius: 8px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.25);
            padding: 6px;
            min-width: 180px;
        }
        .shift-popup .popup-header {
            font-size: 11px;
            color: #666;
            padding: 2px 6px 4px;
            border-bottom: 1px solid #eee;
            margin-bottom: 4px;
        }
        .shift-popup .shift-btn {
            display: inline-block;
            width: 42px;
            height: 32px;
            line-height: 32px;
            text-align: center;
            margin: 2px;
            border-radius: 4px;
            border: 1px solid #ccc;
            cursor: pointer;
            font-size: 11px;
            font-weight: bold;
            transition: transform 0.1s;
        }
        .shift-popup .shift-btn:hover {
            transform: scale(1.15);
            border-color: #2f5597;
        }
        .shift-popup .shift-btn.clear-btn {
            background: #f8f8f8;
            color: #999;
            width: 100%;
            margin-top: 4px;
            border-style: dashed;
        }
        .shift-popup .shift-btn.clear-btn:hover {
            background: #fee;
            color: #c00;
            border-color: #c00;
        }

        td.saving {
            opacity: 0.5;
        }
    </style>
</head>

<body>

    <?php require_once __DIR__ . '/../layout/navbar.php'; ?>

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
                            // สร้าง Timestamp ที่ถูกต้องสำหรับแต่ละวัน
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
                    <?php
                    $emps = $conn->query("SELECT emp_id, full_name FROM employee_info");
                    while ($emp = $emps->fetch_assoc()):
                        $eid = $emp['emp_id'];
                        $h = 0;
                        $v = 0;
                        $p = 0;
                        $ot = 0;
                    ?>
                        <tr>
                            <td class="name-col"><?php echo $emp['full_name']; ?></td>
                            <?php for ($d = 1; $d <= $days_in_month; $d++):
                                $curr_date = "$year-$month-" . str_pad($d, 2, "0", STR_PAD_LEFT);

                                // ดึงรหัสกะและสี
                                $q = $conn->query("SELECT s.shift_code, st.color_code 
                                           FROM employee_schedule s 
                                           LEFT JOIN shift_settings st ON s.shift_code = st.shift_code 
                                           WHERE s.emp_id='$eid' AND s.work_date='$curr_date'");
                                $data = $q->fetch_assoc();
                                $code = $data ? $data['shift_code'] : '';
                                $color = $data ? $data['color_code'] : '#ffffff';

                                // ตรวจสอบคลาสสีและนับยอด
                                $cls = '';
                                if ($code == 'H') {
                                    $h++;
                                    $cls = 'bg-holiday';
                                } elseif ($code == 'V') {
                                    $v++;
                                    $cls = 'bg-vacation';
                                } elseif ($code == 'P') {
                                    $p++;
                                    $cls = 'bg-personal';
                                } elseif (strpos($code, 'OT') !== false) {
                                    $ot++;
                                    $cls = 'bg-ot';
                                }
                            ?>
                                <td class="editable <?php echo $cls; ?>" style="background-color:<?php echo $color; ?>"
                                    data-emp="<?= $eid ?>" data-date="<?= $curr_date ?>"><?php echo $code; ?></td>
                            <?php endfor; ?>
                            <td class="summary-box"><?php echo $h; ?></td>
                            <td class="summary-box"><?php echo $v; ?></td>
                            <td class="summary-box"><?php echo $p; ?></td>
                            <td class="summary-box"><?php echo $ot; ?></td>
                        </tr>
                    <?php endwhile; ?>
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

<?php
// ดึง shift_settings ทั้งหมดส่งให้ JS
$shiftList = [];
$qShifts = $conn->query("SELECT shift_code, color_code FROM shift_settings ORDER BY shift_code");
while ($s = $qShifts->fetch_assoc()) {
    $shiftList[] = $s;
}
?>
<script>
const SHIFTS = <?= json_encode($shiftList, JSON_UNESCAPED_UNICODE) ?>;
const popup = document.getElementById('shiftPopup');
const popupLabel = document.getElementById('popupLabel');
const popupBtns = document.getElementById('popupButtons');
let activeCell = null;

// สร้างปุ่มใน popup
function buildPopup() {
    let html = '';
    SHIFTS.forEach(s => {
        html += `<span class="shift-btn" data-code="${s.shift_code}"
                       style="background:${s.color_code}">${s.shift_code}</span>`;
    });
    html += `<span class="shift-btn clear-btn" data-code="-"><i class="fas fa-times"></i> ลบ</span>`;
    popupBtns.innerHTML = html;

    popupBtns.querySelectorAll('.shift-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const code = this.dataset.code;
            saveShift(code);
        });
    });
}
buildPopup();

// คลิก cell → แสดง popup
document.querySelectorAll('td.editable').forEach(td => {
    td.addEventListener('click', function(e) {
        e.stopPropagation();
        activeCell = this;

        const emp = this.dataset.emp;
        const date = this.dataset.date;
        popupLabel.textContent = `${emp} | ${date}`;

        // ตำแหน่ง popup
        const rect = this.getBoundingClientRect();
        let top = rect.bottom + 4;
        let left = rect.left;

        // ป้องกันหลุดขอบขวา/ล่าง
        if (left + 200 > window.innerWidth) left = window.innerWidth - 210;
        if (top + 200 > window.innerHeight) top = rect.top - 200;

        popup.style.top = top + 'px';
        popup.style.left = left + 'px';
        popup.style.display = 'block';
    });
});

// คลิกนอก popup → ปิด
document.addEventListener('click', function() {
    popup.style.display = 'none';
    activeCell = null;
});
popup.addEventListener('click', function(e) { e.stopPropagation(); });

// บันทึกผ่าน AJAX
function saveShift(code) {
    if (!activeCell) return;
    const emp = activeCell.dataset.emp;
    const date = activeCell.dataset.date;

    popup.style.display = 'none';
    activeCell.classList.add('saving');

    const body = new URLSearchParams({ emp_id: emp, work_date: date, shift_code: code === '-' ? '' : code });

    fetch('save_schedule_ajax.php', { method: 'POST', body: body })
        .then(r => r.json())
        .then(data => {
            activeCell.classList.remove('saving');
            if (data.ok) {
                activeCell.textContent = data.code;
                activeCell.style.backgroundColor = data.color;
                activeCell.className = 'editable';
                // เพิ่ม class สีกลับ
                if (data.code === 'H') activeCell.classList.add('bg-holiday');
                else if (data.code === 'V') activeCell.classList.add('bg-vacation');
                else if (data.code === 'P') activeCell.classList.add('bg-personal');
                else if (data.code && data.code.includes('OT')) activeCell.classList.add('bg-ot');

                updateRowTotals(activeCell.closest('tr'));
            } else {
                alert('Error: ' + (data.msg || 'บันทึกไม่สำเร็จ'));
            }
            activeCell = null;
        })
        .catch(() => {
            activeCell.classList.remove('saving');
            alert('เกิดข้อผิดพลาดในการเชื่อมต่อ');
            activeCell = null;
        });
}

// อัปเดตยอดรวม H/V/P/OT ในแถว
function updateRowTotals(tr) {
    let h=0, v=0, p=0, ot=0;
    tr.querySelectorAll('td.editable').forEach(td => {
        const code = td.textContent.trim();
        if (code === 'H') h++;
        else if (code === 'V') v++;
        else if (code === 'P') p++;
        else if (code.includes('OT')) ot++;
    });
    const sums = tr.querySelectorAll('td.summary-box');
    if (sums.length >= 4) {
        sums[0].textContent = h;
        sums[1].textContent = v;
        sums[2].textContent = p;
        sums[3].textContent = ot;
    }
}
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>