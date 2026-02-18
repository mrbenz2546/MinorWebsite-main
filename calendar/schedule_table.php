<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin', 'super_admin']);
require_once __DIR__ . '/../connect.php';

// ตั้งค่าเดือนและปีปัจจุบัน
$month = date('m');
$year = date('Y');
$days_in_month = cal_days_in_month(CAL_GREGORIAN, $month, $year);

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
    </style>
</head>

<body>

    <?php require_once __DIR__ . '/../layout/navbar.php'; ?>

    <div class="container-fluid mt-4">
        <div class="d-flex justify-content-end mb-3">
            <a href="manage_schedule.php" class="btn btn-warning">
                <i class="fas fa-plus"></i> เพิ่มตารางงาน (หยุด/ลา/OT)
            </a>
        </div>

        <h2 class="text-center mb-4">
            Working Schedule (<?= date('F Y'); ?>)
        </h2>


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
                                <td class="<?php echo $cls; ?>" style="background-color:<?php echo $color; ?>"><?php echo $code; ?></td>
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

</body>

</html>