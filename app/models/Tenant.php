<?php
// FILE: /app/models/Tenant.php

/**
 * Tenant Model
 * Manages tenant (company) data
 * Compatible with PHP 7.0+
 */
class Tenant extends Model {

    protected $table = 'tenants';
    protected $tenantIsolation = false; // Tenants table doesn't have tenant_id

    /**
     * Find tenant by code
     * @param string $code
     * @return array|null
     */
    public function findByCode($code) {
        return $this->queryOne(
            "SELECT * FROM {$this->table} WHERE code = :code",
            array(':code' => $code)
        );
    }

    /**
     * Find tenant by email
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
     * Get all tenants with pagination
     * @param int $limit
     * @param int $offset
     * @param string $search
     * @return array
     */
    public function getAllTenants($limit = 20, $offset = 0, $search = '') {
        $sql = "SELECT t.*,
                       (SELECT COUNT(*) FROM users WHERE tenant_id = t.id) as user_count,
                       (SELECT COUNT(*) FROM contracts WHERE tenant_id = t.id) as contract_count
                FROM {$this->table} t";

        $params = array();

        if ($search) {
            $sql .= " WHERE (t.name LIKE :search OR t.code LIKE :search OR t.email LIKE :search)";
            $params[':search'] = '%' . $search . '%';
        }

        $sql .= " ORDER BY t.created_at DESC LIMIT :limit OFFSET :offset";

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
     * Count all tenants
     * @param string $search
     * @return int
     */
    public function countAll($search = '') {
        $sql = "SELECT COUNT(*) as total FROM {$this->table}";
        $params = array();

        if ($search) {
            $sql .= " WHERE (name LIKE :search OR code LIKE :search OR email LIKE :search)";
            $params[':search'] = '%' . $search . '%';
        }

        $result = $this->queryOne($sql, $params);
        return intval($result['total']);
    }

    /**
     * Generate unique tenant code
     * @param string $name
     * @return string
     */
    public function generateCode($name) {
        // Extract uppercase letters or first 4 characters
        $code = strtoupper(preg_replace('/[^A-Z]/', '', $name));

        if (strlen($code) < 3) {
            $code = strtoupper(substr($name, 0, 4));
        }

        $code = substr($code, 0, 10);

        // Ensure uniqueness
        $suffix = 0;
        $originalCode = $code;

        while ($this->findByCode($code)) {
            $suffix++;
            $code = $originalCode . $suffix;
        }

        return $code;
    }

    /**
     * Get tenant usage statistics
     * @param int $tenantId
     * @return array
     */
    public function getUsageStats($tenantId) {
        $sql = "SELECT
                    (SELECT COUNT(*) FROM users WHERE tenant_id = :tenant_id) as users_count,
                    (SELECT COUNT(*) FROM contracts WHERE tenant_id = :tenant_id) as contracts_count,
                    (SELECT COUNT(*) FROM parties WHERE tenant_id = :tenant_id) as parties_count,
                    (SELECT COALESCE(SUM(file_size), 0) FROM contract_documents cd
                     JOIN contracts c ON cd.contract_id = c.id
                     WHERE c.tenant_id = :tenant_id) as storage_bytes,
                    (SELECT COUNT(*) FROM contract_signatures cs
                     JOIN contracts c ON cs.contract_id = c.id
                     WHERE c.tenant_id = :tenant_id
                     AND cs.signed_at >= DATE_FORMAT(NOW(), '%Y-%m-01')) as signatures_this_month";

        return $this->queryOne($sql, array(':tenant_id' => $tenantId));
    }
}
