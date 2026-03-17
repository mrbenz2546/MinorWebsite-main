<?php
/**
 * Logger — Simple file-based error/audit logger.
 *
 * Usage:
 *   Logger::error('Something went wrong', ['work_id' => 5]);
 *   Logger::info('Work closed', ['emp_id' => 'E001']);
 *   Logger::audit('delete_employee', $_SESSION['username'] ?? '-', ['emp_id' => 'E001']);
 */
final class Logger
{
    private static string $logDir = '';

    private static function logDir(): string
    {
        if (self::$logDir === '') {
            self::$logDir = dirname(__DIR__) . '/logs';
            if (!is_dir(self::$logDir)) {
                mkdir(self::$logDir, 0755, true);
            }
        }
        return self::$logDir;
    }

    private static function write(string $level, string $message, array $context = []): void
    {
        $date    = date('Y-m-d');
        $time    = date('Y-m-d H:i:s');
        $ctx     = $context ? ' ' . json_encode($context, JSON_UNESCAPED_UNICODE) : '';
        $line    = "[$time][$level] $message$ctx" . PHP_EOL;
        $file    = self::logDir() . "/app-$date.log";
        file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
    }

    public static function error(string $message, array $context = []): void
    {
        self::write('ERROR', $message, $context);
    }

    public static function info(string $message, array $context = []): void
    {
        self::write('INFO', $message, $context);
    }

    /** บันทึกกิจกรรมสำคัญ (audit trail) */
    public static function audit(string $action, string $actor, array $context = []): void
    {
        self::write('AUDIT', "$actor :: $action", $context);
    }
}
