<?php

use Src\Core\Router;
use Src\Controllers\AuthController;
use Src\Controllers\BankConnectionController;

return function (
    Router $router,
    AuthController $auth,
    BankConnectionController $bank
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

    // Bank Connections
    $router->post('/api/banks/connect-token', [
        $bank,
        'createConnectToken'
    ]);
};
