<?php
// FILE: /app/helpers/AuditLog.php

/**
 * AuditLog Helper Class
 * Logs user activities and system events
 * Compatible with PHP 7.0+
 */
class AuditLog {

    /**
     * Log activity
     * @param string $action Action type
     * @param string $description Description of action
     * @param int|null $userId User ID (null for system events)
     * @param int|null $tenantId Tenant ID
     * @param int|null $contractId Contract ID (if applicable)
     * @param array $metadata Additional metadata
     */
    public static function log($action, $description, $userId = null, $tenantId = null, $contractId = null, $metadata = array()) {
        try {
            $db = Database::getInstance();

            $sql = "INSERT INTO audit_logs
                    (tenant_id, user_id, contract_id, action_type, description, metadata, ip_address, user_agent, created_at)
                    VALUES
                    (:tenant_id, :user_id, :contract_id, :action_type, :description, :metadata, :ip_address, :user_agent, :created_at)";

            $stmt = $db->prepare($sql);

            $stmt->execute(array(
                ':tenant_id' => $tenantId,
                ':user_id' => $userId,
                ':contract_id' => $contractId,
                ':action_type' => $action,
                ':description' => $description,
                ':metadata' => !empty($metadata) ? json_encode($metadata) : null,
                ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                ':user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
                ':created_at' => date('Y-m-d H:i:s')
            ));

        } catch (Exception $e) {
            // Log to file if database logging fails
            error_log("Audit log failed: " . $e->getMessage());
        }
    }

    /**
     * Log contract activity
     * @param int $contractId
     * @param string $action
     * @param string $description
     * @param int|null $userId
     * @param int|null $tenantId
     * @param array $metadata
     */
    public static function logContractActivity($contractId, $action, $description, $userId = null, $tenantId = null, $metadata = array()) {
        try {
            $db = Database::getInstance();

            $sql = "INSERT INTO contract_activity_log
                    (contract_id, user_id, action_type, description, metadata, ip_address, user_agent, created_at)
                    VALUES
                    (:contract_id, :user_id, :action_type, :description, :metadata, :ip_address, :user_agent, :created_at)";

            $stmt = $db->prepare($sql);

            $stmt->execute(array(
                ':contract_id' => $contractId,
                ':user_id' => $userId,
                ':action_type' => $action,
                ':description' => $description,
                ':metadata' => !empty($metadata) ? json_encode($metadata) : null,
                ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                ':user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
                ':created_at' => date('Y-m-d H:i:s')
            ));

        } catch (Exception $e) {
            error_log("Contract activity log failed: " . $e->getMessage());
        }
    }
}
