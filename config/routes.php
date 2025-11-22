<?php
// FILE: /config/routes.php

/**
 * Application Routes
 * Defines all application routes
 */

$router = new Router();

// Public routes
$router->get('/', 'AuthController', 'login');
$router->get('/login', 'AuthController', 'login');
$router->post('/login', 'AuthController', 'processLogin');
$router->get('/logout', 'AuthController', 'logout');
$router->get('/register', 'AuthController', 'register');

// Dashboard
$router->get('/dashboard', 'DashboardController', 'index');

// Contracts
$router->get('/contracts', 'ContractController', 'index');
$router->get('/contracts/create', 'ContractController', 'create');
$router->post('/contracts/create', 'ContractController', 'store');
$router->get('/contracts/:id', 'ContractController', 'view');
$router->post('/contracts/:id/status', 'ContractController', 'updateStatus');
$router->get('/contracts/download/:documentId', 'ContractController', 'download');

// Parties
$router->get('/parties', 'PartyController', 'index');
$router->get('/parties/create', 'PartyController', 'create');
$router->post('/parties/create', 'PartyController', 'store');

// API Routes
$router->post('/api/contracts/create', 'ApiController', 'createContract');
$router->get('/api/contracts/get', 'ApiController', 'getContract');

return $router;
