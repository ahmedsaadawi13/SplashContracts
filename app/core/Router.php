<?php
// FILE: /app/core/Router.php

/**
 * Router Class
 * Handles URL routing and dispatching to controllers
 * Compatible with PHP 7.0+
 */
class Router {

    /**
     * Registered routes
     * @var array
     */
    private $routes = array();

    /**
     * Base path for application
     * @var string
     */
    private $basePath = '';

    /**
     * Add a route
     * @param string $method HTTP method (GET, POST, PUT, DELETE)
     * @param string $path URL path pattern
     * @param string $controller Controller name
     * @param string $action Action method name
     * @param array $middleware Optional middleware
     */
    public function add($method, $path, $controller, $action, $middleware = array()) {
        $this->routes[] = array(
            'method' => strtoupper($method),
            'path' => $path,
            'controller' => $controller,
            'action' => $action,
            'middleware' => $middleware
        );
    }

    /**
     * Add GET route
     */
    public function get($path, $controller, $action, $middleware = array()) {
        $this->add('GET', $path, $controller, $action, $middleware);
    }

    /**
     * Add POST route
     */
    public function post($path, $controller, $action, $middleware = array()) {
        $this->add('POST', $path, $controller, $action, $middleware);
    }

    /**
     * Set base path
     * @param string $basePath
     */
    public function setBasePath($basePath) {
        $this->basePath = rtrim($basePath, '/');
    }

    /**
     * Dispatch the request
     * @param string $requestUri
     * @param string $requestMethod
     * @return mixed
     */
    public function dispatch($requestUri, $requestMethod) {
        // Remove query string
        $uri = strtok($requestUri, '?');

        // Remove base path
        if ($this->basePath !== '' && strpos($uri, $this->basePath) === 0) {
            $uri = substr($uri, strlen($this->basePath));
        }

        // Ensure URI starts with /
        $uri = '/' . ltrim($uri, '/');

        // Match route
        foreach ($this->routes as $route) {
            if ($route['method'] !== strtoupper($requestMethod)) {
                continue;
            }

            // Convert route path to regex pattern
            $pattern = $this->convertToRegex($route['path']);

            if (preg_match($pattern, $uri, $matches)) {
                // Extract parameters
                array_shift($matches); // Remove full match

                // Execute middleware
                foreach ($route['middleware'] as $middlewareClass) {
                    $middleware = new $middlewareClass();
                    if (method_exists($middleware, 'handle')) {
                        $middleware->handle();
                    }
                }

                // Instantiate controller
                $controllerName = $route['controller'];
                $actionName = $route['action'];

                if (!class_exists($controllerName)) {
                    throw new Exception("Controller {$controllerName} not found");
                }

                $controller = new $controllerName();

                if (!method_exists($controller, $actionName)) {
                    throw new Exception("Action {$actionName} not found in {$controllerName}");
                }

                // Call controller action with parameters
                return call_user_func_array(array($controller, $actionName), $matches);
            }
        }

        // No route matched - 404
        http_response_code(404);
        $controller = new ErrorController();
        return $controller->notFound();
    }

    /**
     * Convert route path to regex pattern
     * @param string $path
     * @return string
     */
    private function convertToRegex($path) {
        // Replace :param with named capture group
        $pattern = preg_replace('/\/:([a-zA-Z0-9_]+)/', '/(?P<$1>[^/]+)', $path);

        // Escape forward slashes and add delimiters
        $pattern = '#^' . $pattern . '$#';

        return $pattern;
    }
}
