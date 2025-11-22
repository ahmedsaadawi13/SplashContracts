<?php
// FILE: /app/controllers/AuthController.php

/**
 * AuthController
 * Handles user authentication (login/logout/register)
 * Compatible with PHP 7.0+
 */
class AuthController extends Controller {

    public function __construct() {
        parent::__construct();
        $this->view->setLayout('layouts/auth');
    }

    /**
     * Show login form
     */
    public function login() {
        if ($this->isAuthenticated()) {
            $this->redirect('/dashboard');
            return;
        }

        $this->view->render('auth/login', array(
            'title' => 'Login',
            'csrf_token' => $this->generateCsrfToken(),
            'flash' => $this->getFlash()
        ));
    }

    /**
     * Process login
     */
    public function processLogin() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/login');
            return;
        }

        if (!$this->validateCsrfToken()) {
            $this->setFlash('error', 'Invalid request');
            $this->redirect('/login');
            return;
        }

        $email = $this->post('email');
        $password = $this->post('password');

        $validator = new Validator($_POST);
        $validator->required('email')->email('email')
                  ->required('password');

        if ($validator->fails()) {
            $this->setFlash('error', $validator->getFirstError());
            $this->redirect('/login');
            return;
        }

        if (Auth::attempt($email, $password)) {
            $redirect = isset($_SESSION['redirect_after_login']) ? $_SESSION['redirect_after_login'] : '/dashboard';
            unset($_SESSION['redirect_after_login']);
            $this->redirect($redirect);
        } else {
            $this->setFlash('error', 'Invalid credentials or inactive account');
            $this->redirect('/login');
        }
    }

    /**
     * Logout
     */
    public function logout() {
        Auth::logout();
        $this->redirect('/login');
    }

    /**
     * Show registration form (for first tenant)
     */
    public function register() {
        $this->view->render('auth/register', array(
            'title' => 'Register',
            'csrf_token' => $this->generateCsrfToken(),
            'flash' => $this->getFlash()
        ));
    }
}
