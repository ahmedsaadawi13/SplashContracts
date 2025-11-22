<?php
// FILE: /app/models/Contract.php

/**
 * Contract Model
 * Manages contracts
 * Compatible with PHP 7.0+
 */
class Contract extends Model {

    protected $table = 'contracts';

    /**
     * Get contracts by tenant with filters
     * @param int $tenantId
     * @param int $limit
     * @param int $offset
     * @param array $filters
     * @return array
     */
    public function getContractsByTenant($tenantId, $limit = 20, $offset = 0, $filters = array()) {
        $sql = "SELECT c.*,
                       p.name as primary_party_name,
                       u.first_name as owner_first_name, u.last_name as owner_last_name
                FROM {$this->table} c
                LEFT JOIN parties p ON c.primary_party_id = p.id
                LEFT JOIN users u ON c.owner_user_id = u.id
                WHERE c.tenant_id = :tenant_id";

        $params = array(':tenant_id' => $tenantId);

        // Apply filters
        if (!empty($filters['search'])) {
            $sql .= " AND (c.contract_number LIKE :search OR c.title LIKE :search)";
            $params[':search'] = '%' . $filters['search'] . '%';
        }

        if (!empty($filters['status'])) {
            $sql .= " AND c.status = :status";
            $params[':status'] = $filters['status'];
        }

        if (!empty($filters['contract_type'])) {
            $sql .= " AND c.contract_type = :contract_type";
            $params[':contract_type'] = $filters['contract_type'];
        }

        if (!empty($filters['owner_user_id'])) {
            $sql .= " AND c.owner_user_id = :owner_user_id";
            $params[':owner_user_id'] = $filters['owner_user_id'];
        }

        if (!empty($filters['party_id'])) {
            $sql .= " AND (c.primary_party_id = :party_id
                          OR EXISTS (SELECT 1 FROM contract_parties cp
                                     WHERE cp.contract_id = c.id AND cp.party_id = :party_id))";
            $params[':party_id'] = $filters['party_id'];
        }

        if (!empty($filters['start_date'])) {
            $sql .= " AND c.start_date >= :start_date";
            $params[':start_date'] = $filters['start_date'];
        }

        if (!empty($filters['end_date'])) {
            $sql .= " AND c.end_date <= :end_date";
            $params[':end_date'] = $filters['end_date'];
        }

        $sql .= " ORDER BY c.created_at DESC LIMIT :limit OFFSET :offset";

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
     * Count contracts by tenant with filters
     * @param int $tenantId
     * @param array $filters
     * @return int
     */
    public function countByTenant($tenantId, $filters = array()) {
        $sql = "SELECT COUNT(*) as total FROM {$this->table} c WHERE c.tenant_id = :tenant_id";
        $params = array(':tenant_id' => $tenantId);

        // Apply same filters as getContractsByTenant
        if (!empty($filters['search'])) {
            $sql .= " AND (c.contract_number LIKE :search OR c.title LIKE :search)";
            $params[':search'] = '%' . $filters['search'] . '%';
        }

        if (!empty($filters['status'])) {
            $sql .= " AND c.status = :status";
            $params[':status'] = $filters['status'];
        }

        if (!empty($filters['contract_type'])) {
            $sql .= " AND c.contract_type = :contract_type";
            $params[':contract_type'] = $filters['contract_type'];
        }

        if (!empty($filters['owner_user_id'])) {
            $sql .= " AND c.owner_user_id = :owner_user_id";
            $params[':owner_user_id'] = $filters['owner_user_id'];
        }

        if (!empty($filters['party_id'])) {
            $sql .= " AND (c.primary_party_id = :party_id
                          OR EXISTS (SELECT 1 FROM contract_parties cp
                                     WHERE cp.contract_id = c.id AND cp.party_id = :party_id))";
            $params[':party_id'] = $filters['party_id'];
        }

        $result = $this->queryOne($sql, $params);
        return intval($result['total']);
    }

    /**
     * Find contract by number
     * @param string $contractNumber
     * @param int $tenantId
     * @return array|null
     */
    public function findByNumber($contractNumber, $tenantId) {
        return $this->queryOne(
            "SELECT * FROM {$this->table} WHERE contract_number = :contract_number AND tenant_id = :tenant_id",
            array(':contract_number' => $contractNumber, ':tenant_id' => $tenantId)
        );
    }

    /**
     * Find contract by external reference
     * @param string $externalRef
     * @param int $tenantId
     * @return array|null
     */
    public function findByExternalReference($externalRef, $tenantId) {
        return $this->queryOne(
            "SELECT * FROM {$this->table} WHERE external_reference = :external_reference AND tenant_id = :tenant_id",
            array(':external_reference' => $externalRef, ':tenant_id' => $tenantId)
        );
    }

    /**
     * Get contract with full details
     * @param int $contractId
     * @param int $tenantId
     * @return array|null
     */
    public function getContractWithDetails($contractId, $tenantId) {
        $sql = "SELECT c.*,
                       p.name as primary_party_name,
                       owner.first_name as owner_first_name, owner.last_name as owner_last_name,
                       manager.first_name as manager_first_name, manager.last_name as manager_last_name,
                       creator.first_name as creator_first_name, creator.last_name as creator_last_name,
                       t.name as template_name
                FROM {$this->table} c
                LEFT JOIN parties p ON c.primary_party_id = p.id
                LEFT JOIN users owner ON c.owner_user_id = owner.id
                LEFT JOIN users manager ON c.legal_manager_user_id = manager.id
                LEFT JOIN users creator ON c.created_by = creator.id
                LEFT JOIN contract_templates t ON c.template_id = t.id
                WHERE c.id = :id AND c.tenant_id = :tenant_id";

        return $this->queryOne($sql, array(':id' => $contractId, ':tenant_id' => $tenantId));
    }

    /**
     * Generate unique contract number
     * @param int $tenantId
     * @param string $prefix
     * @return string
     */
    public function generateContractNumber($tenantId, $prefix = 'CON') {
        $tenantModel = new Tenant();
        $tenant = $tenantModel->findById($tenantId);

        if ($tenant && $tenant['default_contract_prefix']) {
            $prefix = $tenant['default_contract_prefix'];
        }

        $year = date('Y');
        $tenantCode = $tenant['code'];

        // Get next sequence number for this year
        $sql = "SELECT MAX(CAST(SUBSTRING_INDEX(contract_number, '-', -1) AS UNSIGNED)) as max_seq
                FROM {$this->table}
                WHERE tenant_id = :tenant_id
                AND contract_number LIKE :pattern";

        $pattern = $prefix . '-' . $tenantCode . '-' . $year . '-%';

        $result = $this->queryOne($sql, array(
            ':tenant_id' => $tenantId,
            ':pattern' => $pattern
        ));

        $nextSeq = ($result && $result['max_seq']) ? intval($result['max_seq']) + 1 : 1;

        return sprintf('%s-%s-%s-%04d', $prefix, $tenantCode, $year, $nextSeq);
    }

    /**
     * Get expiring contracts
     * @param int $tenantId
     * @param int $days Number of days from now
     * @return array
     */
    public function getExpiringContracts($tenantId, $days = 90) {
        $sql = "SELECT c.*,
                       p.name as primary_party_name,
                       u.first_name as owner_first_name, u.last_name as owner_last_name
                FROM {$this->table} c
                LEFT JOIN parties p ON c.primary_party_id = p.id
                LEFT JOIN users u ON c.owner_user_id = u.id
                WHERE c.tenant_id = :tenant_id
                AND c.status = 'active'
                AND c.end_date IS NOT NULL
                AND c.end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL :days DAY)
                ORDER BY c.end_date ASC";

        return $this->query($sql, array(':tenant_id' => $tenantId, ':days' => $days));
    }

    /**
     * Get contracts by status
     * @param int $tenantId
     * @param string $status
     * @return array
     */
    public function getContractsByStatus($tenantId, $status) {
        return $this->query(
            "SELECT * FROM {$this->table}
             WHERE tenant_id = :tenant_id AND status = :status
             ORDER BY created_at DESC",
            array(':tenant_id' => $tenantId, ':status' => $status)
        );
    }

    /**
     * Get dashboard statistics
     * @param int $tenantId
     * @return array
     */
    public function getDashboardStats($tenantId) {
        $sql = "SELECT
                    COUNT(*) as total_contracts,
                    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_contracts,
                    SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft_contracts,
                    SUM(CASE WHEN status = 'pending_signature' THEN 1 ELSE 0 END) as pending_signature,
                    SUM(CASE WHEN status = 'under_review' THEN 1 ELSE 0 END) as under_review,
                    SUM(CASE WHEN status = 'expired' THEN 1 ELSE 0 END) as expired_contracts,
                    SUM(CASE WHEN status = 'active' AND end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as expiring_30_days,
                    SUM(CASE WHEN status = 'active' AND end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 60 DAY) THEN 1 ELSE 0 END) as expiring_60_days,
                    SUM(CASE WHEN status = 'active' AND end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 90 DAY) THEN 1 ELSE 0 END) as expiring_90_days,
                    COALESCE(SUM(contract_value), 0) as total_value
                FROM {$this->table}
                WHERE tenant_id = :tenant_id";

        return $this->queryOne($sql, array(':tenant_id' => $tenantId));
    }
}
