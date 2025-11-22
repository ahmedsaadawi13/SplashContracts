<?php
// FILE: /app/models/Invoice.php

/**
 * Invoice Model
 * Manages billing invoices
 * Compatible with PHP 7.0+
 */
class Invoice extends Model {

    protected $table = 'invoices';
    protected $tenantIsolation = false;

    /**
     * Get invoices by tenant
     * @param int $tenantId
     * @param int $limit
     * @param int $offset
     * @return array
     */
    public function getInvoicesByTenant($tenantId, $limit = 20, $offset = 0) {
        $sql = "SELECT i.*, ts.billing_cycle, p.name as plan_name
                FROM {$this->table} i
                LEFT JOIN tenant_subscriptions ts ON i.subscription_id = ts.id
                LEFT JOIN plans p ON ts.plan_id = p.id
                WHERE i.tenant_id = :tenant_id
                ORDER BY i.issued_at DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':tenant_id', $tenantId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', intval($limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', intval($offset), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Generate unique invoice number
     * @return string
     */
    public function generateInvoiceNumber() {
        $year = date('Y');
        $month = date('m');

        $sql = "SELECT MAX(CAST(SUBSTRING_INDEX(invoice_number, '-', -1) AS UNSIGNED)) as max_seq
                FROM {$this->table}
                WHERE invoice_number LIKE :pattern";

        $pattern = 'INV-' . $year . $month . '-%';

        $result = $this->queryOne($sql, array(':pattern' => $pattern));
        $nextSeq = ($result && $result['max_seq']) ? intval($result['max_seq']) + 1 : 1;

        return sprintf('INV-%s%s-%05d', $year, $month, $nextSeq);
    }

    /**
     * Get overdue invoices
     * @return array
     */
    public function getOverdueInvoices() {
        $sql = "SELECT i.*, t.name as tenant_name, t.email as tenant_email
                FROM {$this->table} i
                JOIN tenants t ON i.tenant_id = t.id
                WHERE i.status = 'pending'
                AND i.due_at < NOW()
                ORDER BY i.due_at ASC";

        return $this->query($sql);
    }
}
