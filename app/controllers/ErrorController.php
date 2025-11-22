<?php
// FILE: /app/controllers/ErrorController.php

/**
 * ErrorController
 * Handles error pages
 * Compatible with PHP 7.0+
 */
class ErrorController extends Controller {

    /**
     * 404 Not Found
     */
    public function notFound() {
        http_response_code(404);
        $this->view->render('errors/404', array(
            'title' => '404 - Page Not Found'
        ));
    }

    /**
     * 403 Forbidden
     */
    public function forbidden() {
        http_response_code(403);
        $this->view->render('errors/403', array(
            'title' => '403 - Forbidden'
        ));
    }

    /**
     * 500 Internal Server Error
     */
    public function serverError() {
        http_response_code(500);
        $this->view->render('errors/500', array(
            'title' => '500 - Internal Server Error'
        ));
    }
}
