<?php
/**
 * Database — Singleton wrapper for MySQLi connection.
 * ใช้แทน $conn global variable เพื่อควบคุม lifecycle ของ connection
 */
class Database
{
    private static ?Database $instance = null;
    private mysqli $conn;

    private function __construct()
    {
        $_env = require __DIR__ . '/../.env.php';
        $this->conn = new mysqli($_env['DB_HOST'], $_env['DB_USER'], $_env['DB_PASS'], $_env['DB_NAME']);
        $this->conn->set_charset("utf8mb4");
        if ($this->conn->connect_error) {
            die("DB Connection Failed: " . $this->conn->connect_error);
        }
        unset($_env);
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection(): mysqli
    {
        return $this->conn;
    }

    /**
     * Execute a prepared SELECT query and return all rows.
     * @param string $sql   SQL query with ? placeholders
     * @param string $types bind_param types string (e.g. "ssi")
     * @param array  $params parameter values
     * @return array<int, array<string, mixed>>
     */
    public function fetchAll(string $sql, string $types = '', array $params = []): array
    {
        $stmt = $this->conn->prepare($sql);
        if ($types !== '' && !empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Execute a prepared SELECT query and return single row.
     */
    public function fetchOne(string $sql, string $types = '', array $params = []): ?array
    {
        $rows = $this->fetchAll($sql, $types, $params);
        return $rows[0] ?? null;
    }

    /**
     * Execute a prepared INSERT/UPDATE/DELETE and return affected rows.
     */
    public function execute(string $sql, string $types = '', array $params = []): int
    {
        $stmt = $this->conn->prepare($sql);
        if ($types !== '' && !empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        return $stmt->affected_rows;
    }

    /**
     * Execute INSERT and return last insert ID.
     */
    public function insert(string $sql, string $types = '', array $params = []): int
    {
        $this->execute($sql, $types, $params);
        return $this->conn->insert_id;
    }

    /**
     * Begin a transaction.
     */
    public function beginTransaction(): void
    {
        $this->conn->begin_transaction();
    }

    public function commit(): void
    {
        $this->conn->commit();
    }

    public function rollback(): void
    {
        $this->conn->rollback();
    }

    /**
     * Run raw query (no parameters) and return result.
     */
    public function query(string $sql): mysqli_result|bool
    {
        return $this->conn->query($sql);
    }

    public function error(): string
    {
        return $this->conn->error;
    }
}
