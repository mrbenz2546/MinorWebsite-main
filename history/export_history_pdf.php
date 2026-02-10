<?php
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin','super_admin']);
require_once __DIR__ . '/../connect.php';

$search = $_GET['search'] ?? '';
$where = '';
if ($search !== '') {
    $s = $conn->real_escape_string($search);
    $where = "WHERE place_name LIKE '%$s%' OR full_name LIKE '%$s%'";
}

$result = $conn->query("SELECT * FROM history $where ORDER BY end_time DESC");

// ใช้ TCPDF หรือ FPDF (ถ้ายังไม่ได้ติดตั้ง ให้ export แบบ HTML ก่อน)
$useTcpdf = file_exists(__DIR__ . '/../vendor/autoload.php');

if ($useTcpdf) {
    require_once __DIR__ . '/../vendor/autoload.php';
    // สร้าง PDF ด้วย TCPDF
    $pdf = new TCPDF('L', 'mm', 'A4', true, 'UTF-8');
    $pdf->SetFont('thsarabunnew', '', 14);
    $pdf->AddPage();

    $html = '<h2>ประวัติงาน</h2>';
    $html .= '<table border="1" cellpadding="4">';
    $html .= '<tr><th>#</th><th>สถานที่</th><th>พนักงาน</th><th>รายละเอียด</th><th>เริ่ม</th><th>สิ้นสุด</th></tr>';

    $i = 1;
    while ($row = $result->fetch_assoc()) {
        $html .= '<tr>';
        $html .= '<td>' . $i++ . '</td>';
        $html .= '<td>' . htmlspecialchars($row['place_name']) . '</td>';
        $html .= '<td>' . htmlspecialchars($row['full_name'] ?? '-') . '</td>';
        $html .= '<td>' . htmlspecialchars($row['job_detail'] ?? '-') . '</td>';
        $html .= '<td>' . $row['start_time'] . '</td>';
        $html .= '<td>' . $row['end_time'] . '</td>';
        $html .= '</tr>';
    }
    $html .= '</table>';

    $pdf->writeHTML($html);
    $pdf->Output('history_' . date('Ymd_His') . '.pdf', 'D');
} else {
    // Fallback: สร้าง HTML แบบ print-friendly
    header("Content-Type: text/html; charset=utf-8");
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>ประวัติงาน - PDF</title>
        <style>
            body { font-family: sans-serif; }
            table { border-collapse: collapse; width: 100%; }
            th, td { border: 1px solid #333; padding: 6px; text-align: left; }
            th { background: #333; color: #fff; }
            @media print { .no-print { display: none; } }
        </style>
    </head>
    <body>
        <h2>ประวัติงาน</h2>
        <button class="no-print" onclick="window.print()">พิมพ์ / บันทึก PDF</button>
        <table>
            <tr><th>#</th><th>รหัส</th><th>สถานที่</th><th>พนักงาน</th><th>รายละเอียด</th><th>เริ่ม</th><th>สิ้นสุด</th></tr>
            <?php $i=1; while($row=$result->fetch_assoc()): ?>
            <tr>
                <td><?= $i++ ?></td>
                <td><?= htmlspecialchars($row['emp_id'] ?? '') ?></td>
                <td><?= htmlspecialchars($row['place_name']) ?></td>
                <td><?= htmlspecialchars($row['full_name'] ?? '-') ?></td>
                <td><?= htmlspecialchars($row['job_detail'] ?? '-') ?></td>
                <td><?= $row['start_time'] ?></td>
                <td><?= $row['end_time'] ?></td>
            </tr>
            <?php endwhile; ?>
        </table>
    </body>
    </html>
    <?php
}
