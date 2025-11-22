<?php
// FILE: /cli/check-expired.php

/**
 * Check and update expired contracts
 * Run this script via cron daily
 * Usage: php cli/check-expired.php
 */

require_once __DIR__ . '/../config/config.php';

spl_autoload_register(function ($class) {
    $locations = array(
        __DIR__ . '/../app/core/' . $class . '.php',
        __DIR__ . '/../app/models/' . $class . '.php',
        __DIR__ . '/../app/helpers/' . $class . '.php'
    );

    foreach ($locations as $file) {
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

echo "===== SplashContracts Expiry Check =====\n";
echo "Started at: " . date('Y-m-d H:i:s') . "\n\n";

try {
    $db = Database::getInstance();

    // Find active contracts that have passed their end date
    $sql = "SELECT * FROM contracts
            WHERE status = 'active'
            AND end_date < CURDATE()";

    $stmt = $db->query($sql);
    $expiredContracts = $stmt->fetchAll();

    $updatedCount = 0;

    foreach ($expiredContracts as $contract) {
        // Update status to expired
        $updateSql = "UPDATE contracts SET status = 'expired', updated_at = NOW() WHERE id = ?";
        $updateStmt = $db->prepare($updateSql);
        $updateStmt->execute(array($contract['id']));

        echo "Marked contract {$contract['contract_number']} as expired\n";

        // Log activity
        AuditLog::logContractActivity(
            $contract['id'],
            'contract_expired',
            'Contract automatically marked as expired',
            null,
            $contract['tenant_id']
        );

        $updatedCount++;
    }

    echo "\n===== Summary =====\n";
    echo "Total contracts marked as expired: {$updatedCount}\n";
    echo "Completed at: " . date('Y-m-d H:i:s') . "\n";

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    error_log("Expiry check script error: " . $e->getMessage());
    exit(1);
}
