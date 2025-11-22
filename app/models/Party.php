<?php
// FILE: /app/models/Party.php

/**
 * Party Model
 * Manages contract parties (companies/individuals)
 * Compatible with PHP 7.0+
 */
class Party extends Model {

    protected $table = 'parties';

    /**
     * Get parties by tenant
     * @param int $tenantId
     * @param int $limit
     * @param int $offset
     * @param string $search
     * @param string $type
     * @param string $category
     * @return array
     */
    public function getPartiesByTenant($tenantId, $limit = 20, $offset = 0, $search = '', $type = '', $category = '') {
        $sql = "SELECT p.*, u.first_name, u.last_name,
                       (SELECT COUNT(*) FROM contract_parties cp
                        JOIN contracts c ON cp.contract_id = c.id
                        WHERE cp.party_id = p.id AND c.tenant_id = :tenant_id) as contracts_count
                FROM {$this->table} p
                LEFT JOIN users u ON p.created_by = u.id
                WHERE p.tenant_id = :tenant_id";

        $params = array(':tenant_id' => $tenantId);

        if ($search) {
            $sql .= " AND (p.name LIKE :search OR p.email LIKE :search OR p.contact_person LIKE :search)";
            $params[':search'] = '%' . $search . '%';
        }

        if ($type) {
            $sql .= " AND p.type = :type";
            $params[':type'] = $type;
        }

        if ($category) {
            $sql .= " AND p.category = :category";
            $params[':category'] = $category;
        }

        $sql .= " ORDER BY p.name ASC LIMIT :limit OFFSET :offset";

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
     * Count parties by tenant
     * @param int $tenantId
     * @param string $search
     * @param string $type
     * @param string $category
     * @return int
     */
    public function countByTenant($tenantId, $search = '', $type = '', $category = '') {
        $sql = "SELECT COUNT(*) as total FROM {$this->table} WHERE tenant_id = :tenant_id";
        $params = array(':tenant_id' => $tenantId);

        if ($search) {
            $sql .= " AND (name LIKE :search OR email LIKE :search OR contact_person LIKE :search)";
            $params[':search'] = '%' . $search . '%';
        }

        if ($type) {
            $sql .= " AND type = :type";
            $params[':type'] = $type;
        }

        if ($category) {
            $sql .= " AND category = :category";
            $params[':category'] = $category;
        }

        $result = $this->queryOne($sql, $params);
        return intval($result['total']);
    }

    /**
     * Find party by name and tenant
     * @param string $name
     * @param int $tenantId
     * @return array|null
     */
    public function findByName($name, $tenantId) {
        return $this->queryOne(
            "SELECT * FROM {$this->table} WHERE name = :name AND tenant_id = :tenant_id",
            array(':name' => $name, ':tenant_id' => $tenantId)
        );
    }

    /**
     * Get active parties for tenant (for dropdowns)
     * @param int $tenantId
     * @return array
     */
    public function getActiveParties($tenantId) {
        return $this->query(
            "SELECT * FROM {$this->table}
             WHERE tenant_id = :tenant_id AND status = 'active'
             ORDER BY name ASC",
            array(':tenant_id' => $tenantId)
        );
    }

    /**
     * Get party categories used by tenant
     * @param int $tenantId
     * @return array
     */
    public function getCategories($tenantId) {
        $sql = "SELECT DISTINCT category FROM {$this->table}
                WHERE tenant_id = :tenant_id AND category IS NOT NULL
                ORDER BY category ASC";

        return $this->query($sql, array(':tenant_id' => $tenantId));
    }
}
