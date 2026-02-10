<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <title>เพิ่มข้อมูลพนักงาน</title>
    <style>
        .form-container {
            width: 400px;
            margin: 20px auto;
            padding: 20px;
            border: 1px solid #ccc;
            border-radius: 8px;
        }

        input,
        select {
            width: 100%;
            padding: 8px;
            margin: 10px 0;
            box-sizing: border-box;
        }

        button {
            background-color: #4CAF50;
            color: white;
            padding: 10px;
            border: none;
            width: 100%;
            cursor: pointer;
        }
    </style>
</head>

<body>

    <div class="form-container">
        <h3>แบบฟอร์มเพิ่มพนักงาน</h3>
        <form action="insert_data.php" method="POST" enctype="multipart/form-data">
            รหัสพนักงาน: <input type="text" name="emp_id" required placeholder="เช่น EMP004">
            ชื่อ-นามสกุล: <input type="text" name="full_name" required>
            Line ID: <input type="text" name="line_id">
            เบอร์โทร: <input type="text" name="phone_number">

            วันที่บันทึก: <input type="date" name="record_date" value="<?php echo date('Y-m-d'); ?>">

            <input type="file" name="profile_img" accept="image/*">
            <button type="submit">บันทึกข้อมูล</button>
        </form>
    </div>

</body>

</html>