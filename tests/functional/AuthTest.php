<?php
// FILE: /tests/functional/AuthTest.php

/**
 * Basic Authentication Tests
 * Simple functional tests for authentication
 */

require_once __DIR__ . '/../../config/config.php';

spl_autoload_register(function ($class) {
    $locations = array(
        __DIR__ . '/../../app/core/' . $class . '.php',
        __DIR__ . '/../../app/models/' . $class . '.php',
        __DIR__ . '/../../app/helpers/' . $class . '.php'
    );

    foreach ($locations as $file) {
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

class AuthTest {

    private $passed = 0;
    private $failed = 0;

    public function run() {
        echo "===== Authentication Tests =====\n\n";

        $this->testUserModelFindByEmail();
        $this->testPasswordHashing();
        $this->testTenantIsolation();

        echo "\n===== Test Summary =====\n";
        echo "Passed: {$this->passed}\n";
        echo "Failed: {$this->failed}\n";

        return $this->failed === 0;
    }

    private function testUserModelFindByEmail() {
        echo "Test: User Model - Find by Email\n";

        try {
            $userModel = new User();
            $user = $userModel->findByEmail('admin@demo.com');

            if ($user && $user['email'] === 'admin@demo.com') {
                echo "  ✓ PASS\n";
                $this->passed++;
            } else {
                echo "  ✗ FAIL: User not found\n";
                $this->failed++;
            }
        } catch (Exception $e) {
            echo "  ✗ FAIL: " . $e->getMessage() . "\n";
            $this->failed++;
        }
    }

    private function testPasswordHashing() {
        echo "Test: Password Hashing\n";

        try {
            $password = 'test123';
            $hash = Auth::hashPassword($password);

            if (password_verify($password, $hash)) {
                echo "  ✓ PASS\n";
                $this->passed++;
            } else {
                echo "  ✗ FAIL: Password verification failed\n";
                $this->failed++;
            }
        } catch (Exception $e) {
            echo "  ✗ FAIL: " . $e->getMessage() . "\n";
            $this->failed++;
        }
    }

    private function testTenantIsolation() {
        echo "Test: Tenant Isolation\n";

        try {
            $contractModel = new Contract();
            $contracts = $contractModel->getContractsByTenant(1, 10, 0);

            // All contracts should have tenant_id = 1
            $isolated = true;
            foreach ($contracts as $contract) {
                if ($contract['tenant_id'] != 1) {
                    $isolated = false;
                    break;
                }
            }

            if ($isolated) {
                echo "  ✓ PASS\n";
                $this->passed++;
            } else {
                echo "  ✗ FAIL: Tenant isolation breach detected\n";
                $this->failed++;
            }
        } catch (Exception $e) {
            echo "  ✗ FAIL: " . $e->getMessage() . "\n";
            $this->failed++;
        }
    }
}

// Run tests
$test = new AuthTest();
$success = $test->run();

exit($success ? 0 : 1);
