<?php
// FILE: /app/models/ContractDocument.php

/**
 * ContractDocument Model
 * Manages contract documents and attachments
 * Compatible with PHP 7.0+
 */
class ContractDocument extends Model {

    protected $table = 'contract_documents';
    protected $tenantIsolation = false; // Uses contract_id relationship

    /**
     * Get documents by contract
     * @param int $contractId
     * @return array
     */
    public function getDocumentsByContract($contractId) {
        $sql = "SELECT cd.*, u.first_name, u.last_name
                FROM {$this->table} cd
                LEFT JOIN users u ON cd.uploaded_by = u.id
                WHERE cd.contract_id = :contract_id
                ORDER BY cd.version_number DESC, cd.created_at DESC";

        return $this->query($sql, array(':contract_id' => $contractId));
    }

    /**
     * Get latest version of main document
     * @param int $contractId
     * @return array|null
     */
    public function getLatestMainDocument($contractId) {
        $sql = "SELECT cd.*, u.first_name, u.last_name
                FROM {$this->table} cd
                LEFT JOIN users u ON cd.uploaded_by = u.id
                WHERE cd.contract_id = :contract_id
                AND cd.document_type = 'main'
                ORDER BY cd.version_number DESC
                LIMIT 1";

        return $this->queryOne($sql, array(':contract_id' => $contractId));
    }

    /**
     * Get next version number for contract
     * @param int $contractId
     * @return int
     */
    public function getNextVersionNumber($contractId) {
        $sql = "SELECT MAX(version_number) as max_version
                FROM {$this->table}
                WHERE contract_id = :contract_id";

        $result = $this->queryOne($sql, array(':contract_id' => $contractId));
        return ($result && $result['max_version']) ? intval($result['max_version']) + 1 : 1;
    }

    /**
     * Get total storage used by tenant
     * @param int $tenantId
     * @return int Bytes
     */
    public function getTenantStorageUsed($tenantId) {
        $sql = "SELECT COALESCE(SUM(cd.file_size), 0) as total_bytes
                FROM {$this->table} cd
                JOIN contracts c ON cd.contract_id = c.id
                WHERE c.tenant_id = :tenant_id";

        $result = $this->queryOne($sql, array(':tenant_id' => $tenantId));
        return intval($result['total_bytes']);
    }
}
