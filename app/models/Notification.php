<?php
// FILE: /app/models/Notification.php

/**
 * Notification Model
 * Manages email/notification queue
 * Compatible with PHP 7.0+
 */
class Notification extends Model {

    protected $table = 'notifications';

    /**
     * Create notification
     * @param int|null $tenantId
     * @param int|null $userId
     * @param string $recipientEmail
     * @param string $subject
     * @param string $body
     * @param string $type
     * @return int|bool
     */
    public function createNotification($tenantId, $userId, $recipientEmail, $subject, $body, $type = 'generic') {
        return $this->create(array(
            'tenant_id' => $tenantId,
            'user_id' => $userId,
            'recipient_email' => $recipientEmail,
            'subject' => $subject,
            'body' => $body,
            'type' => $type,
            'status' => 'pending',
            'created_at' => date('Y-m-d H:i:s')
        ));
    }

    /**
     * Get pending notifications
     * @param int $limit
     * @return array
     */
    public function getPendingNotifications($limit = 50) {
        $sql = "SELECT * FROM {$this->table}
                WHERE status = 'pending'
                ORDER BY created_at ASC
                LIMIT :limit";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', intval($limit), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Mark notification as sent
     * @param int $id
     * @return bool
     */
    public function markAsSent($id) {
        $sql = "UPDATE {$this->table}
                SET status = 'sent', sent_at = :sent_at
                WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute(array(
            ':sent_at' => date('Y-m-d H:i:s'),
            ':id' => $id
        ));
    }

    /**
     * Mark notification as failed
     * @param int $id
     * @param string $errorMessage
     * @return bool
     */
    public function markAsFailed($id, $errorMessage) {
        $sql = "UPDATE {$this->table}
                SET status = 'failed', error_message = :error_message
                WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute(array(
            ':error_message' => $errorMessage,
            ':id' => $id
        ));
    }

    /**
     * Get notifications by tenant
     * @param int $tenantId
     * @param int $limit
     * @param int $offset
     * @return array
     */
    public function getByTenant($tenantId, $limit = 20, $offset = 0) {
        $sql = "SELECT * FROM {$this->table}
                WHERE tenant_id = :tenant_id
                ORDER BY created_at DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':tenant_id', $tenantId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', intval($limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', intval($offset), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
