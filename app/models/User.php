<?php
// FILE: /app/models/User.php

/**
 * User Model
 * Manages user accounts and authentication
 * Compatible with PHP 7.0+
 */
class User extends Model {

    protected $table = 'users';

    /**
     * Find user by email
     * @param string $email
     * @return array|null
     */
    public function findByEmail($email) {
        return $this->queryOne(
            "SELECT * FROM {$this->table} WHERE email = :email",
            array(':email' => $email)
        );
    }

    /**
     * Get users by tenant
     * @param int $tenantId
     * @param int $limit
     * @param int $offset
     * @param string $search
     * @param string $role
     * @return array
     */
    public function getUsersByTenant($tenantId, $limit = 20, $offset = 0, $search = '', $role = '') {
        $sql = "SELECT * FROM {$this->table} WHERE tenant_id = :tenant_id";
        $params = array(':tenant_id' => $tenantId);

        if ($search) {
            $sql .= " AND (first_name LIKE :search OR last_name LIKE :search OR email LIKE :search)";
            $params[':search'] = '%' . $search . '%';
        }

        if ($role) {
            $sql .= " AND role = :role";
            $params[':role'] = $role;
        }

        $sql .= " ORDER BY created_at DESC LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->bindValue(':limit', intval($limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', intval($offset), PDO::PARAM_INT);

        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Count users by tenant
     * @param int $tenantId
     * @param string $search
     * @param string $role
     * @return int
     */
    public function countByTenant($tenantId, $search = '', $role = '') {
        $sql = "SELECT COUNT(*) as total FROM {$this->table} WHERE tenant_id = :tenant_id";
        $params = array(':tenant_id' => $tenantId);

        if ($search) {
            $sql .= " AND (first_name LIKE :search OR last_name LIKE :search OR email LIKE :search)";
            $params[':search'] = '%' . $search . '%';
        }

        if ($role) {
            $sql .= " AND role = :role";
            $params[':role'] = $role;
        }

        $result = $this->queryOne($sql, $params);
        return intval($result['total']);
    }

    /**
     * Get all platform admins
     * @return array
     */
    public function getPlatformAdmins() {
        return $this->query(
            "SELECT * FROM {$this->table} WHERE role = 'platform_admin' ORDER BY created_at ASC"
        );
    }

    /**
     * Get approvers for tenant
     * @param int $tenantId
     * @return array
     */
    public function getApprovers($tenantId) {
        return $this->query(
            "SELECT * FROM {$this->table}
             WHERE tenant_id = :tenant_id
             AND role IN ('tenant_admin', 'legal_manager', 'approver')
             AND status = 'active'
             ORDER BY first_name, last_name",
            array(':tenant_id' => $tenantId)
        );
    }

    /**
     * Get contract owners for tenant
     * @param int $tenantId
     * @return array
     */
    public function getContractOwners($tenantId) {
        return $this->query(
            "SELECT * FROM {$this->table}
             WHERE tenant_id = :tenant_id
             AND role IN ('tenant_admin', 'legal_manager', 'contract_owner')
             AND status = 'active'
             ORDER BY first_name, last_name",
            array(':tenant_id' => $tenantId)
        );
    }

    /**
     * Get user full name
     * @param array $user
     * @return string
     */
    public static function getFullName($user) {
        if (!$user) {
            return 'Unknown';
        }
        return trim($user['first_name'] . ' ' . $user['last_name']);
    }
}
