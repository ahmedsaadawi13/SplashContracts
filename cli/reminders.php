<?php
// FILE: /cli/reminders.php

/**
 * Contract Reminders CLI Script
 * Run this script via cron to send contract expiry reminders
 * Usage: php cli/reminders.php
 */

// Bootstrap application
require_once __DIR__ . '/../config/config.php';

// Autoload classes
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

echo "===== SplashContracts Reminder Engine =====\n";
echo "Started at: " . date('Y-m-d H:i:s') . "\n\n";

try {
    $contractModel = new Contract();
    $notificationModel = new Notification();
    $tenantModel = new Tenant();

    // Get all active tenants
    $tenants = $tenantModel->query("SELECT * FROM tenants WHERE status = 'active'");

    $totalReminders = 0;

    foreach ($tenants as $tenant) {
        echo "Processing tenant: {$tenant['name']} (ID: {$tenant['id']})\n";

        // Check for contracts expiring in 90, 60, 30, and 7 days
        $reminderDays = array(90, 60, 30, 7);

        foreach ($reminderDays as $days) {
            $sql = "SELECT c.*, u.email as owner_email, u.first_name, u.last_name, p.name as party_name
                    FROM contracts c
                    LEFT JOIN users u ON c.owner_user_id = u.id
                    LEFT JOIN parties p ON c.primary_party_id = p.id
                    WHERE c.tenant_id = :tenant_id
                    AND c.status = 'active'
                    AND c.end_date IS NOT NULL
                    AND DATEDIFF(c.end_date, CURDATE()) = :days
                    AND NOT EXISTS (
                        SELECT 1 FROM notifications n
                        WHERE n.type = 'expiry_reminder'
                        AND n.created_at >= CURDATE()
                        AND INSTR(n.subject, c.contract_number) > 0
                    )";

            $stmt = Database::getInstance()->prepare($sql);
            $stmt->execute(array(':tenant_id' => $tenant['id'], ':days' => $days));
            $expiringContracts = $stmt->fetchAll();

            foreach ($expiringContracts as $contract) {
                $subject = "Contract Expiry Reminder: {$contract['contract_number']} - {$days} days remaining";
                $body = "Dear {$contract['first_name']} {$contract['last_name']},\n\n";
                $body .= "This is a reminder that the following contract will expire in {$days} days:\n\n";
                $body .= "Contract Number: {$contract['contract_number']}\n";
                $body .= "Title: {$contract['title']}\n";
                $body .= "Party: {$contract['party_name']}\n";
                $body .= "End Date: {$contract['end_date']}\n\n";
                $body .= "Please review this contract and take necessary action.\n\n";
                $body .= "Best regards,\nSplashContracts System";

                $recipientEmail = $contract['owner_email'] ?: $tenant['email'];

                $notificationModel->createNotification(
                    $tenant['id'],
                    $contract['owner_user_id'],
                    $recipientEmail,
                    $subject,
                    $body,
                    'expiry_reminder'
                );

                echo "  - Created reminder for contract {$contract['contract_number']} ({$days} days)\n";
                $totalReminders++;

                // Log activity
                AuditLog::logContractActivity(
                    $contract['id'],
                    'reminder_sent',
                    "Expiry reminder sent ({$days} days)",
                    null,
                    $tenant['id']
                );
            }
        }
    }

    echo "\n===== Summary =====\n";
    echo "Total reminders created: {$totalReminders}\n";
    echo "Completed at: " . date('Y-m-d H:i:s') . "\n";

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    error_log("Reminder script error: " . $e->getMessage());
    exit(1);
}
