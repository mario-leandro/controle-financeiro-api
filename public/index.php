<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Dotenv\Dotenv;

$dotenv = Dotenv::createImmutable(dirname(__DIR__));
$dotenv->load();

use Src\Core\Router;
use Src\Core\Cors;
use Src\Controllers\AuthController;
use Src\Services\AuthService;
use Src\Core\Database;
use Src\Repositories\AuthRepository;
use Src\Middleware\AuthMiddleware;
use Src\Core\Helper;
use Src\Integrations\Pluggy\PluggyClient;
use Src\Services\BankConnectionService;
use Src\Controllers\BankConnectionController;

Cors::handle();

$db_connection = new Database();
$userRepository = new AuthRepository($db_connection);
$authService = new AuthService($userRepository);
$helper = new Helper();
$authController = new AuthController($authService,  new AuthMiddleware($helper), $helper);

$router = new Router();

$registerRoutes = require __DIR__ . '/../src/Routes/api.php';

$pluggyClient = new PluggyClient(
    $_ENV['PLUGGY_BASE_URL'],
    $_ENV['PLUGGY_CLIENT_ID'],
    $_ENV['PLUGGY_CLIENT_SECRET']
);

$bankService = new BankConnectionService(
    $pluggyClient
);

$bankController = new BankConnectionController(
    $bankService,
    new AuthMiddleware($helper),
    $helper
);

$registerRoutes($router, $authController, $bankController);

$router->dispatch(
    $_SERVER['REQUEST_METHOD'],
    $_SERVER['REQUEST_URI']
);
