<?php
/**
 * JsonResponse — ช่วยส่ง JSON response จาก AJAX endpoints อย่างสม่ำเสมอ
 */
class JsonResponse
{
    public static function send(array $data, int $statusCode = 200): never
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function success(string $msg = '', array $extra = []): never
    {
        self::send(array_merge(['ok' => true, 'msg' => $msg], $extra));
    }

    public static function error(string $msg, int $statusCode = 400): never
    {
        self::send(['ok' => false, 'msg' => $msg], $statusCode);
    }

    /**
     * ตรวจสอบว่าเป็น POST request + verify CSRF, ถ้าไม่ใช่จะ error ออกทันที
     */
    public static function requirePost(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            self::error('Invalid method', 405);
        }
        verifyCsrf();
    }
}
