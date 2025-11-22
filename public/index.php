<?php
// FILE: /public/index.php

/**
 * Application Entry Point
 * All requests are routed through this file
 */

// Start session
session_start();

// Define paths
define('PUBLIC_PATH', __DIR__);
define('ROOT_PATH', dirname(__DIR__));

// Load configuration
require_once ROOT_PATH . '/config/config.php';

// Autoload classes
spl_autoload_register(function ($class) {
    $locations = array(
        ROOT_PATH . '/app/core/' . $class . '.php',
        ROOT_PATH . '/app/models/' . $class . '.php',
        ROOT_PATH . '/app/controllers/' . $class . '.php',
        ROOT_PATH . '/app/helpers/' . $class . '.php'
    );

    foreach ($locations as $file) {
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

// Error handling
if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

try {
    // Load routes
    $router = require_once ROOT_PATH . '/config/routes.php';

    // Get request URI and method
    $requestUri = $_SERVER['REQUEST_URI'];
    $requestMethod = $_SERVER['REQUEST_METHOD'];

    // Dispatch request
    $router->dispatch($requestUri, $requestMethod);

} catch (Exception $e) {
    if (APP_DEBUG) {
        echo '<h1>Error</h1>';
        echo '<p>' . htmlspecialchars($e->getMessage()) . '</p>';
        echo '<pre>' . htmlspecialchars($e->getTraceAsString()) . '</pre>';
    } else {
        http_response_code(500);
        $controller = new ErrorController();
        $controller->serverError();
    }
}
