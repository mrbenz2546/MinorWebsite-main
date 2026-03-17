<?php
/**
 * Validator — Input validation for form submissions.
 *
 * Usage:
 *   $errors = Validator::work($_POST);
 *   if ($errors) { echo implode(', ', $errors); }
 *
 *   $errors = Validator::employee($_POST);
 */
require_once __DIR__ . '/WorkStatus.php';

final class Validator
{
    // ========== Work ==========

    /**
     * Validate create/update work input.
     * @return string[] List of error messages (empty = valid)
     */
    public static function work(array $data): array
    {
        $errors = [];

        if (empty($data['emp_id'])) {
            $errors[] = 'กรุณาเลือกพนักงาน';
        }

        $mapId = (int)($data['map_id'] ?? 0);
        if ($mapId <= 0) {
            $errors[] = 'กรุณาเลือกสถานที่';
        }

        if (empty($data['start_time'])) {
            $errors[] = 'กรุณาระบุเวลาเริ่มงาน';
        } elseif (strtotime($data['start_time']) === false) {
            $errors[] = 'รูปแบบเวลาเริ่มงานไม่ถูกต้อง';
        }

        $priority = $data['priority'] ?? '';
        if ($priority !== '' && !in_array($priority, Priority::ALL, true)) {
            $errors[] = 'ความสำคัญไม่ถูกต้อง';
        }

        $status = $data['work_status'] ?? '';
        if ($status !== '' && !in_array($status, WorkStatus::ALL, true)) {
            $errors[] = 'สถานะงานไม่ถูกต้อง';
        }

        return $errors;
    }

    // ========== Employee ==========

    /**
     * Validate create employee input.
     * @return string[] List of error messages (empty = valid)
     */
    public static function employee(array $data): array
    {
        $errors = [];

        if (empty(trim($data['emp_id'] ?? ''))) {
            $errors[] = 'กรุณากรอกรหัสพนักงาน';
        }

        if (empty(trim($data['full_name'] ?? ''))) {
            $errors[] = 'กรุณากรอกชื่อ-นามสกุล';
        }

        $username = trim($data['username'] ?? '');
        if (empty($username)) {
            $errors[] = 'กรุณากรอก Username';
        } elseif (strlen($username) < 4) {
            $errors[] = 'Username ต้องมีอย่างน้อย 4 ตัวอักษร';
        }

        $email = trim($data['email'] ?? '');
        if (empty($email)) {
            $errors[] = 'กรุณากรอก Email';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'รูปแบบ Email ไม่ถูกต้อง';
        }

        $password = $data['password'] ?? '';
        if (empty($password)) {
            $errors[] = 'กรุณากรอกรหัสผ่าน';
        } elseif (strlen($password) < 4) {
            $errors[] = 'รหัสผ่านต้องมีอย่างน้อย 4 ตัวอักษร';
        }

        if ($password !== ($data['confirm_password'] ?? '')) {
            $errors[] = 'รหัสผ่านไม่ตรงกัน';
        }

        return $errors;
    }

    // ========== Login ==========

    /**
     * Validate login input.
     * @return string[] List of error messages (empty = valid)
     */
    public static function login(array $data): array
    {
        $errors = [];

        if (empty(trim($data['username'] ?? ''))) {
            $errors[] = 'กรุณากรอก Username';
        }
        if (empty($data['password'] ?? '')) {
            $errors[] = 'กรุณากรอกรหัสผ่าน';
        }

        return $errors;
    }

    // ========== Helpers ==========

    /**
     * Sanitize a string: trim + strip tags.
     */
    public static function str(string $value): string
    {
        return trim(strip_tags($value));
    }

    /**
     * Sanitize and cast to positive integer. Returns 0 if invalid.
     */
    public static function int(mixed $value): int
    {
        return max(0, (int)$value);
    }
}
