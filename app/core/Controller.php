<?php
// FILE: /app/core/Controller.php

/**
 * Base Controller Class
 * All controllers extend this base class
 * Compatible with PHP 7.0+
 */
class Controller {

    /**
     * View instance
     * @var View
     */
    protected $view;

    /**
     * Current logged-in user
     * @var array|null
     */
    protected $currentUser = null;

    /**
     * Current tenant
     * @var array|null
     */
    protected $currentTenant = null;

    /**
     * Constructor
     */
    public function __construct() {
        $this->view = new View();
        $this->initializeSession();
    }

    /**
     * Initialize session and load current user
     */
    protected function initializeSession() {
        if (session_status() === PHP_STATUS_NONE) {
            session_start();
        }

        if (isset($_SESSION['user_id'])) {
            $userModel = new User();
            $this->currentUser = $userModel->findById($_SESSION['user_id']);

            if ($this->currentUser && $this->currentUser['tenant_id']) {
                $tenantModel = new Tenant();
                $this->currentTenant = $tenantModel->findById($this->currentUser['tenant_id']);
            }
        }
    }

    /**
     * Check if user is authenticated
     * @return bool
     */
    protected function isAuthenticated() {
        return $this->currentUser !== null;
    }

    /**
     * Require authentication
     * Redirect to login if not authenticated
     */
    protected function requireAuth() {
        if (!$this->isAuthenticated()) {
            $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
            $this->redirect('/login');
            exit;
        }
    }

    /**
     * Check if user has role
     * @param string|array $roles Role name(s)
     * @return bool
     */
    protected function hasRole($roles) {
        if (!$this->currentUser) {
            return false;
        }

        if (is_string($roles)) {
            $roles = array($roles);
        }

        return in_array($this->currentUser['role'], $roles);
    }

    /**
     * Require specific role(s)
     * @param string|array $roles
     */
    protected function requireRole($roles) {
        $this->requireAuth();

        if (!$this->hasRole($roles)) {
            http_response_code(403);
            $this->view->render('errors/403', array(
                'message' => 'You do not have permission to access this resource.'
            ));
            exit;
        }
    }

    /**
     * Get current tenant ID
     * @return int|null
     */
    protected function getCurrentTenantId() {
        return $this->currentUser ? $this->currentUser['tenant_id'] : null;
    }

    /**
     * Redirect to URL
     * @param string $url
     */
    protected function redirect($url) {
        header('Location: ' . $url);
        exit;
    }

    /**
     * Return JSON response
     * @param mixed $data
     * @param int $statusCode
     */
    protected function json($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    /**
     * Get POST data
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    protected function post($key, $default = null) {
        return isset($_POST[$key]) ? $_POST[$key] : $default;
    }

    /**
     * Get GET data
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    protected function get($key, $default = null) {
        return isset($_GET[$key]) ? $_GET[$key] : $default;
    }

    /**
     * Validate CSRF token
     * @return bool
     */
    protected function validateCsrfToken() {
        $token = $this->post('csrf_token', '');
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Generate CSRF token
     * @return string
     */
    protected function generateCsrfToken() {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Set flash message
     * @param string $type (success, error, warning, info)
     * @param string $message
     */
    protected function setFlash($type, $message) {
        $_SESSION['flash'] = array(
            'type' => $type,
            'message' => $message
        );
    }

    /**
     * Get and clear flash message
     * @return array|null
     */
    protected function getFlash() {
        if (isset($_SESSION['flash'])) {
            $flash = $_SESSION['flash'];
            unset($_SESSION['flash']);
            return $flash;
        }
        return null;
    }
}
