<?php
// FILE: /app/models/Payment.php

/**
 * Payment Model
 * Manages payment transactions
 * Compatible with PHP 7.0+
 */
class Payment extends Model {

    protected $table = 'payments';
    protected $tenantIsolation = false;

    /**
     * Get payments by tenant
     * @param int $tenantId
     * @param int $limit
     * @param int $offset
     * @return array
     */
    public function getPaymentsByTenant($tenantId, $limit = 20, $offset = 0) {
        $sql = "SELECT p.*, i.invoice_number
                FROM {$this->table} p
                LEFT JOIN invoices i ON p.invoice_id = i.id
                WHERE p.tenant_id = :tenant_id
                ORDER BY p.created_at DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':tenant_id', $tenantId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', intval($limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', intval($offset), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Get payments by invoice
     * @param int $invoiceId
     * @return array
     */
    public function getPaymentsByInvoice($invoiceId) {
        return $this->query(
            "SELECT * FROM {$this->table} WHERE invoice_id = :invoice_id ORDER BY created_at DESC",
            array(':invoice_id' => $invoiceId)
        );
    }

    /**
     * Get total paid amount for invoice
     * @param int $invoiceId
     * @return float
     */
    public function getTotalPaidForInvoice($invoiceId) {
        $sql = "SELECT COALESCE(SUM(amount), 0) as total
                FROM {$this->table}
                WHERE invoice_id = :invoice_id
                AND status = 'completed'";

        $result = $this->queryOne($sql, array(':invoice_id' => $invoiceId));
        return floatval($result['total']);
    }
}
