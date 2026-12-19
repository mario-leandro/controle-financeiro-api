<?php

use Src\Core\Router;
use Src\Controllers\AuthController;
use Src\Controllers\BankConnectionController;
use Src\Controllers\FinanceController;

return function (
    Router $router,
    AuthController $auth,
    BankConnectionController $bank,
    FinanceController $finance
): void {

    // Auth
    $router->post('/api/auth/login', [
        $auth,
        'login'
    ]);

    $router->post('/api/auth/register', [
        $auth,
        'register'
    ]);

    $router->get('/api/auth/me', [
        $auth,
        'me'
    ]);

    $router->post('/api/auth/update_profile', [
        $auth,
        'updateProfile'
    ]);

    $router->post('/api/auth/refresh', [
        $auth,
        'refresh'
    ]);

    $router->post('/api/auth/logout', [
        $auth,
        'logout'
    ]);

    $router->post('/api', [
        $finance,
        'handle'
    ]);

    // Bank Connections
    $router->post('/api/banks/connect-token', [
        $bank,
        'createConnectToken'
    ]);
};
