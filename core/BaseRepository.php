<?php
/**
 * BaseRepository — Base class for all repository classes.
 * Repository = ชั้นเดียวที่พูดกับ Database โดยตรง
 */
require_once __DIR__ . '/Database.php';

abstract class BaseRepository
{
    protected Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    protected function fetchAll(string $sql, string $types = '', array $params = []): array
    {
        return $this->db->fetchAll($sql, $types, $params);
    }

    protected function fetchOne(string $sql, string $types = '', array $params = []): ?array
    {
        return $this->db->fetchOne($sql, $types, $params);
    }

    protected function execute(string $sql, string $types = '', array $params = []): int
    {
        return $this->db->execute($sql, $types, $params);
    }

    protected function insert(string $sql, string $types = '', array $params = []): int
    {
        return $this->db->insert($sql, $types, $params);
    }

    protected function conn(): mysqli
    {
        return $this->db->getConnection();
    }
}
