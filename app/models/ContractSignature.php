<?php
// FILE: /app/models/ContractSignature.php

/**
 * ContractSignature Model
 * Manages contract e-signatures
 * Compatible with PHP 7.0+
 */
class ContractSignature extends Model {

    protected $table = 'contract_signatures';
    protected $tenantIsolation = false;

    /**
     * Get signatures by contract
     * @param int $contractId
     * @return array
     */
    public function getSignaturesByContract($contractId) {
        $sql = "SELECT * FROM {$this->table}
                WHERE contract_id = :contract_id
                ORDER BY signing_order ASC, created_at ASC";

        return $this->query($sql, array(':contract_id' => $contractId));
    }

    /**
     * Get signature by token
     * @param string $token
     * @return array|null
     */
    public function getByToken($token) {
        $sql = "SELECT cs.*, c.contract_number, c.title, c.tenant_id
                FROM {$this->table} cs
                JOIN contracts c ON cs.contract_id = c.id
                WHERE cs.token = :token";

        return $this->queryOne($sql, array(':token' => $token));
    }

    /**
     * Check if all signatures are complete
     * @param int $contractId
     * @return bool
     */
    public function areAllSigned($contractId) {
        $sql = "SELECT COUNT(*) as total,
                       SUM(CASE WHEN status = 'signed' THEN 1 ELSE 0 END) as signed
                FROM {$this->table}
                WHERE contract_id = :contract_id";

        $result = $this->queryOne($sql, array(':contract_id' => $contractId));

        if (!$result || $result['total'] == 0) {
            return true; // No signatures required
        }

        return $result['total'] == $result['signed'];
    }

    /**
     * Get signature count for tenant in current month
     * @param int $tenantId
     * @return int
     */
    public function getMonthlySignatureCount($tenantId) {
        $sql = "SELECT COUNT(*) as total
                FROM {$this->table} cs
                JOIN contracts c ON cs.contract_id = c.id
                WHERE c.tenant_id = :tenant_id
                AND cs.status = 'signed'
                AND cs.signed_at >= DATE_FORMAT(NOW(), '%Y-%m-01')";

        $result = $this->queryOne($sql, array(':tenant_id' => $tenantId));
        return intval($result['total']);
    }

    /**
     * Generate unique signature token
     * @return string
     */
    public function generateToken() {
        do {
            $token = bin2hex(random_bytes(32));
        } while ($this->getByToken($token));

        return $token;
    }

    /**
     * Generate audit hash
     * @param int $contractId
     * @param string $signerEmail
     * @param string $signedAt
     * @return string
     */
    public static function generateAuditHash($contractId, $signerEmail, $signedAt) {
        return hash('sha256', $contractId . $signerEmail . $signedAt);
    }
}
