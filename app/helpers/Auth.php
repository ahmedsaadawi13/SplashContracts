<?php
// FILE: /app/helpers/Auth.php

/**
 * Auth Helper Class
 * Authentication and authorization utilities
 * Compatible with PHP 7.0+
 */
class Auth {

    /**
     * Attempt to log in user
     * @param string $email
     * @param string $password
     * @return bool
     */
    public static function attempt($email, $password) {
        $userModel = new User();
        $user = $userModel->findByEmail($email);

        if (!$user) {
            return false;
        }

        // Check if user is active
        if ($user['status'] !== 'active') {
            return false;
        }

        // Verify password
        if (!password_verify($password, $user['password'])) {
            return false;
        }

        // Check tenant subscription status if not platform admin
        if ($user['role'] !== 'platform_admin' && $user['tenant_id']) {
            $tenantModel = new Tenant();
            $tenant = $tenantModel->findById($user['tenant_id']);

            if (!$tenant || $tenant['status'] !== 'active') {
                return false;
            }

            // Check subscription
            $subscriptionModel = new TenantSubscription();
            $subscription = $subscriptionModel->getActiveTenantSubscription($user['tenant_id']);

            if (!$subscription || !in_array($subscription['status'], array('trialing', 'active'))) {
                return false;
            }
        }

        // Start session
        if (session_status() === PHP_STATUS_NONE) {
            session_start();
        }

        // Regenerate session ID for security
        session_regenerate_id(true);

        // Set session data
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['tenant_id'] = $user['tenant_id'];
        $_SESSION['logged_in_at'] = time();

        // Update last login
        $userModel->update($user['id'], array(
            'last_login_at' => date('Y-m-d H:i:s'),
            'last_login_ip' => $_SERVER['REMOTE_ADDR']
        ));

        // Log activity
        AuditLog::log('user_login', 'User logged in', $user['id'], $user['tenant_id']);

        return true;
    }

    /**
     * Log out current user
     */
    public static function logout() {
        if (session_status() === PHP_STATUS_NONE) {
            session_start();
        }

        // Log activity before destroying session
        if (isset($_SESSION['user_id'])) {
            AuditLog::log('user_logout', 'User logged out', $_SESSION['user_id'], $_SESSION['tenant_id']);
        }

        // Destroy session
        $_SESSION = array();

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
    }

    /**
     * Check if user is authenticated
     * @return bool
     */
    public static function check() {
        if (session_status() === PHP_STATUS_NONE) {
            session_start();
        }

        return isset($_SESSION['user_id']);
    }

    /**
     * Get current user ID
     * @return int|null
     */
    public static function userId() {
        return isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
    }

    /**
     * Get current tenant ID
     * @return int|null
     */
    public static function tenantId() {
        return isset($_SESSION['tenant_id']) ? $_SESSION['tenant_id'] : null;
    }

    /**
     * Get current user role
     * @return string|null
     */
    public static function userRole() {
        return isset($_SESSION['user_role']) ? $_SESSION['user_role'] : null;
    }

    /**
     * Check if user has role
     * @param string|array $roles
     * @return bool
     */
    public static function hasRole($roles) {
        if (!self::check()) {
            return false;
        }

        if (is_string($roles)) {
            $roles = array($roles);
        }

        return in_array(self::userRole(), $roles);
    }

    /**
     * Check if user is platform admin
     * @return bool
     */
    public static function isPlatformAdmin() {
        return self::hasRole('platform_admin');
    }

    /**
     * Check if user is tenant admin
     * @return bool
     */
    public static function isTenantAdmin() {
        return self::hasRole('tenant_admin');
    }

    /**
     * Hash password
     * @param string $password
     * @return string
     */
    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    /**
     * Generate random token
     * @param int $length
     * @return string
     */
    public static function generateToken($length = 32) {
        return bin2hex(random_bytes($length));
    }
}
