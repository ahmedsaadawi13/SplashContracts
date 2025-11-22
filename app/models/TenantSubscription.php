<?php
// FILE: /app/models/TenantSubscription.php

/**
 * TenantSubscription Model
 * Manages tenant subscriptions to plans
 * Compatible with PHP 7.0+
 */
class TenantSubscription extends Model {

    protected $table = 'tenant_subscriptions';
    protected $tenantIsolation = false;

    /**
     * Get active subscription for tenant
     * @param int $tenantId
     * @return array|null
     */
    public function getActiveTenantSubscription($tenantId) {
        $sql = "SELECT ts.*, p.*,
                       ts.id as subscription_id,
                       p.id as plan_id,
                       p.name as plan_name
                FROM {$this->table} ts
                JOIN plans p ON ts.plan_id = p.id
                WHERE ts.tenant_id = :tenant_id
                AND ts.status IN ('trialing', 'active')
                ORDER BY ts.created_at DESC
                LIMIT 1";

        return $this->queryOne($sql, array(':tenant_id' => $tenantId));
    }

    /**
     * Get subscription by ID
     * @param int $subscriptionId
     * @return array|null
     */
    public function getSubscriptionWithPlan($subscriptionId) {
        $sql = "SELECT ts.*, p.*,
                       ts.id as subscription_id,
                       p.id as plan_id,
                       p.name as plan_name
                FROM {$this->table} ts
                JOIN plans p ON ts.plan_id = p.id
                WHERE ts.id = :id";

        return $this->queryOne($sql, array(':id' => $subscriptionId));
    }

    /**
     * Check if tenant can perform action based on limits
     * @param int $tenantId
     * @param string $limitType (users, contracts, parties, storage, signatures)
     * @param int $currentCount
     * @return array ['allowed' => bool, 'limit' => int, 'current' => int]
     */
    public function checkLimit($tenantId, $limitType, $currentCount) {
        $subscription = $this->getActiveTenantSubscription($tenantId);

        if (!$subscription) {
            return array(
                'allowed' => false,
                'limit' => 0,
                'current' => $currentCount,
                'message' => 'No active subscription'
            );
        }

        $limitColumn = 'max_' . $limitType;
        if ($limitType === 'signatures') {
            $limitColumn = 'max_signatures_per_month';
        } elseif ($limitType === 'storage') {
            $limitColumn = 'max_storage_mb';
        }

        $limit = isset($subscription[$limitColumn]) ? intval($subscription[$limitColumn]) : 0;

        return array(
            'allowed' => $currentCount < $limit,
            'limit' => $limit,
            'current' => $currentCount,
            'message' => $currentCount >= $limit ? "You have reached the limit of {$limit} {$limitType}" : ''
        );
    }

    /**
     * Get all subscriptions with plan info
     * @param int $limit
     * @param int $offset
     * @return array
     */
    public function getAllSubscriptions($limit = 20, $offset = 0) {
        $sql = "SELECT ts.*, p.name as plan_name, p.code as plan_code, t.name as tenant_name, t.code as tenant_code
                FROM {$this->table} ts
                JOIN plans p ON ts.plan_id = p.id
                JOIN tenants t ON ts.tenant_id = t.id
                ORDER BY ts.created_at DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', intval($limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', intval($offset), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
