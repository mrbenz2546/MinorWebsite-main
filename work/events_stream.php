<?php
// ============================================================
// events_stream.php — Server-Sent Events สำหรับ real-time
// ตรวจจับการเปลี่ยนแปลงสถานะงานในฐานข้อมูลทุก 3 วินาที
// ============================================================
session_start();
require_once __DIR__ . '/../auth_guard.php';
requireRole(['admin', 'super_admin']);
session_write_close(); // ปล่อย session lock ทันที

require_once __DIR__ . '/../connect.php';
require_once __DIR__ . '/../core/Database.php';

// ---------- SSE Headers ----------
header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');
header('X-Accel-Buffering: no'); // ปิด Nginx buffer

@set_time_limit(0);
@ini_set('max_execution_time', '0');
while (ob_get_level()) { @ob_end_clean(); }
ob_implicit_flush(true);

$db = Database::getInstance();

// ---------- ฟังก์ชัน ----------

/**
 * สร้าง hash จากสถานะงานปัจจุบัน
 * เปลี่ยนเมื่อ: งานเริ่ม, งานจบ, เพิ่ม/ลบงาน
 */
function getStateHash(Database $db): string
{
    $row = $db->fetchOne("
        SELECT
            COALESCE(
                GROUP_CONCAT(CONCAT(id,':',status,':',emp_id) ORDER BY id SEPARATOR ','),
                ''
            ) AS work_state,
            (SELECT COUNT(*) FROM history WHERE DATE(end_time) = CURDATE()) AS done_cnt
        FROM work
        WHERE status IN ('planned','active')
    ");
    return md5(($row['work_state'] ?? '') . '|' . ($row['done_cnt'] ?? 0));
}

/**
 * ส่ง SSE event
 */
function sseEvent(string $event, array $data): void
{
    echo "event: {$event}\n";
    echo 'data: ' . json_encode($data) . "\n\n";
    flush();
}

// ---------- Loop หลัก ----------
$lastHash  = getStateHash($db);
$lastPing  = time();

// แจ้ง client ว่าเชื่อมต่อสำเร็จ
sseEvent('connected', ['ts' => time()]);

while (true) {
    sleep(3); // ตรวจสอบ DB ทุก 3 วินาที

    if (connection_aborted()) break;

    $hash = getStateHash($db);
    if ($hash !== $lastHash) {
        $lastHash = $hash;
        sseEvent('workchange', ['ts' => time()]);
    }

    // Heartbeat ทุก 25 วินาที (กัน proxy ตัด connection)
    if (time() - $lastPing >= 25) {
        echo ": ping\n\n";
        flush();
        $lastPing = time();
    }
}
