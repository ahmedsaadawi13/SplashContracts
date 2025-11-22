<?php
// FILE: /app/models/ContractApproval.php

/**
 * ContractApproval Model
 * Manages contract approval workflow
 * Compatible with PHP 7.0+
 */
class ContractApproval extends Model {

    protected $table = 'contract_approvals';
    protected $tenantIsolation = false;

    /**
     * Get approvals by contract
     * @param int $contractId
     * @return array
     */
    public function getApprovalsByContract($contractId) {
        $sql = "SELECT ca.*, u.first_name, u.last_name, u.email
                FROM {$this->table} ca
                JOIN users u ON ca.approver_user_id = u.id
                WHERE ca.contract_id = :contract_id
                ORDER BY ca.step_order ASC, ca.created_at ASC";

        return $this->query($sql, array(':contract_id' => $contractId));
    }

    /**
     * Get pending approvals for user
     * @param int $userId
     * @param int $tenantId
     * @return array
     */
    public function getPendingApprovals($userId, $tenantId) {
        $sql = "SELECT ca.*, c.contract_number, c.title, c.status as contract_status
                FROM {$this->table} ca
                JOIN contracts c ON ca.contract_id = c.id
                WHERE ca.approver_user_id = :user_id
                AND c.tenant_id = :tenant_id
                AND ca.status = 'pending'
                ORDER BY ca.created_at ASC";

        return $this->query($sql, array(':user_id' => $userId, ':tenant_id' => $tenantId));
    }

    /**
     * Check if all approvals are complete
     * @param int $contractId
     * @return bool
     */
    public function areAllApproved($contractId) {
        $sql = "SELECT COUNT(*) as total,
                       SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
                       SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected
                FROM {$this->table}
                WHERE contract_id = :contract_id";

        $result = $this->queryOne($sql, array(':contract_id' => $contractId));

        if (!$result || $result['total'] == 0) {
            return true; // No approvals required
        }

        // If any rejected, return false
        if ($result['rejected'] > 0) {
            return false;
        }

        // All must be approved
        return $result['total'] == $result['approved'];
    }

    /**
     * Check if any approval was rejected
     * @param int $contractId
     * @return bool
     */
    public function isRejected($contractId) {
        $sql = "SELECT COUNT(*) as rejected
                FROM {$this->table}
                WHERE contract_id = :contract_id
                AND status = 'rejected'";

        $result = $this->queryOne($sql, array(':contract_id' => $contractId));
        return $result && $result['rejected'] > 0;
    }

    /**
     * Get pending approval for specific user and contract
     * @param int $contractId
     * @param int $userId
     * @return array|null
     */
    public function getPendingApprovalForUser($contractId, $userId) {
        $sql = "SELECT * FROM {$this->table}
                WHERE contract_id = :contract_id
                AND approver_user_id = :user_id
                AND status = 'pending'
                LIMIT 1";

        return $this->queryOne($sql, array(':contract_id' => $contractId, ':user_id' => $userId));
    }
}
