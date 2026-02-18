<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../connect.php';
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <title>จัดตารางงาน</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: sans-serif;
            line-height: 1.6;
        }

        .form-box {
            max-width: 400px;
            margin: auto;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 8px;
        }

        select,
        input,
        button {
            width: 100%;
            padding: 10px;
            margin: 10px 0;
            display: block;
        }

        button {
            background-color: #FF9800;
            color: white;
            border: none;
            cursor: pointer;
            font-weight: bold;
        }

        .btn-back {
            display: inline-block;
            margin-bottom: 20px;
            text-decoration: none;
            color: #666;
        }
    </style>
</head>

<body>

    <?php require_once __DIR__ . '/../layout/navbar.php'; ?>

    <div class="container mt-4">
    <a href="schedule_table.php" class="btn-back">
        < ยกเลิกและกลับไปหน้าปฏิทิน</a>

            <div class="form-box">
                <h3>บันทึกวันหยุด/วันทำงานล่วงหน้า</h3>
                <form action="save_schedule.php" method="POST">
                    พนักงาน:
                    <select name="emp_id" required>
                        <option value="">-- เลือกพนักงาน --</option>
                        <?php
                        $res = $conn->query("SELECT emp_id, full_name FROM employee_info");
                        while ($row = $res->fetch_assoc()) {
                            echo "<option value='{$row['emp_id']}'>{$row['full_name']}</option>";
                        }
                        ?>
                    </select>

                    วันที่:
                    <input type="date" name="work_date" value="<?php echo date('Y-m-d'); ?>" required>

                    สถานะวันนั้น:
                    <select name="shift_code" required>
                        <option value="">-- เลือกรหัสกะ --</option>
                        <?php
                        // ดึงเฉพาะรหัสกะมาแสดง
                        $shifts = $conn->query("SELECT shift_code FROM shift_settings");
                        while ($s = $shifts->fetch_assoc()) {
                            echo "<option value='{$s['shift_code']}'>{$s['shift_code']}</option>";
                        }
                        ?>
                    </select>

                    <button type="submit">บันทึกลงปฏิทิน</button>

                    
                </form>
            </div>
    </div>

</body>

</html>