<?php
// FILE: /app/models/ContractTemplate.php

/**
 * ContractTemplate Model
 * Manages contract templates
 * Compatible with PHP 7.0+
 */
class ContractTemplate extends Model {

    protected $table = 'contract_templates';

    /**
     * Get templates by tenant
     * @param int $tenantId
     * @param bool $activeOnly
     * @return array
     */
    public function getTemplatesByTenant($tenantId, $activeOnly = false) {
        $sql = "SELECT t.*, u.first_name, u.last_name
                FROM {$this->table} t
                LEFT JOIN users u ON t.created_by = u.id
                WHERE t.tenant_id = :tenant_id";

        if ($activeOnly) {
            $sql .= " AND t.is_active = 1";
        }

        $sql .= " ORDER BY t.name ASC";

        return $this->query($sql, array(':tenant_id' => $tenantId));
    }

    /**
     * Find template by code
     * @param string $code
     * @param int $tenantId
     * @return array|null
     */
    public function findByCode($code, $tenantId) {
        return $this->queryOne(
            "SELECT * FROM {$this->table} WHERE code = :code AND tenant_id = :tenant_id",
            array(':code' => $code, ':tenant_id' => $tenantId)
        );
    }

    /**
     * Get contract types used in templates
     * @param int $tenantId
     * @return array
     */
    public function getContractTypes($tenantId) {
        return $this->query(
            "SELECT DISTINCT contract_type FROM {$this->table}
             WHERE tenant_id = :tenant_id
             ORDER BY contract_type ASC",
            array(':tenant_id' => $tenantId)
        );
    }

    /**
     * Replace placeholders in template body
     * @param string $body
     * @param array $data
     * @return string
     */
    public static function replacePlaceholders($body, $data) {
        foreach ($data as $key => $value) {
            $placeholder = '{{' . $key . '}}';
            $body = str_replace($placeholder, $value, $body);
        }
        return $body;
    }
}
