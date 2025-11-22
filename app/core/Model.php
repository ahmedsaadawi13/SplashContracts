<?php
// FILE: /app/core/Model.php

/**
 * Base Model Class
 * All models extend this base class
 * Provides basic CRUD operations with tenant isolation
 * Compatible with PHP 7.0+
 */
class Model {

    /**
     * Database instance
     * @var PDO
     */
    protected $db;

    /**
     * Table name
     * @var string
     */
    protected $table;

    /**
     * Primary key column
     * @var string
     */
    protected $primaryKey = 'id';

    /**
     * Enable tenant isolation
     * @var bool
     */
    protected $tenantIsolation = true;

    /**
     * Tenant ID column name
     * @var string
     */
    protected $tenantColumn = 'tenant_id';

    /**
     * Constructor
     */
    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Find record by ID
     * @param int $id
     * @param int|null $tenantId
     * @return array|null
     */
    public function findById($id, $tenantId = null) {
        $sql = "SELECT * FROM {$this->table} WHERE {$this->primaryKey} = :id";

        if ($this->tenantIsolation && $tenantId !== null) {
            $sql .= " AND {$this->tenantColumn} = :tenant_id";
        }

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);

        if ($this->tenantIsolation && $tenantId !== null) {
            $stmt->bindValue(':tenant_id', $tenantId, PDO::PARAM_INT);
        }

        $stmt->execute();
        $result = $stmt->fetch();

        return $result !== false ? $result : null;
    }

    /**
     * Find all records
     * @param int|null $tenantId
     * @param array $orderBy
     * @param int|null $limit
     * @param int|null $offset
     * @return array
     */
    public function findAll($tenantId = null, $orderBy = array(), $limit = null, $offset = null) {
        $sql = "SELECT * FROM {$this->table}";

        if ($this->tenantIsolation && $tenantId !== null) {
            $sql .= " WHERE {$this->tenantColumn} = :tenant_id";
        }

        if (!empty($orderBy)) {
            $orderClauses = array();
            foreach ($orderBy as $column => $direction) {
                $orderClauses[] = "{$column} {$direction}";
            }
            $sql .= " ORDER BY " . implode(', ', $orderClauses);
        }

        if ($limit !== null) {
            $sql .= " LIMIT " . intval($limit);
            if ($offset !== null) {
                $sql .= " OFFSET " . intval($offset);
            }
        }

        $stmt = $this->db->prepare($sql);

        if ($this->tenantIsolation && $tenantId !== null) {
            $stmt->bindValue(':tenant_id', $tenantId, PDO::PARAM_INT);
        }

        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Create new record
     * @param array $data
     * @return int|bool Last insert ID or false
     */
    public function create($data) {
        $columns = array_keys($data);
        $placeholders = array_map(function($col) {
            return ':' . $col;
        }, $columns);

        $sql = sprintf(
            "INSERT INTO %s (%s) VALUES (%s)",
            $this->table,
            implode(', ', $columns),
            implode(', ', $placeholders)
        );

        $stmt = $this->db->prepare($sql);

        foreach ($data as $column => $value) {
            $stmt->bindValue(':' . $column, $value);
        }

        if ($stmt->execute()) {
            return $this->db->lastInsertId();
        }

        return false;
    }

    /**
     * Update record
     * @param int $id
     * @param array $data
     * @param int|null $tenantId
     * @return bool
     */
    public function update($id, $data, $tenantId = null) {
        $setClauses = array();
        foreach (array_keys($data) as $column) {
            $setClauses[] = "{$column} = :{$column}";
        }

        $sql = sprintf(
            "UPDATE %s SET %s WHERE %s = :id",
            $this->table,
            implode(', ', $setClauses),
            $this->primaryKey
        );

        if ($this->tenantIsolation && $tenantId !== null) {
            $sql .= " AND {$this->tenantColumn} = :tenant_id";
        }

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);

        foreach ($data as $column => $value) {
            $stmt->bindValue(':' . $column, $value);
        }

        if ($this->tenantIsolation && $tenantId !== null) {
            $stmt->bindValue(':tenant_id', $tenantId, PDO::PARAM_INT);
        }

        return $stmt->execute();
    }

    /**
     * Delete record
     * @param int $id
     * @param int|null $tenantId
     * @return bool
     */
    public function delete($id, $tenantId = null) {
        $sql = "DELETE FROM {$this->table} WHERE {$this->primaryKey} = :id";

        if ($this->tenantIsolation && $tenantId !== null) {
            $sql .= " AND {$this->tenantColumn} = :tenant_id";
        }

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);

        if ($this->tenantIsolation && $tenantId !== null) {
            $stmt->bindValue(':tenant_id', $tenantId, PDO::PARAM_INT);
        }

        return $stmt->execute();
    }

    /**
     * Count records
     * @param int|null $tenantId
     * @param array $where
     * @return int
     */
    public function count($tenantId = null, $where = array()) {
        $sql = "SELECT COUNT(*) as total FROM {$this->table}";

        $conditions = array();
        if ($this->tenantIsolation && $tenantId !== null) {
            $conditions[] = "{$this->tenantColumn} = :tenant_id";
        }

        foreach ($where as $column => $value) {
            $conditions[] = "{$column} = :{$column}";
        }

        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }

        $stmt = $this->db->prepare($sql);

        if ($this->tenantIsolation && $tenantId !== null) {
            $stmt->bindValue(':tenant_id', $tenantId, PDO::PARAM_INT);
        }

        foreach ($where as $column => $value) {
            $stmt->bindValue(':' . $column, $value);
        }

        $stmt->execute();
        $result = $stmt->fetch();

        return intval($result['total']);
    }

    /**
     * Execute custom query
     * @param string $sql
     * @param array $params
     * @return array
     */
    protected function query($sql, $params = array()) {
        $stmt = $this->db->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Execute custom query and return single row
     * @param string $sql
     * @param array $params
     * @return array|null
     */
    protected function queryOne($sql, $params = array()) {
        $stmt = $this->db->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->execute();
        $result = $stmt->fetch();

        return $result !== false ? $result : null;
    }
}
